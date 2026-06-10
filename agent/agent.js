const {
    createPublicClient,
    createWalletClient,
    http,
    webSocket,
    encodeFunctionData,
    decodeFunctionData,
    decodeFunctionResult,
    decodeEventLog
} = require('viem');
const { privateKeyToAccount } = require('viem/accounts');
const fs = require('fs');
const path = require('path');

// ---------------------------------------------------------------------------
// Config & .env
// ---------------------------------------------------------------------------
try {
    const envPath = path.join(__dirname, '.env');
    if (fs.existsSync(envPath)) {
        fs.readFileSync(envPath, 'utf8').split('\n').forEach(line => {
            const match = line.match(/^([^=]+)=(.*)$/);
            if (match) process.env[match[1].trim()] = match[2].trim();
        });
    }
} catch (e) {}

const PRIVATE_KEY = process.env.PRIVATE_KEY;
if (!PRIVATE_KEY) {
    console.error("Missing PRIVATE_KEY in agent/.env");
    process.exit(1);
}

// Use the infra endpoint (confirmed working, correct block range support)
const PLATFORM_ADDRESS = '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776';
const RPC_URL  = 'https://api.infra.testnet.somnia.network';
const WS_URL   = 'wss://api.infra.testnet.somnia.network/ws';
const AGENT_ID = 12847293847561029384n; // LLM Inference Agent

// Per-agent cost for LLM (0.07 STT) and default subcommittee size
const PER_AGENT_EXECUTION_COST = 70000000000000000n;
const SUBCOMMITTEE_SIZE        = 3n;

// How long to wait for an on-chain finalization (ms)
const ON_CHAIN_TIMEOUT_MS = 60_000;

// ---------------------------------------------------------------------------
// ABIs
// ---------------------------------------------------------------------------
const ResponseStatus = { None: 0, Pending: 1, Success: 2, Failed: 3, TimedOut: 4 };

const platformAbi = [
    {
        type: 'function', name: 'createRequest', stateMutability: 'payable',
        inputs: [
            { type: 'uint256', name: 'agentId' },
            { type: 'address', name: 'callbackAddress' },
            { type: 'bytes4',  name: 'callbackSelector' },
            { type: 'bytes',   name: 'payload' }
        ],
        outputs: [{ type: 'uint256', name: 'requestId' }]
    },
    {
        type: 'function', name: 'getRequestDeposit', stateMutability: 'view',
        inputs: [], outputs: [{ type: 'uint256', name: '' }]
    },
    {
        type: 'function', name: 'getRequest', stateMutability: 'view',
        inputs: [{ type: 'uint256', name: 'requestId' }],
        outputs: [{
            type: 'tuple',
            components: [
                { type: 'uint256', name: 'id' },
                { type: 'address', name: 'requester' },
                { type: 'address', name: 'callbackAddress' },
                { type: 'bytes4', name: 'callbackSelector' },
                { type: 'address[]', name: 'subcommittee' },
                { type: 'tuple[]', name: 'responses', components: [
                    { type: 'address', name: 'validator' },
                    { type: 'bytes', name: 'result' },
                    { type: 'uint8', name: 'status' },
                    { type: 'uint256', name: 'receipt' },
                    { type: 'uint256', name: 'timestamp' },
                    { type: 'uint256', name: 'executionCost' }
                ]},
                { type: 'uint256', name: 'responseCount' },
                { type: 'uint256', name: 'failureCount' },
                { type: 'uint256', name: 'threshold' },
                { type: 'uint256', name: 'createdAt' },
                { type: 'uint256', name: 'deadline' },
                { type: 'uint8', name: 'status' },
                { type: 'uint8', name: 'consensusType' },
                { type: 'uint256', name: 'remainingBudget' },
                { type: 'uint256', name: 'perAgentBudget' }
            ]
        }]
    },
    {
        // Selector 0x5dae1f1c — confirmed from live transaction inspection
        type: 'function', name: 'submitResponse', stateMutability: 'nonpayable',
        inputs: [
            { type: 'uint256', name: 'requestId' },
            { type: 'bytes',   name: 'result' },
            { type: 'uint256', name: 'receipt' },
            { type: 'bool',    name: 'success' },
            { type: 'uint256', name: 'executionCost' }
        ],
        outputs: []
    },
    {
        type: 'event', name: 'RequestCreated',
        inputs: [
            { type: 'uint256', name: 'requestId',    indexed: true },
            { type: 'uint256', name: 'agentId',      indexed: true },
            { type: 'uint256', name: 'perAgentBudget', indexed: false },
            { type: 'bytes',   name: 'payload',      indexed: false },
            { type: 'address[]', name: 'subcommittee', indexed: false }
        ]
    },
    {
        type: 'event', name: 'RequestFinalized',
        inputs: [
            { type: 'uint256', name: 'requestId', indexed: true },
            { type: 'uint8',   name: 'status',    indexed: false }
        ]
    }
];

const agentMethodAbi = [{
    type: 'function', name: 'inferChat',
    inputs: [
        { type: 'string[]', name: 'roles' },
        { type: 'string[]', name: 'messages' },
        { type: 'bool', name: 'chainOfThought' }
    ],
    outputs: [{ type: 'string', name: 'response' }]
}];

// ---------------------------------------------------------------------------
// Pollinations.ai fallback (free, no key needed)
// ---------------------------------------------------------------------------
async function pollinationsFallback(prompt, system) {
    try {
        const messages = [];
        if (system) messages.push({ role: 'system', content: system });
        messages.push({ role: 'user', content: prompt });

        const body = JSON.stringify({ messages, model: 'openai', seed: 42 });

        // Node 18+ has native fetch; for older Node we use https module
        let result = null;
        if (typeof fetch !== 'undefined') {
            const resp = await fetch('https://text.pollinations.ai/', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body,
                signal: AbortSignal.timeout ? AbortSignal.timeout(25_000) : undefined
            });
            if (resp.ok) result = await resp.text();
        } else {
            const https = require('https');
            result = await new Promise((resolve, reject) => {
                const url = new URL('https://text.pollinations.ai/');
                const req = https.request({
                    hostname: url.hostname, port: 443, path: url.pathname,
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Content-Length': Buffer.byteLength(body) }
                }, res => {
                    let data = '';
                    res.on('data', c => data += c);
                    res.on('end', () => resolve(res.statusCode === 200 ? data : null));
                });
                req.on('error', reject);
                req.setTimeout(25_000, () => { req.destroy(); reject(new Error('timeout')); });
                req.write(body);
                req.end();
            });
        }
        return result ? result.trim() : null;
    } catch (e) {
        return null;
    }
}

// ---------------------------------------------------------------------------
// Main
// ---------------------------------------------------------------------------
async function main() {
    // Read JSON params from stdin
    let params;
    try {
        const input = fs.readFileSync(0, 'utf-8');
        params = JSON.parse(input);
    } catch (e) {
        console.error("Invalid input JSON");
        process.exit(1);
    }

    const prompt        = params.prompt        || '';
    const system        = params.system        || '';
    const chainOfThought = params.chainOfThought || false;
    const allowedValues = params.allowedValues  || [];

    const roles = [];
    const messages = [];

    if (system) {
        roles.push("system");
        messages.push(system);
    }
    roles.push("user");
    messages.push(prompt);

    // Setup viem clients
    const account     = privateKeyToAccount(PRIVATE_KEY.startsWith('0x') ? PRIVATE_KEY : `0x${PRIVATE_KEY}`);
    const walletClient = createWalletClient({ account, transport: http(RPC_URL) });
    const publicClient = createPublicClient({ transport: http(RPC_URL) });
    const wsClient     = createPublicClient({ transport: webSocket(WS_URL) });

    // Encode the agent call payload
    const payload = encodeFunctionData({
        abi: agentMethodAbi,
        functionName: 'inferChat',
        args: [roles, messages, chainOfThought]
    });

    try {
        // 1. Calculate deposit
        const reserve  = await publicClient.readContract({ address: PLATFORM_ADDRESS, abi: platformAbi, functionName: 'getRequestDeposit' });
        const reward   = PER_AGENT_EXECUTION_COST * SUBCOMMITTEE_SIZE;
        const deposit  = reserve + reward;

        // 2. Submit createRequest on-chain
        const hash = await walletClient.writeContract({
            address: PLATFORM_ADDRESS, abi: platformAbi, functionName: 'createRequest',
            args: [AGENT_ID, '0x0000000000000000000000000000000000000000', '0x00000000', payload],
            value: deposit
        });

        // 3. Extract requestId from the transaction receipt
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

        if (requestId == null) throw new Error('RequestCreated event not found in tx receipt');

        // 4. Wait for RequestFinalized event via WebSocket, with timeout
        const finalizedEvent = await new Promise((resolve) => {
            let unwatch;
            const timer = setTimeout(() => {
                if (unwatch) unwatch();
                resolve(null);
            }, ON_CHAIN_TIMEOUT_MS);

            unwatch = wsClient.watchContractEvent({
                address: PLATFORM_ADDRESS,
                abi: platformAbi,
                eventName: 'RequestFinalized',
                onLogs: (logs) => {
                    for (const log of logs) {
                        if (log.args.requestId === requestId) {
                            clearTimeout(timer);
                            if (unwatch) unwatch();
                            resolve(log);
                        }
                    }
                }
            });
        });

        if (!finalizedEvent) {
            // Timed out waiting for on-chain finalization — use Pollinations fallback
            const fallback = await pollinationsFallback(prompt, system);
            if (fallback) {
                console.log(fallback);
                process.exit(0);
            }
            throw new Error('On-chain request timed out and fallback also failed');
        }

        const status = Number(finalizedEvent.args.status);
        if (status !== ResponseStatus.Success) {
            throw new Error(status === ResponseStatus.Failed ? 'Agent execution failed' : 'Request timed out on-chain');
        }

        // 5. Decode result from the finalizing transaction's input
        //    The platform deletes the request record after finalization so
        //    getRequest() would revert. Instead we read the submitResponse()
        //    calldata from the tx that triggered RequestFinalized.
        const finalizingTx = await publicClient.getTransaction({ hash: finalizedEvent.transactionHash });
        const { args: submitArgs } = decodeFunctionData({
            abi: platformAbi,
            data: finalizingTx.input
        });

        // submitArgs[0] = requestId, submitArgs[1] = result bytes
        const resultBytes = submitArgs[1];
        const response = decodeFunctionResult({
            abi: agentMethodAbi,
            functionName: 'inferChat',
            data: resultBytes
        });

        // Remove asterisks and em/en-dashes per original UX requirement
        const cleaned = response.replace(/[*—–]/g, '');
        console.log(cleaned);
        process.exit(0);

    } catch (e) {
        // Last-resort: try Pollinations before giving up
        const fallback = await pollinationsFallback(prompt, system);
        if (fallback) {
            console.log(fallback.replace(/[*—–]/g, ''));
            process.exit(0);
        }

        console.error("Web3 Error:", e.message);
        process.exit(1);
    }
}

main();
