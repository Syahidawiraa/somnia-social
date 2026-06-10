const { createPublicClient, http, formatEther } = require('viem');
const { privateKeyToAccount } = require('viem/accounts');
const fs = require('fs');
const path = require('path');

// Minimal .env parser
let privateKey;
try {
    const envPath = path.join(__dirname, '.env');
    if (fs.existsSync(envPath)) {
        fs.readFileSync(envPath, 'utf8').split('\n').forEach(line => {
            const match = line.match(/^([^=]+)=(.*)$/);
            if (match && match[1].trim() === 'PRIVATE_KEY') {
                privateKey = match[2].trim();
            }
        });
    }
} catch (e) {}

if (!privateKey) {
    console.error("Missing PRIVATE_KEY in agent/.env");
    process.exit(1);
}

const RPC_URL = 'https://api.infra.testnet.somnia.network'; // Let's use the correct testnet RPC from docs
const platformAddress = '0x037Bb9C718F3f7fe5eCBDB0b600D607b52706776';

async function main() {
    const account = privateKeyToAccount(privateKey.startsWith('0x') ? privateKey : `0x${privateKey}`);
    console.log("Derived Address:", account.address);

    const publicClient = createPublicClient({ transport: http(RPC_URL) });
    try {
        const balance = await publicClient.getBalance({ address: account.address });
        console.log("Balance:", formatEther(balance), "STT");
        
        // Also check if we can query getRequestDeposit
        const platformAbi = [
            { type: 'function', name: 'getRequestDeposit', inputs: [], outputs: [{ type: 'uint256', name: '' }], stateMutability: 'view' }
        ];
        const reserve = await publicClient.readContract({
            address: platformAddress,
            abi: platformAbi,
            functionName: 'getRequestDeposit'
        });
        console.log("Min Deposit Required:", formatEther(reserve), "STT");
    } catch (e) {
        console.error("Error connecting to testnet:", e.message);
    }
}

main();
