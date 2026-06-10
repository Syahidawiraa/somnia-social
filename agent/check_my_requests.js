const { createPublicClient, http } = require('viem');
const RPC_URL = 'https://api.infra.testnet.somnia.network';
const walletAddress = '0x2ae278ED99e668b70D96619a3d680Eb9656E2395';
const platformAddress = '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776';

const platformAbi = [
    {
        type: 'function',
        name: 'getRequest',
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
        }],
        stateMutability: 'view'
    },
    { type: 'event', name: 'RequestCreated', inputs: [{ type: 'uint256', name: 'requestId', indexed: true }, { type: 'uint256', name: 'agentId', indexed: true }, { type: 'uint256', name: 'perAgentBudget', indexed: false }, { type: 'bytes', name: 'payload', indexed: false }, { type: 'address[]', name: 'subcommittee', indexed: false }] }
];

async function main() {
    const publicClient = createPublicClient({ transport: http(RPC_URL) });
    const blockNumber = await publicClient.getBlockNumber();
    console.log("Current block:", blockNumber);

    console.log("Scanning last 1000 blocks for RequestCreated events...");
    const logs = await publicClient.getLogs({
        address: platformAddress,
        event: platformAbi[1],
        fromBlock: blockNumber - 1000n,
        toBlock: blockNumber
    });

    console.log(`Found ${logs.length} RequestCreated events.`);

    for (const log of logs) {
        const reqId = log.args.requestId;
        try {
            const req = await publicClient.readContract({
                address: platformAddress,
                abi: platformAbi,
                functionName: 'getRequest',
                args: [reqId]
            });
            if (req.requester.toLowerCase() === walletAddress.toLowerCase()) {
                console.log(`\nMatch! Request ID: ${reqId}`);
                console.log(`  Agent ID: ${log.args.agentId}`);
                console.log(`  Status: ${req.status} (0:None, 1:Pending, 2:Success, 3:Failed, 4:TimedOut)`);
                console.log(`  Response Count: ${req.responseCount}`);
                console.log(`  Per Agent Budget: ${req.perAgentBudget}`);
                if (req.responses.length > 0) {
                    console.log(`  First Response Status: ${req.responses[0].status}`);
                    console.log(`  First Response Result: ${req.responses[0].result}`);
                }
            }
        } catch (e) {
            // Might have been deleted/purged
            console.log(`Request ID ${reqId} failed to load (might be deleted): ${e.message}`);
        }
    }
}
main();
