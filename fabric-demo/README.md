# VERIXA local Fabric demo

This prototype stores only a certificate number and its SHA-256 file hash on the ledger. It does not write student names, email addresses, grades, or other personal data to Fabric.

## Prerequisites

- Docker Desktop running with its Linux/WSL2 engine enabled.
- Hyperledger Fabric samples and binaries. Follow the official Fabric test-network setup guide: <https://hyperledger-fabric.readthedocs.io/en/latest/test_network.html>.
- Node.js 20 or newer.

On Windows, install an Ubuntu WSL2 distribution and enable it in Docker Desktop's WSL integration settings. Run the Fabric network and gateway inside Ubuntu. Keep the samples checkout outside this project, for example at `~/fabric-samples`. This is a separate Fabric prototype; the Laravel application uses the local EVM flow documented in `evm-demo/README.md`.

The Fabric test network is for development only. Do not use its sample identities, certificates, or default network settings in production.

## Start the sample network

From the `fabric-samples/test-network` directory, create the channel and deploy this chaincode:

```bash
./network.sh up createChannel -ca -c mychannel
./network.sh deployCC -ccn certificates -ccp "/mnt/d/توثيق الشهادات/verixa-app/fabric-demo/chaincode" -ccl javascript -c mychannel
```

Adjust the chaincode path if the project is stored elsewhere. Keep `fabric-samples` outside this project directory; local certificates and downloaded Fabric tools must not be committed.

## Start the gateway

Use the Org1 admin identity created by the test network. Set the following variables in the shell that launches the gateway; never commit certificates, private keys, or the API token:

```text
FABRIC_GATEWAY_TOKEN=<random secret of at least 32 characters>
FABRIC_TLS_CERT_PATH=<path to peer0.org1.example.com/tls/ca.crt>
FABRIC_IDENTITY_CERT_PATH=<path to users/Admin@org1.example.com/msp/signcerts/cert.pem>
FABRIC_IDENTITY_KEY_PATH=<path to the matching private key in users/Admin@org1.example.com/msp/keystore>
```

For the standard sample network, these certificate paths are under `~/fabric-samples/test-network/organizations/peerOrganizations/org1.example.com`. The private key filename is generated dynamically; select the key matching the admin certificate. A local demo token can be generated with `openssl rand -hex 32`.

Optional connection settings default to the standard Org1 test-network values:

```text
HOST=127.0.0.1
PORT=3000
FABRIC_PEER_ENDPOINT=localhost:7051
FABRIC_PEER_HOST_ALIAS=peer0.org1.example.com
FABRIC_MSP_ID=Org1MSP
FABRIC_CHANNEL_NAME=mychannel
FABRIC_CHAINCODE_NAME=certificates
```

Then install and run the gateway:

```bash
cd fabric-demo/gateway
npm install
npm start
```

The gateway can be tested independently with `GET /api/certificates/{certificate_number}`. It is not connected to the Laravel app's local EVM configuration.

The gateway reports a certificate as `committed` only after Fabric commits the transaction. Repeating an issue for the same certificate number fails instead of overwriting its original hash. `GET /api/certificates/{certificate_number}` reads the ledger record for manual testing.

## Stop the sample network

From `fabric-samples/test-network`, run:

```bash
./network.sh down
```

This removes the local test network and its ledger data.
