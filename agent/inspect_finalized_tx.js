const { createPublicClient, http, parseAbiItem } = require('viem');
const RPC_URL = 'https://api.infra.testnet.somnia.network';
const platformAddress = '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776';

async function main() {
    const publicClient = createPublicClient({ transport: http(RPC_URL) });
    const blockNumber = await publicClient.getBlockNumber();
    console.log("Current block:", blockNumber);

    const logs = await publicClient.getLogs({
        address: platformAddress,
        event: parseAbiItem('event RequestFinalized(uint256 indexed requestId, uint8 status)'),
        fromBlock: blockNumber - 1000n,
        toBlock: blockNumber
    });

    console.log(`Found ${logs.length} RequestFinalized events in the last 1000 blocks.`);
    if (logs.length === 0) return;

    const lastLog = logs[logs.length - 1];
    console.log("\nAnalyzing transaction:", lastLog.transactionHash);
    const tx = await publicClient.getTransaction({ hash: lastLog.transactionHash });
    
    console.log("Tx Input (first 128 bytes):", tx.input.slice(0, 258));
    
    // Let's print the length of tx.input
    console.log("Tx Input Total Length:", tx.input.length);
}

main();
