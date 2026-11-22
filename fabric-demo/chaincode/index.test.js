'use strict';

const assert = require('node:assert/strict');
const test = require('node:test');
const CertificateContract = require('./index').contracts[0];

function createContext() {
  const state = new Map();

  return {
    state,
    stub: {
      createCompositeKey: (name, attributes) => `${name}:${attributes.join(':')}`,
      getState: async (key) => state.get(key) ?? Buffer.alloc(0),
      getTxID: () => 'tx-demo-001',
      putState: async (key, value) => state.set(key, value),
    },
  };
}

test('creates a record containing only certificate number, hash, and transaction id', async () => {
  const contract = new CertificateContract();
  const context = createContext();

  const result = await contract.CreateCertificate(
    context,
    'VX-2026-AB12CD34EF',
    'a'.repeat(64),
  );

  assert.deepEqual(JSON.parse(result), {
    certificate_number: 'VX-2026-AB12CD34EF',
    file_hash: 'a'.repeat(64),
    transaction_id: 'tx-demo-001',
  });
  assert.equal(context.state.size, 1);
});

test('does not overwrite an existing certificate hash', async () => {
  const contract = new CertificateContract();
  const context = createContext();

  await contract.CreateCertificate(context, 'VX-2026-AB12CD34EF', 'a'.repeat(64));
  await assert.rejects(
    contract.CreateCertificate(context, 'VX-2026-AB12CD34EF', 'b'.repeat(64)),
    /already anchored/,
  );
  assert.equal(JSON.parse(await contract.ReadCertificate(context, 'VX-2026-AB12CD34EF')).file_hash, 'a'.repeat(64));
});

test('verifies matching hashes and rejects mismatches', async () => {
  const contract = new CertificateContract();
  const context = createContext();
  const fileHash = 'a'.repeat(64);

  await contract.CreateCertificate(context, 'VX-2026-AB12CD34EF', fileHash);

  assert.equal(JSON.parse(await contract.VerifyCertificate(context, 'VX-2026-AB12CD34EF', fileHash)).valid, true);
  assert.equal(JSON.parse(await contract.VerifyCertificate(context, 'VX-2026-AB12CD34EF', 'b'.repeat(64))).valid, false);
  assert.deepEqual(JSON.parse(await contract.VerifyCertificate(context, 'VX-2026-0011223344', fileHash)), {
    exists: false,
    valid: false,
  });
});

test('rejects invalid certificate numbers and file hashes', async () => {
  const contract = new CertificateContract();
  const context = createContext();

  await assert.rejects(
    contract.CreateCertificate(context, 'invalid', 'a'.repeat(64)),
    /Invalid certificate number/,
  );
  await assert.rejects(
    contract.CreateCertificate(context, 'VX-2026-AB12CD34EF', 'not-a-hash'),
    /Invalid SHA-256 file hash/,
  );
});
