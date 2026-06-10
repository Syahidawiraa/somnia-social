const { encodeFunctionData } = require('viem');

const abi = [{
  type: 'function',
  name: 'inferString',
  inputs: [
    { name: 'prompt', type: 'string' },
    { name: 'system', type: 'string' },
    { name: 'chainOfThought', type: 'bool' },
    { name: 'allowedValues', type: 'string[]' }
  ],
  outputs: [{ name: 'response', type: 'string' }]
}];

async function testRPC(prompt, system, cot, allowed) {
    const calldata = encodeFunctionData({
        abi,
        functionName: 'inferString',
        args: [prompt, system, cot, allowed]
    });

    try {
        const response = await fetch('https://api.infra.testnet.somnia.network', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                jsonrpc: '2.0',
                id: 1,
                method: 'eth_call',
                params: [{
                    to: '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776',
                    data: calldata
                }, 'latest']
            })
        });
        const data = await response.json();
        console.log(`Test [${prompt.substring(0,10)}] ->`, data.error ? data.error.message : 'SUCCESS');
    } catch (e) {
        console.log(`Test [${prompt.substring(0,10)}] -> ERROR:`, e.message);
    }
}

async function main() {
    await testRPC("Hello", "", false, []);
    await testRPC("Hello", "You are an AI", false, []);
    await testRPC("Hello", "You are an AI", true, []);
    await testRPC("Hello", "You are an AI", false, ["Hello", "World"]);
}
main();
