const { createPublicClient, http, webSocket } = require('viem');

const DREAM_RPC = 'https://dream-rpc.somnia.network/';
const DREAM_WS = 'wss://dream-rpc.somnia.network/ws';

const INFRA_RPC = 'https://api.infra.testnet.somnia.network';
const INFRA_WS = 'wss://api.infra.testnet.somnia.network/ws';

async function test(name, rpcUrl, wsUrl) {
    console.log(`Testing ${name}...`);
    try {
        const publicClient = createPublicClient({ transport: http(rpcUrl) });
        const blockNumber = await publicClient.getBlockNumber();
        console.log(`  RPC Success! Block number: ${blockNumber}`);
    } catch (e) {
        console.log(`  RPC Failed: ${e.message}`);
    }

    try {
        const wsClient = createPublicClient({ transport: webSocket(wsUrl) });
        const blockNumber = await wsClient.getBlockNumber();
        console.log(`  WS Success! Block number: ${blockNumber}`);
        // clean up ws connection if possible, but viem handles it or we exit anyway
    } catch (e) {
        console.log(`  WS Failed: ${e.message}`);
    }
}

async function main() {
    await test("Dream Nodes", DREAM_RPC, DREAM_WS);
    await test("Infra Nodes", INFRA_RPC, INFRA_WS);
    process.exit(0);
}

main();
