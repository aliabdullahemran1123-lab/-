import { mkdir, readFile, writeFile } from 'node:fs/promises';
import path from 'node:path';
import ganache from 'ganache';
import { Contract, ContractFactory, JsonRpcProvider, Wallet } from 'ethers';
import solc from 'solc';

const contractUrl = new URL('../contracts/CertificateAnchor.sol', import.meta.url);

function compileContract(source) {
  const input = {
    language: 'Solidity',
    sources: {
      'CertificateAnchor.sol': { content: source },
    },
    settings: {
      outputSelection: {
        '*': {
          '*': ['abi', 'evm.bytecode.object'],
        },
      },
    },
  };
  const output = JSON.parse(solc.compile(JSON.stringify(input)));
  const errors = (output.errors ?? []).filter((error) => error.severity === 'error');

  if (errors.length > 0) {
    throw new Error(errors.map((error) => error.formattedMessage).join('\n'));
  }

  const artifact = output.contracts['CertificateAnchor.sol'].CertificateAnchor;
  return {
    abi: artifact.abi,
    bytecode: `0x${artifact.evm.bytecode.object}`,
  };
}

async function loadOrCreateMnemonic(filePath) {
  try {
    const saved = JSON.parse(await readFile(filePath, 'utf8'));
    if (typeof saved.mnemonic !== 'string' || saved.mnemonic.trim() === '') {
      throw new Error('Local EVM wallet file does not contain a mnemonic.');
    }
    return saved.mnemonic;
  } catch (error) {
    if (error.code !== 'ENOENT') {
      throw error;
    }
  }

  const mnemonic = Wallet.createRandom().mnemonic.phrase;
  await writeFile(filePath, JSON.stringify({ mnemonic }, null, 2), {
    encoding: 'utf8',
    flag: 'wx',
    mode: 0o600,
  });
  return mnemonic;
}

async function readContractAddress(filePath) {
  try {
    const saved = JSON.parse(await readFile(filePath, 'utf8'));
    return typeof saved.address === 'string' ? saved.address : null;
  } catch (error) {
    if (error.code === 'ENOENT') {
      return null;
    }
    throw error;
  }
}

export async function startLocalLedger({
  dataDirectory = path.resolve('data'),
  rpcHost = '127.0.0.1',
  rpcPort = 8545,
} = {}) {
  await mkdir(dataDirectory, { recursive: true });

  const walletPath = path.join(dataDirectory, 'local-wallet.json');
  const contractAddressPath = path.join(dataDirectory, 'contract-address.json');
  const mnemonic = await loadOrCreateMnemonic(walletPath);
  const chain = ganache.server({
    chain: { chainId: 1337, networkId: 1337 },
    database: { dbPath: path.join(dataDirectory, 'ledger') },
    wallet: { mnemonic, totalAccounts: 3 },
    logging: { quiet: true },
  });

  try {
    await chain.listen(rpcPort, rpcHost);
    const rpcAddress = chain.address();
    const provider = new JsonRpcProvider(`http://${rpcHost}:${rpcAddress.port}`);
    const network = await provider.getNetwork();
    const signer = await provider.getSigner(0);
    const source = await readFile(contractUrl, 'utf8');
    const artifact = compileContract(source);
    let contractAddress = await readContractAddress(contractAddressPath);

    if (contractAddress && await provider.getCode(contractAddress) === '0x') {
      contractAddress = null;
    }

    if (!contractAddress) {
      const factory = new ContractFactory(artifact.abi, artifact.bytecode, signer);
      const deployed = await factory.deploy();
      await deployed.waitForDeployment();
      contractAddress = await deployed.getAddress();
      await writeFile(contractAddressPath, JSON.stringify({ address: contractAddress }, null, 2), {
        encoding: 'utf8',
        mode: 0o600,
      });
    }

    const contract = new Contract(contractAddress, artifact.abi, signer);
    return {
      chain,
      provider,
      contract,
      contractAddress,
      chainId: Number(network.chainId),
      rpcHost,
      rpcPort: rpcAddress.port,
      async close() {
        provider.destroy();
        await chain.close();
      },
    };
  } catch (error) {
    await chain.close();
    throw error;
  }
}
