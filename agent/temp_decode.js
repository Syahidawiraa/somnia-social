const { createPublicClient, http, parseAbiItem } = require('viem');
const publicClient = createPublicClient({ transport: http('https://dream-rpc.somnia.network/') });
async function test() {
  const latest = await publicClient.getBlockNumber();
  const logs = await publicClient.getLogs({
    address: '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776',
    event: parseAbiItem('event RequestFinalized(uint256 indexed requestId, uint8 status)'),
    fromBlock: latest - 1000n,
    toBlock: latest
  });
  if (logs.length > 0) {
    const txHash = logs[logs.length-1].transactionHash;
    const tx = await publicClient.getTransaction({ hash: txHash });
    const buf = Buffer.from(tx.input.slice(2), 'hex');
    const innerBuf = buf.slice(100);
    const strLen = Number(innerBuf.readBigUInt64BE(56));
    console.log("String Length:", strLen);
    const strBytes = innerBuf.slice(64, 64 + strLen);
    console.log("Decoded String:", strBytes.toString('utf8'));
  }
}
test();
