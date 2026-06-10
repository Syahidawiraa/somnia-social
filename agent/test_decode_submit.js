const { createPublicClient, http, decodeFunctionData, decodeFunctionResult } = require('viem');
const RPC_URL = 'https://api.infra.testnet.somnia.network';
const txHash = '0xbfb065703c83fffeea72fbb214c538bad595057a7dfda766bfa2d7c564afc436';

const platformAbi = [{
    type: 'function',
    name: 'submitResponse',
    inputs: [
        { type: 'uint256', name: 'requestId' },
        { type: 'bytes', name: 'result' },
        { type: 'uint256', name: 'receipt' },
        { type: 'bool', name: 'success' },
        { type: 'uint256', name: 'executionCost' }
    ],
    outputs: []
}];

const agentMethodAbi = [{
    type: 'function', name: 'inferString',
    inputs: [ { type: 'string', name: 'prompt' }, { type: 'string', name: 'system' }, { type: 'bool', name: 'chainOfThought' }, { type: 'string[]', name: 'allowedValues' } ],
    outputs: [ { type: 'string', name: 'response' } ]
}];

async function main() {
    const publicClient = createPublicClient({ transport: http(RPC_URL) });
    const tx = await publicClient.getTransaction({ hash: txHash });
    
    const { functionName, args } = decodeFunctionData({
        abi: platformAbi,
        data: tx.input
    });
    
    console.log("Decoded function:", functionName);
    console.log("Decoded args:");
    console.log("  RequestId:", args[0]);
    console.log("  Result (bytes):", args[1]);
    console.log("  Receipt:", args[2]);
    console.log("  Success:", args[3]);
    console.log("  Execution Cost:", args[4]);
    
    // Now let's decode the result bytes using the agent's inferString ABI!
    const responseString = decodeFunctionResult({
        abi: agentMethodAbi,
        functionName: 'inferString',
        data: args[1]
    });
    console.log("\nDecoded Response String:", responseString);
}

main();
