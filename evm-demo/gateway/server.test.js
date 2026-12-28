import assert from 'node:assert/strict';
import { mkdtemp, rm } from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import test from 'node:test';

import { createGatewayServer } from './server.js';
import { startLocalLedger } from './local-ledger.js';

const token = 'local-evm-test-token-1234567890123456';

async function listen(server) {
  await new Promise((resolve, reject) => {
    server.once('error', reject);
    server.listen(0, '127.0.0.1', resolve);
  });
  return `http://127.0.0.1:${server.address().port}`;
}

async function closeServer(server) {
  await new Promise((resolve, reject) => {
    server.close((error) => error ? reject(error) : resolve());
  });
}

test('local EVM gateway anchors hashes, reads records, and makes retries idempotent', async (t) => {
  const dataDirectory = await mkdtemp(path.join(os.tmpdir(), 'verixa-local-evm-'));
  const ledger = await startLocalLedger({ dataDirectory, rpcPort: 0 });
  const server = createGatewayServer({ ledger, token });
  const baseUrl = await listen(server);

  t.after(async () => {
    await closeServer(server);
    await ledger.close();
    await rm(dataDirectory, { recursive: true, force: true });
  });

  const certificateNumber = 'VX-2026-AB12CD34EF';
  const fileHash = 'a'.repeat(64);
  const anchored = await fetch(`${baseUrl}/api/certificates`, {
    method: 'POST',
    headers: {
      authorization: `Bearer ${token}`,
      'content-type': 'application/json',
    },
    body: JSON.stringify({ certificate_number: certificateNumber, file_hash: fileHash }),
  });
  const anchoredRecord = await anchored.json();

  assert.equal(anchored.status, 201);
  assert.equal(anchoredRecord.status, 'committed');
  assert.equal(anchoredRecord.file_hash, fileHash);
  assert.match(anchoredRecord.transaction_id, /^0x[a-f0-9]{64}$/);
  assert.equal(anchoredRecord.chain_id, 1337);
  assert.ok(anchoredRecord.block_number > 0);

  const read = await fetch(`${baseUrl}/api/certificates/${certificateNumber}`, {
    headers: { authorization: `Bearer ${token}` },
  });
  assert.equal(read.status, 200);
  assert.equal((await read.json()).transaction_id, anchoredRecord.transaction_id);

  const retry = await fetch(`${baseUrl}/api/certificates`, {
    method: 'POST',
    headers: {
      authorization: `Bearer ${token}`,
      'content-type': 'application/json',
    },
    body: JSON.stringify({ certificate_number: certificateNumber, file_hash: fileHash }),
  });
  assert.equal(retry.status, 200);
  assert.equal((await retry.json()).transaction_id, anchoredRecord.transaction_id);

  const conflicting = await fetch(`${baseUrl}/api/certificates`, {
    method: 'POST',
    headers: {
      authorization: `Bearer ${token}`,
      'content-type': 'application/json',
    },
    body: JSON.stringify({ certificate_number: certificateNumber, file_hash: 'b'.repeat(64) }),
  });
  assert.equal(conflicting.status, 409);

  const unauthorized = await fetch(`${baseUrl}/api/certificates/${certificateNumber}`);
  assert.equal(unauthorized.status, 401);
});

test('local EVM ledger and deployed contract survive a gateway restart', async (t) => {
  const dataDirectory = await mkdtemp(path.join(os.tmpdir(), 'verixa-local-evm-persist-'));
  let ledger = await startLocalLedger({ dataDirectory, rpcPort: 0 });

  t.after(async () => {
    await ledger.close();
    await rm(dataDirectory, { recursive: true, force: true });
  });

  const certificateNumber = 'VX-2026-PERSIST1234';
  const fileHash = `0x${'c'.repeat(64)}`;
  await (await ledger.contract.anchorCertificate(certificateNumber, fileHash)).wait();
  const contractAddress = ledger.contractAddress;
  await ledger.close();

  ledger = await startLocalLedger({ dataDirectory, rpcPort: 0 });
  const record = await ledger.contract.getCertificate(certificateNumber);

  assert.equal(ledger.contractAddress, contractAddress);
  assert.equal(record.exists, true);
  assert.equal(record.fileHash, fileHash);
});
