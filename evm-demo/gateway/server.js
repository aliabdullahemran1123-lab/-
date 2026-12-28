import { timingSafeEqual } from 'node:crypto';
import { createServer } from 'node:http';
import { pathToFileURL } from 'node:url';

import { startLocalLedger } from './local-ledger.js';

const certificateNumberPattern = /^VX-\d{4}-[A-Z0-9]{10}$/;
const fileHashPattern = /^[a-f0-9]{64}$/;
const maxBodyBytes = 16 * 1024;
const networkName = 'VERIXA Local EVM (Ganache)';

function sendJson(response, status, payload) {
  response.writeHead(status, {
    'content-type': 'application/json; charset=utf-8',
    'cache-control': 'no-store',
  });
  response.end(JSON.stringify(payload));
}

function isAuthorized(request, token) {
  const header = request.headers.authorization ?? '';
  const supplied = header.startsWith('Bearer ') ? Buffer.from(header.slice(7)) : Buffer.alloc(0);
  const expected = Buffer.from(token);

  return supplied.length === expected.length && timingSafeEqual(supplied, expected);
}

async function readJson(request) {
  const chunks = [];
  let length = 0;

  for await (const chunk of request) {
    length += chunk.length;
    if (length > maxBodyBytes) {
      throw Object.assign(new Error('Request body is too large.'), { statusCode: 413 });
    }
    chunks.push(chunk);
  }

  try {
    return JSON.parse(Buffer.concat(chunks).toString('utf8'));
  } catch {
    throw Object.assign(new Error('Request body must be valid JSON.'), { statusCode: 400 });
  }
}

async function certificateRecord(ledger, certificateNumber) {
  const record = await ledger.contract.getCertificate(certificateNumber);
  if (!record.exists) {
    return null;
  }

  const events = await ledger.contract.queryFilter(
    ledger.contract.filters.CertificateAnchored(certificateNumber),
    0,
    'latest',
  );
  const event = events.at(-1);
  if (!event) {
    throw new Error('The certificate exists but its blockchain event is missing.');
  }

  return {
    status: 'committed',
    certificate_number: certificateNumber,
    file_hash: record.fileHash.slice(2).toLowerCase(),
    transaction_id: event.transactionHash,
    network: networkName,
    chain_id: ledger.chainId,
    block_number: event.blockNumber,
    contract_address: ledger.contractAddress,
    issuer: record.issuer,
    anchored_at: Number(record.anchoredAt),
  };
}

export function createGatewayServer({ ledger, token }) {
  if (!ledger?.contract || typeof token !== 'string' || token.length < 32) {
    throw new Error('A local ledger and a gateway token of at least 32 characters are required.');
  }

  return createServer(async (request, response) => {
    const path = new URL(request.url ?? '/', `http://${request.headers.host ?? 'localhost'}`).pathname;

    if (request.method === 'GET' && path === '/health') {
      return sendJson(response, 200, {
        status: 'ok',
        network: networkName,
        chain_id: ledger.chainId,
      });
    }

    if (!isAuthorized(request, token)) {
      return sendJson(response, 401, { error: 'Unauthorized.' });
    }

    try {
      if (request.method === 'POST' && path === '/api/certificates') {
        const body = await readJson(request);
        const certificateNumber = body?.certificate_number;
        const fileHash = body?.file_hash;

        if (typeof certificateNumber !== 'string' || !certificateNumberPattern.test(certificateNumber)) {
          return sendJson(response, 422, { error: 'Invalid certificate number.' });
        }
        if (typeof fileHash !== 'string' || !fileHashPattern.test(fileHash)) {
          return sendJson(response, 422, { error: 'Invalid SHA-256 file hash.' });
        }

        const existing = await certificateRecord(ledger, certificateNumber);
        if (existing) {
          return existing.file_hash === fileHash
            ? sendJson(response, 200, existing)
            : sendJson(response, 409, { error: 'Certificate is already anchored with a different hash.' });
        }

        const transaction = await ledger.contract.anchorCertificate(certificateNumber, `0x${fileHash}`);
        const receipt = await transaction.wait();
        if (!receipt || receipt.status !== 1) {
          throw new Error('The local EVM did not confirm the transaction.');
        }

        const record = await certificateRecord(ledger, certificateNumber);
        if (!record || record.file_hash !== fileHash) {
          throw new Error('The committed ledger record does not match the submitted certificate.');
        }

        return sendJson(response, 201, record);
      }

      const readMatch = request.method === 'GET'
        && path.match(/^\/api\/certificates\/(VX-\d{4}-[A-Z0-9]{10})$/);
      if (readMatch) {
        const record = await certificateRecord(ledger, readMatch[1]);
        return record
          ? sendJson(response, 200, record)
          : sendJson(response, 404, { error: 'Certificate not found.' });
      }

      return sendJson(response, 404, { error: 'Not found.' });
    } catch (error) {
      console.error('Local EVM gateway request failed:', error?.name ?? 'Error');
      return sendJson(response, error?.statusCode ?? 502, {
        error: error?.statusCode ? error.message : 'Local EVM transaction failed.',
      });
    }
  });
}

async function main() {
  const token = process.env.BLOCKCHAIN_GATEWAY_TOKEN;
  if (!token || token.length < 32) {
    throw new Error('BLOCKCHAIN_GATEWAY_TOKEN must contain at least 32 characters.');
  }

  const host = process.env.BLOCKCHAIN_GATEWAY_HOST ?? '127.0.0.1';
  const port = Number(process.env.BLOCKCHAIN_GATEWAY_PORT ?? 3000);
  const rpcPort = Number(process.env.LOCAL_EVM_RPC_PORT ?? 8545);
  const ledger = await startLocalLedger({ rpcPort });
  const server = createGatewayServer({ ledger, token });

  server.listen(port, host, () => {
    console.log(`VERIXA local EVM gateway listening on http://${host}:${port}`);
    console.log(`Local EVM RPC listening on http://${ledger.rpcHost}:${ledger.rpcPort}`);
    console.log(`Chain ID: ${ledger.chainId}; contract: ${ledger.contractAddress}`);
    console.log('The local wallet and ledger data are stored under evm-demo/data; never share that folder.');
  });

  const close = () => {
    server.close(async () => {
      await ledger.close();
    });
  };
  process.once('SIGINT', close);
  process.once('SIGTERM', close);
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  main().catch((error) => {
    console.error(error.message);
    process.exitCode = 1;
  });
}
