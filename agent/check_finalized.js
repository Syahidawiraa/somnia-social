const { createPublicClient, http, parseAbiItem } = require('viem');
const RPC_URL = 'https://api.infra.testnet.somnia.network';
const platformAddress = '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776';
const targetRequestId = 3762735n;

async function main() {
    const publicClient = createPublicClient({ transport: http(RPC_URL) });
    const blockNumber = await publicClient.getBlockNumber();
    console.log("Current block:", blockNumber);

    console.log("Searching logs for RequestFinalized for ID:", targetRequestId);
    const logs = await publicClient.getLogs({
        address: platformAddress,
        event: parseAbiItem('event RequestFinalized(uint256 indexed requestId, uint8 status)'),
        fromBlock: blockNumber - 1000n,
        toBlock: blockNumber
    });

    const match = logs.find(log => log.args.requestId === targetRequestId);
    if (match) {
        console.log("Found matching RequestFinalized log!");
        console.log("  Tx Hash:", match.transactionHash);
        console.log("  Block:", match.blockNumber);
        console.log("  Status:", match.args.status, " (2:Success, 3:Failed, 4:TimedOut)");
        
        // Let's print the transaction receipt to see if any other logs were emitted
        const receipt = await publicClient.getTransactionReceipt({ hash: match.transactionHash });
        console.log("  All logs in finalizing tx:");
        receipt.logs.forEach((l, index) => {
            console.log(`    Log ${index}: address=${l.address}`);
        });
    } else {
        console.log("No RequestFinalized log found for this Request ID in the last 1000 blocks.");
    }
}

main();
