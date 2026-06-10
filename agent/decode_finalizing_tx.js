const { createPublicClient, http } = require('viem');
const RPC_URL = 'https://api.infra.testnet.somnia.network';
const txHash = '0xbfb065703c83fffeea72fbb214c538bad595057a7dfda766bfa2d7c564afc436';

async function main() {
    const publicClient = createPublicClient({ transport: http(RPC_URL) });
    try {
        console.log("Fetching tx:", txHash);
        const tx = await publicClient.getTransaction({ hash: txHash });
        console.log("To:", tx.to);
        console.log("From:", tx.from);
        console.log("Value:", tx.value);
        console.log("Input data (hex):", tx.input);
        
        // Let's analyze the input data
        // The first 4 bytes of input is the selector
        const selector = tx.input.slice(0, 10);
        console.log("Function Selector:", selector);
    } catch (e) {
        console.error("Error:", e.message);
    }
}

main();
