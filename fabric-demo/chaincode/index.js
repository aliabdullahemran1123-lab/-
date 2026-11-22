'use strict';

const { Contract } = require('fabric-contract-api');

const CERTIFICATE_NUMBER_PATTERN = /^VX-\d{4}-[A-Z0-9]{10}$/;
const FILE_HASH_PATTERN = /^[a-f0-9]{64}$/;

class CertificateContract extends Contract {
  async CreateCertificate(ctx, certificateNumber, fileHash) {
    this.validateCertificate(certificateNumber, fileHash);

    const key = this.certificateKey(ctx, certificateNumber);
    const existing = await ctx.stub.getState(key);

    if (existing.length > 0) {
      throw new Error(`Certificate ${certificateNumber} is already anchored.`);
    }

    const record = {
      certificate_number: certificateNumber,
      file_hash: fileHash,
      transaction_id: ctx.stub.getTxID(),
    };

    await ctx.stub.putState(key, Buffer.from(JSON.stringify(record)));

    return JSON.stringify(record);
  }

  async ReadCertificate(ctx, certificateNumber) {
    if (!CERTIFICATE_NUMBER_PATTERN.test(certificateNumber)) {
      throw new Error('Invalid certificate number.');
    }

    const data = await ctx.stub.getState(this.certificateKey(ctx, certificateNumber));

    if (data.length === 0) {
      throw new Error(`Certificate ${certificateNumber} does not exist.`);
    }

    return data.toString();
  }

  async VerifyCertificate(ctx, certificateNumber, fileHash) {
    if (!CERTIFICATE_NUMBER_PATTERN.test(certificateNumber) || !FILE_HASH_PATTERN.test(fileHash)) {
      throw new Error('Invalid certificate number or file hash.');
    }

    const data = await ctx.stub.getState(this.certificateKey(ctx, certificateNumber));

    if (data.length === 0) {
      return JSON.stringify({ exists: false, valid: false });
    }

    const record = JSON.parse(data.toString());

    return JSON.stringify({
      exists: true,
      valid: record.file_hash === fileHash,
      certificate_number: record.certificate_number,
      transaction_id: record.transaction_id,
    });
  }

  validateCertificate(certificateNumber, fileHash) {
    if (!CERTIFICATE_NUMBER_PATTERN.test(certificateNumber)) {
      throw new Error('Invalid certificate number.');
    }

    if (!FILE_HASH_PATTERN.test(fileHash)) {
      throw new Error('Invalid SHA-256 file hash.');
    }
  }

  certificateKey(ctx, certificateNumber) {
    return ctx.stub.createCompositeKey('certificate', [certificateNumber]);
  }
}

module.exports.contracts = [CertificateContract];
