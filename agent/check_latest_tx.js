const { createPublicClient, http } = require('viem');
const RPC_URL = 'https://api.infra.testnet.somnia.network';
const accountAddress = '0x2ae278ED99e668b70D96619a3d680Eb9656E2395';

async function main() {
    const publicClient = createPublicClient({ transport: http(RPC_URL) });
    console.log("Fetching latest transaction for address:", accountAddress);
    try {
        const blockNumber = await publicClient.getBlockNumber();
        console.log("Current block:", blockNumber);
        
        // Scan logs from our address or related to our address
        // The createRequest method of SomniaAgents emits RequestCreated
        // Let's query RequestCreated logs for the last 1000 blocks
        const platformAddress = '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776';
        const platformAbi = [
            { type: 'event', name: 'RequestCreated', inputs: [{ type: 'uint256', name: 'requestId', indexed: true }, { type: 'uint256', name: 'agentId', indexed: true }, { type: 'uint256', name: 'perAgentBudget', indexed: false }, { type: 'bytes', name: 'payload', indexed: false }, { type: 'address[]', name: 'subcommittee', indexed: false }] }
        ];
        
        const logs = await publicClient.getLogs({
            address: platformAddress,
            event: {
                type: 'event',
                name: 'RequestCreated',
                inputs: [
                    { type: 'uint256', name: 'requestId', indexed: true },
                    { type: 'uint256', name: 'agentId', indexed: true },
                    { type: 'uint256', name: 'perAgentBudget', indexed: false },
                    { type: 'bytes', name: 'payload', indexed: false },
                    { type: 'address[]', name: 'subcommittee', indexed: false }
                ]
            },
            fromBlock: blockNumber - 500n,
            toBlock: blockNumber
        });
        
        console.log(`Found ${logs.length} RequestCreated events in the last 2000 blocks.`);
        if (logs.length > 0) {
            const lastLog = logs[logs.length - 1];
            console.log("Latest RequestCreated Log details:");
            console.log("  Transaction Hash:", lastLog.transactionHash);
            console.log("  Block Number:", lastLog.blockNumber);
            console.log("  Args:", lastLog.args);
            
            // Now check if it was finalized
            const finalLogs = await publicClient.getLogs({
                address: platformAddress,
                event: {
                    type: 'event',
                    name: 'RequestFinalized',
                    inputs: [
                        { type: 'uint256', name: 'requestId', indexed: true },
                        { type: 'uint8', name: 'status', indexed: false }
                    ]
                },
                fromBlock: lastLog.blockNumber,
                toBlock: blockNumber
            });
            const matchingFinal = finalLogs.find(fl => fl.args.requestId === lastLog.args.requestId);
            if (matchingFinal) {
                console.log("  Request WAS finalized!");
                console.log("    Finalized Tx:", matchingFinal.transactionHash);
                console.log("    Status:", matchingFinal.args.status);
            } else {
                console.log("  Request was NOT finalized in scanned range.");
            }
        }
    } catch (e) {
        console.error("Error:", e.message);
    }
}
main();
