const { createPublicClient, http } = require('viem');
const RPC_URL = 'https://api.infra.testnet.somnia.network';
const accountAddress = '0x2ae278ED99e668b70D96619a3d680Eb9656E2395';

async function main() {
    const publicClient = createPublicClient({ transport: http(RPC_URL) });
    console.log("Checking transaction count for", accountAddress);
    try {
        const txCount = await publicClient.getTransactionCount({ address: accountAddress });
        console.log("Transaction count (nonce):", txCount);
        
        // Let's get the latest block number
        const blockNumber = await publicClient.getBlockNumber();
        console.log("Current block number:", blockNumber);
    } catch (e) {
        console.error("Error:", e.message);
    }
}
main();
