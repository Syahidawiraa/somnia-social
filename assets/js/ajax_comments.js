document.addEventListener('DOMContentLoaded', () => {
    document.body.addEventListener('submit', async function(e) {
        if (e.target && e.target.classList.contains('ajax-comment-form')) {
            e.preventDefault();
            const form = e.target;
            
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn.innerHTML;
            
            // Extract content to check for TipAgent
            const contentInput = form.querySelector('textarea[name="content"], input[name="content"]');
            const text = contentInput.value;
            const tipMatch = text.match(/@TipAgent\s+([0-9.]+)/i);
            
            let tipTx = '';
            
            if (tipMatch) {
                const amount = parseFloat(tipMatch[1]);
                if (isNaN(amount) || amount <= 0) {
                    alert("Invalid tip amount.");
                    return;
                }
                
                // Find target wallet in the form
                const targetWalletInput = form.querySelector('input[id^="target_wallet"]');
                const targetWallet = targetWalletInput ? targetWalletInput.value.trim() : '';
                
                if (!targetWallet || targetWallet.length < 40) {
                    alert("Cannot send tip: Target user does not have a connected Web3 Wallet.");
                    return;
                }
                
                try {
                    let web3Provider = null;
                    if (typeof getPreferredProvider !== 'undefined') {
                        web3Provider = await getPreferredProvider();
                        if (!web3Provider) {
                            web3Provider = await openWalletSelector();
                        }
                    } else {
                        web3Provider = window.ethereum || window.okxwallet;
                    }
                    
                    if (!web3Provider) return; // User cancelled
                    
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = 'Waiting for Tx...';
                    
                    if (typeof ensureSomniaNetwork === 'function') {
                        await ensureSomniaNetwork(web3Provider);
                    }
                    const provider = new ethers.providers.Web3Provider(web3Provider, "any");
                    await provider.send("eth_requestAccounts", []);
                    const signer = provider.getSigner();
                    
                    const userAddress = await signer.getAddress();
                    if (typeof CURRENT_USER_WALLET !== 'undefined' && CURRENT_USER_WALLET !== '' && userAddress.toLowerCase() !== CURRENT_USER_WALLET.toLowerCase()) {
                        alert("Warning: The active account in your wallet extension (" + userAddress.substring(0,6) + "...) does not match the wallet connected to your profile! Please switch accounts in your extension.");
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalBtnText;
                        return;
                    }
                    
                    const tipAmountWei = ethers.utils.parseEther(amount.toString());
                    
                    submitBtn.innerHTML = 'Waiting for confirmation...';
                    
                    const tx = await signer.sendTransaction({
                        to: targetWallet,
                        value: tipAmountWei
                    });
                    
                    const receipt = await tx.wait();
                    if (receipt.status !== 1) {
                        throw new Error("Transaction failed on the blockchain.");
                    }
                    
                    tipTx = tx.hash;
                } catch (err) {
                    console.error(err);
                    let errMsg = err.message || "Unknown error";
                    if (errMsg.includes('User denied') || errMsg.includes('user rejected')) {
                        errMsg = "You rejected the transaction in your wallet.";
                    } else if (errMsg.includes('extension://')) {
                        errMsg = "Wallet extension encountered an error. Please check your wallet.";
                    }
                    alert("Transaction failed or rejected: " + errMsg);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                    return;
                }
            }
            
            // Proceed to AJAX submission
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Posting...';
            
            const formData = new FormData(form);
            if (tipTx) formData.append('tip_tx', tipTx);
            
            try {
                const res = await fetch('api/post_comment.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await res.json();
                
                if (data.success) {
                    const parentId = formData.get('parent_id');
                    let containerId = parentId ? 'replies-container-' + parentId : 'comments-list';
                    const container = document.getElementById(containerId);
                    
                    if (container) {
                        // Remove "No comments yet" message if it exists
                        const emptyMsg = container.querySelector('p');
                        if (emptyMsg && emptyMsg.textContent.includes('No comments yet')) {
                            emptyMsg.remove();
                        }
                        container.insertAdjacentHTML('beforeend', data.html);
                    }
                    
                    // Reset form
                    form.reset();
                    // If it's a reply form, hide it
                    if (parentId) {
                        const replyFormWrapper = document.getElementById('reply-form-' + parentId);
                        if (replyFormWrapper) replyFormWrapper.style.display = 'none';
                    }
                } else {
                    alert("Error: " + data.message);
                }
            } catch (err) {
                console.error(err);
                alert("An error occurred while posting the comment.");
            }
            
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
        }
    });
});
