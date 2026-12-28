# VERIXA local EVM demo

This development-only setup runs a local Ethereum-compatible chain and the Laravel gateway in one Node.js process. It needs Node.js 20 or newer, but no Docker, WSL, cloud RPC account, or paid tokens. Transactions use simulated local gas and are not public or production records.

The contract stores only the certificate number and its SHA-256 file hash. Student names, emails, grades, PDFs, and other personal data stay in Laravel.

## Configure Laravel

In the Laravel project's `.env`, set:

```dotenv
BLOCKCHAIN_GATEWAY_URL=http://127.0.0.1:3000/api
BLOCKCHAIN_GATEWAY_TOKEN=<same random token used by the gateway>
BLOCKCHAIN_GATEWAY_TIMEOUT=8
```

Generate a local token in PowerShell with Node.js:

```powershell
node -e "console.log(require('node:crypto').randomBytes(32).toString('hex'))"
```

Copy the result to the Laravel `.env` and into the `BLOCKCHAIN_GATEWAY_TOKEN` environment variable in the terminal that starts the gateway. Do not commit or share the token.

## Start the local chain and gateway

From the `evm-demo` directory:

```powershell
npm install
$env:BLOCKCHAIN_GATEWAY_TOKEN = "<same random token>"
npm start
```

The process starts Ganache's local EVM on `127.0.0.1:8545` and the authenticated HTTP gateway on `127.0.0.1:3000`. Keep this terminal open. Then, from the Laravel project directory, run:

```powershell
php artisan config:clear
php artisan migrate
php artisan serve
```

Issuing a certificate sends only its certificate number and file hash to the gateway. The gateway waits for the local EVM receipt before Laravel marks the certificate verified. The certificate detail page shows the transaction hash, chain ID, block number, and contract address.

## Local data and reset

The first run creates `evm-demo/data/` containing the local chain database, deployed contract address, and a randomly generated development wallet. Keep this directory between runs to preserve the ledger. It is git-ignored; never share or commit it. Deleting it resets the local chain, so previously verified local transactions will no longer exist.

The RPC and gateway bind to loopback and are for local testing only. Do not expose them to the Internet, use this wallet for real funds, or use this configuration in production.

Run the local contract and gateway tests with:

```powershell
npm test
```
