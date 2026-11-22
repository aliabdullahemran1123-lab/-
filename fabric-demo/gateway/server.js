import { createPrivateKey, timingSafeEqual } from 'node:crypto';
import { readFile } from 'node:fs/promises';
import { createServer } from 'node:http';
import { connect, signers } from '@hyperledger/fabric-gateway';
import * as grpc from '@grpc/grpc-js';

const port = Number(process.env.PORT ?? 3000);
const host = process.env.HOST ?? '127.0.0.1';
const apiToken = process.env.FABRIC_GATEWAY_TOKEN;
const peerEndpoint = process.env.FABRIC_PEER_ENDPOINT ?? 'localhost:7051';
const peerHostAlias = process.env.FABRIC_PEER_HOST_ALIAS ?? 'peer0.org1.example.com';
const mspId = process.env.FABRIC_MSP_ID ?? 'Org1MSP';
const channelName = process.env.FABRIC_CHANNEL_NAME ?? 'mychannel';
const chaincodeName = process.env.FABRIC_CHAINCODE_NAME ?? 'certificates';
const tlsCertPath = process.env.FABRIC_TLS_CERT_PATH;
const identityCertPath = process.env.FABRIC_IDENTITY_CERT_PATH;
const identityKeyPath = process.env.FABRIC_IDENTITY_KEY_PATH;
const certificateNumberPattern = /^VX-\d{4}-[A-Z0-9]{10}$/;
const fileHashPattern = /^[a-f0-9]{64}$/;
const maxBodyBytes = 16 * 1024;

function required(value, name) {
  if (!value) {
    throw new Error(`Missing required environment variable: ${name}`);
  }

  return value;
}

function sendJson(response, status, payload) {
  response.writeHead(status, {
    'content-type': 'application/json; charset=utf-8',
    'cache-control': 'no-store',
  });
  response.end(JSON.stringify(payload));
}

function isAuthorized(request) {
  const header = request.headers.authorization ?? '';
  const supplied = header.startsWith('Bearer ') ? Buffer.from(header.slice(7)) : Buffer.alloc(0);
  const expected = Buffer.from(apiToken);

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

async function main() {
  required(apiToken, 'FABRIC_GATEWAY_TOKEN');
  if (apiToken.length < 32) {
    throw new Error('FABRIC_GATEWAY_TOKEN must contain at least 32 characters.');
  }

  const tlsCertificate = await readFile(required(tlsCertPath, 'FABRIC_TLS_CERT_PATH'));
  const identityCertificate = await readFile(required(identityCertPath, 'FABRIC_IDENTITY_CERT_PATH'));
  const privateKey = createPrivateKey(await readFile(required(identityKeyPath, 'FABRIC_IDENTITY_KEY_PATH')));
  const client = new grpc.Client(peerEndpoint, grpc.credentials.createSsl(tlsCertificate), {
    'grpc.ssl_target_name_override': peerHostAlias,
    'grpc.default_authority': peerHostAlias,
  });
  const gateway = connect({
    client,
    identity: { mspId, credentials: identityCertificate },
    signer: signers.newPrivateKeySigner(privateKey),
  });
  const contract = gateway.getNetwork(channelName).getContract(chaincodeName);

  const server = createServer(async (request, response) => {
    const path = new URL(request.url ?? '/', `http://${request.headers.host ?? 'localhost'}`).pathname;

    if (request.method === 'GET' && path === '/health') {
      return sendJson(response, 200, { status: 'ok' });
    }

    if (!isAuthorized(request)) {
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

        const transaction = contract.createTransaction('CreateCertificate');
        await transaction.submit(certificateNumber, fileHash);

        return sendJson(response, 201, {
          status: 'committed',
          transaction_id: transaction.getTransactionId(),
          certificate_number: certificateNumber,
          file_hash: fileHash,
        });
      }

      const readMatch = request.method === 'GET' && path.match(/^\/api\/certificates\/(VX-\d{4}-[A-Z0-9]{10})$/);
      if (readMatch) {
        const result = await contract.evaluateTransaction('ReadCertificate', readMatch[1]);
        return sendJson(response, 200, JSON.parse(result.toString()));
      }

      return sendJson(response, 404, { error: 'Not found.' });
    } catch (error) {
      console.error('Fabric gateway request failed:', error?.name ?? 'Error');
      return sendJson(response, error?.statusCode ?? 502, {
        error: error?.statusCode ? error.message : 'Fabric transaction failed.',
      });
    }
  });

  server.listen(port, host, () => {
    console.log(`VERIXA Fabric demo gateway listening on http://${host}:${port}`);
  });

  const close = () => {
    server.close(() => {
      gateway.close();
      client.close();
    });
  };
  process.once('SIGINT', close);
  process.once('SIGTERM', close);
}

main().catch((error) => {
  console.error(error.message);
  process.exitCode = 1;
});
