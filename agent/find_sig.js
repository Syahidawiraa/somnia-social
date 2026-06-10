const { keccak256, toBytes, stringToBytes } = require('viem');

const signatures = [
    "submitResponse(uint256,bytes,uint256,bool,uint256)",
    "submitResponse(uint256,bytes,uint256,uint8,uint256)",
    "submitResponse(uint256,bytes,uint256,bool)",
    "submitResponse(uint256,bytes,bool,uint256)",
    "submitResponse(uint256,bytes,bytes,bool,uint256)",
    "submitResponse(uint256,bytes,uint256,bool,uint256,bytes)",
    "submitResponse(uint256,bytes,bool,uint256,bytes)",
    "fulfillRequest(uint256,bytes)",
    "fulfill(uint256,bytes)",
    "callback(uint256,bytes)"
];

for (const sig of signatures) {
    const selector = keccak256(stringToBytes(sig)).slice(0, 10);
    console.log(`${sig} -> ${selector}`);
}
