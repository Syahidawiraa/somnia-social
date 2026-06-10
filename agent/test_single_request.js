const { createPublicClient, createWalletClient, http, encodeFunctionData, decodeEventLog } = require('viem');
const { privateKeyToAccount } = require('viem/accounts');
const fs = require('fs');
const path = require('path');

// Minimal .env parser
let privateKey;
try {
    const envPath = path.join(__dirname, '.env');
    if (fs.existsSync(envPath)) {
        fs.readFileSync(envPath, 'utf8').split('\n').forEach(line => {
            const match = line.match(/^([^=]+)=(.*)$/);
            if (match && match[1].trim() === 'PRIVATE_KEY') {
                privateKey = match[2].trim();
            }
        });
    }
} catch (e) {}

if (!privateKey) {
    console.error("Missing PRIVATE_KEY in agent/.env");
    process.exit(1);
}

const PLATFORM_ADDRESS = '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776';
const RPC_URL = 'https://api.infra.testnet.somnia.network';
const AGENT_ID = 12847293847561029384n; // LLM Inference Agent
const PER_AGENT_EXECUTION_COST = 70000000000000000n; // 0.07 STT
const SUBCOMMITTEE_SIZE = 3n;

const platformAbi = [
  { type: 'function', name: 'createRequest', inputs: [{ type: 'uint256', name: 'agentId' }, { type: 'address', name: 'callbackAddress' }, { type: 'bytes4', name: 'callbackSelector' }, { type: 'bytes', name: 'payload' }], outputs: [{ type: 'uint256', name: 'requestId' }], stateMutability: 'payable' },
  { type: 'function', name: 'getRequestDeposit', inputs: [], outputs: [{ type: 'uint256', name: '' }], stateMutability: 'view' },
  { type: 'function', name: 'getRequest', inputs: [{ type: 'uint256', name: 'requestId' }], outputs: [{ type: 'tuple', components: [ { type: 'uint256', name: 'id' }, { type: 'address', name: 'requester' }, { type: 'address', name: 'callbackAddress' }, { type: 'bytes4', name: 'callbackSelector' }, { type: 'address[]', name: 'subcommittee' }, { type: 'tuple[]', name: 'responses', components: [ { type: 'address', name: 'validator' }, { type: 'bytes', name: 'result' }, { type: 'uint8', name: 'status' }, { type: 'uint256', name: 'receipt' }, { type: 'uint256', name: 'timestamp' }, { type: 'uint256', name: 'executionCost' } ]}, { type: 'uint256', name: 'responseCount' }, { type: 'uint256', name: 'failureCount' }, { type: 'uint256', name: 'threshold' }, { type: 'uint256', name: 'createdAt' }, { type: 'uint256', name: 'deadline' }, { type: 'uint8', name: 'status' }, { type: 'uint8', name: 'consensusType' }, { type: 'uint256', name: 'remainingBudget' }, { type: 'uint256', name: 'perAgentBudget' } ]}], stateMutability: 'view' },
  { type: 'event', name: 'RequestCreated', inputs: [{ type: 'uint256', name: 'requestId', indexed: true }, { type: 'uint256', name: 'agentId', indexed: true }, { type: 'uint256', name: 'perAgentBudget', indexed: false }, { type: 'bytes', name: 'payload', indexed: false }, { type: 'address[]', name: 'subcommittee', indexed: false }] }
];

const agentMethodAbi = [{
  type: 'function', name: 'inferString',
  inputs: [ { type: 'string', name: 'prompt' }, { type: 'string', name: 'system' }, { type: 'bool', name: 'chainOfThought' }, { type: 'string[]', name: 'allowedValues' } ],
  outputs: [ { type: 'string', name: 'response' } ]
}];

async function main() {
    const account = privateKeyToAccount(privateKey.startsWith('0x') ? privateKey : `0x${privateKey}`);
    const walletClient = createWalletClient({ account, transport: http(RPC_URL) });
    const publicClient = createPublicClient({ transport: http(RPC_URL) });

    console.log("Encoding payload...");
    const payload = encodeFunctionData({
        abi: agentMethodAbi,
        functionName: 'inferString',
        args: ["Hello from test script!", "You are a friendly AI assistant", false, []]
    });

    console.log("Reading deposit info...");
    const reserve = await publicClient.readContract({ address: PLATFORM_ADDRESS, abi: platformAbi, functionName: 'getRequestDeposit' });
    const reward = PER_AGENT_EXECUTION_COST * SUBCOMMITTEE_SIZE;
    const deposit = reserve + reward;
    console.log(`Reserve: ${reserve}, Reward: ${reward}, Total Deposit: ${deposit}`);

    console.log("Sending createRequest transaction...");
    const hash = await walletClient.writeContract({
        address: PLATFORM_ADDRESS, abi: platformAbi, functionName: 'createRequest',
        args: [AGENT_ID, '0x0000000000000000000000000000000000000000', '0x00000000', payload],
        value: deposit
    });
    console.log("Tx Hash:", hash);

    console.log("Waiting for receipt...");
    const receipt = await publicClient.waitForTransactionReceipt({ hash });
    let requestId = null;
    for (const log of receipt.logs) {
        try {
            const decoded = decodeEventLog({ abi: platformAbi, data: log.data, topics: log.topics });
            if (decoded.eventName === 'RequestCreated') {
                requestId = decoded.args.requestId;
                break;
            }
        } catch (e) {}
    }

    if (requestId == null) {
        console.error("RequestCreated event not found in receipt!");
        process.exit(1);
    }
    console.log("Request ID:", requestId);

    console.log("Polling request status for 60 seconds...");
    const start = Date.now();
    while (Date.now() - start < 60000) {
        try {
            const req = await publicClient.readContract({
                address: PLATFORM_ADDRESS,
                abi: platformAbi,
                functionName: 'getRequest',
                args: [requestId]
            });
            console.log(`[${Math.round((Date.now() - start)/1000)}s] Status: ${req.status} (1:Pending, 2:Success, 3:Failed, 4:TimedOut), Responses: ${req.responseCount}/${req.subcommittee.length}`);
            if (req.status > 1) {
                console.log("Finalized on-chain state reached!");
                break;
            }
        } catch (e) {
            console.log(`[${Math.round((Date.now() - start)/1000)}s] getRequest reverted (likely deleted/finalized): ${e.message}`);
            break;
        }
        await new Promise(r => setTimeout(r, 2000));
    }
    console.log("Done");
}

main();
