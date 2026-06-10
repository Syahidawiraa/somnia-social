    </main>

    
    <!-- Global Report Modal -->
    <div id="reportModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:9999; align-items:center; justify-content:center;">
        <div style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:12px; width:90%; max-width:400px; padding:2rem; position:relative;">
            <h3 style="margin-bottom:1.5rem;">Report Content</h3>
            <form id="reportForm">
                <input type="hidden" id="reportEntityType" name="entity_type" value="">
                <input type="hidden" id="reportEntityId" name="entity_id" value="">
                
                <div class="form-group" style="margin-bottom:1rem;">
                    <label style="display:block; margin-bottom:0.5rem; color:#aaa;">Category</label>
                    <select id="reportCategory" name="category" class="form-control" style="width:100%;" required>
                        <option value="">Select a reason...</option>
                        <option value="Spam / Scams">Spam / Scams</option>
                        <option value="Harassment or Hate Speech">Harassment or Hate Speech</option>
                        <option value="Inappropriate Content">Inappropriate Content</option>
                        <option value="Impersonation">Impersonation</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom:1.5rem;">
                    <label style="display:block; margin-bottom:0.5rem; color:#aaa;">Reason (Details)</label>
                    <textarea id="reportReason" name="reason" class="form-control" rows="3" style="width:100%; resize:vertical;" placeholder="Provide more context..." required></textarea>
                </div>
                
                <div style="display:flex; justify-content:flex-end; gap:1rem;">
                    <button type="button" class="btn btn-outline" onclick="closeReportModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Report</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Global Lightbox Modal -->
    <div id="somniaLightbox" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.9); z-index:10000; align-items:center; justify-content:center; cursor:zoom-out; opacity:0; transition: opacity 0.2s ease;">
        <img id="somniaLightboxImg" src="" style="max-width:90%; max-height:90%; object-fit:contain; box-shadow:0 0 30px rgba(0,0,0,0.8); border-radius:8px; transform:scale(0.95); transition: transform 0.2s ease;">
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const lightbox = document.getElementById('somniaLightbox');
        const lightboxImg = document.getElementById('somniaLightboxImg');
        
        document.body.addEventListener('click', (e) => {
            if (e.target.classList.contains('somnia-lightbox')) {
                lightboxImg.src = e.target.src;
                lightbox.style.display = 'flex';
                // Trigger reflow for transition
                void lightbox.offsetWidth;
                lightbox.style.opacity = '1';
                lightboxImg.style.transform = 'scale(1)';
            }
        });
        
        lightbox.addEventListener('click', () => {
            lightbox.style.opacity = '0';
            lightboxImg.style.transform = 'scale(0.95)';
            setTimeout(() => {
                lightbox.style.display = 'none';
            }, 200);
        });
    });
    </script>
    
    <script>
    function openReportModal(type, id) {
        document.getElementById('reportEntityType').value = type;
        document.getElementById('reportEntityId').value = id;
        document.getElementById('reportModal').style.display = 'flex';
    }
    
    function closeReportModal() {
        document.getElementById('reportModal').style.display = 'none';
        document.getElementById('reportForm').reset();
    }
    
    document.getElementById('reportForm')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const submitBtn = this.querySelector('button[type="submit"]');
        const origText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting...';
        
        try {
            const formData = new FormData(this);
            const res = await fetch('api/report.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                alert('Report submitted successfully. Thank you.');
                closeReportModal();
            } else {
                alert('Error: ' + data.message);
            }
        } catch (err) {
            alert('An error occurred.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = origText;
        }
    });
    </script>
    
    <!-- Global Reply Modal -->
    <div id="replyModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999; align-items:flex-start; justify-content:center; overflow-y:auto; padding-top:2rem; padding-bottom:2rem;">
        <div style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:16px; width:95%; max-width:600px; padding:0; position:relative; display:flex; flex-direction:column;">
            
            <!-- Modal Header -->
            <div style="display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-bottom:1px solid rgba(255,255,255,0.05);">
                <button type="button" onclick="closeReplyModal()" style="background:transparent; border:none; color:var(--color-text); font-size:1.5rem; cursor:pointer; line-height:1;">&times;</button>
                <span style="color:var(--color-primary); font-weight:bold; font-size:0.9rem; cursor:pointer;">Drafts</span>
            </div>

            <!-- Modal Body -->
            <div style="padding:1.5rem; display:flex; flex-direction:column;">
                
                <!-- Original Post Context -->
                <div style="display:flex; margin-bottom:1rem; position:relative;">
                    <!-- Left Avatar & Line -->
                    <div style="display:flex; flex-direction:column; align-items:center; margin-right:1rem; width:48px;">
                        <img id="rm-author-avatar" src="" style="width:48px; height:48px; border-radius:50%; object-fit:cover; background:#333;">
                        <div style="width:2px; background:var(--color-border); flex-grow:1; margin-top:0.5rem; margin-bottom:0.5rem; min-height:40px;"></div>
                    </div>
                    <!-- Right Content -->
                    <div style="flex:1; padding-bottom:1.5rem;">
                        <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.25rem;">
                            <strong id="rm-author-name" style="color:var(--color-primary); font-size:1rem;"></strong>
                            <span id="rm-author-handle" style="color:var(--color-text-muted); font-size:0.9rem;"></span>
                            <span style="color:var(--color-text-muted); font-size:0.9rem;">·</span>
                            <span id="rm-time" style="color:var(--color-text-muted); font-size:0.9rem;"></span>
                        </div>
                        <div id="rm-content" style="color:#ddd; font-size:1rem; line-height:1.5; margin-bottom:1rem; overflow-wrap:anywhere;"></div>
                        <div style="color:var(--color-text-muted); font-size:0.9rem;">
                            Replying to <span id="rm-replying-to" style="color:var(--color-primary);"></span>
                        </div>
                    </div>
                </div>

                <!-- Current User Reply Area -->
                <div style="display:flex;">
                    <div style="margin-right:1rem; width:48px; flex-shrink:0;">
                        <div style="width:48px; height:48px; border-radius:50%; background:#444; overflow:hidden;" id="rm-my-avatar-container"></div>
                    </div>
                    <div style="flex:1; display:flex; flex-direction:column;">
                        <form id="replyModalForm" enctype="multipart/form-data">
                            <input type="hidden" name="entity_type" id="rm-entity-type" value="community">
                            <input type="hidden" name="entity_id" id="rm-entity-id" value="">
                            
                            <textarea id="rm-textarea" name="content" rows="3" placeholder="Post your reply" required style="width:100%; background:transparent; border:none; color:var(--color-text); font-size:1.1rem; resize:none; outline:none; font-family:inherit; padding-top:0.5rem;"></textarea>
                            
                            <!-- Image Preview Area -->
                            <div id="rm-image-preview-container" style="display:none; margin-top:1rem; position:relative; width:fit-content;">
                                <button type="button" onclick="clearRmImage()" style="position:absolute; top:4px; right:4px; background:rgba(0,0,0,0.6); color:white; border:none; border-radius:50%; width:24px; height:24px; display:flex; align-items:center; justify-content:center; cursor:pointer;">&times;</button>
                                <img id="rm-image-preview" src="" style="max-height:150px; border-radius:8px; border:1px solid var(--color-border);">
                            </div>
                            
                            <!-- Divider -->
                            <hr style="border:none; border-top:1px solid rgba(255,255,255,0.05); margin:1rem 0;">
                            
                            <!-- Actions & Submit -->
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <div style="display:flex; gap:1rem; color:var(--color-primary); font-size:1.2rem;">
                                    <label style="cursor:pointer;" title="Attach Image">
                                        🖼️
                                        <input type="file" name="image" id="rm-image-input" accept="image/*" style="display:none;" onchange="previewRmImage(this)">
                                    </label>
                                </div>
                                <button type="submit" id="rm-submit-btn" class="btn btn-primary" style="padding:0.5rem 1.5rem; font-weight:bold; border-radius:20px;">Reply</button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>
    
    <script>
    function openReplyModal(btn) {
        // Fetch current user avatar properly from the navbar
        const navUserDiv = document.getElementById('nav-user');
        const myNavImg = document.querySelector('#nav-user img');
        
        if (!navUserDiv && !document.cookie.includes('PHPSESSID')) {
            window.location.href = 'login.php';
            return;
        }
        
        document.getElementById('rm-entity-id').value = btn.getAttribute('data-id');
        document.getElementById('rm-entity-type').value = btn.getAttribute('data-type') || 'community';
        document.getElementById('rm-author-name').innerText = btn.getAttribute('data-author-name');
        document.getElementById('rm-author-handle').innerText = '@' + btn.getAttribute('data-author-handle');
        document.getElementById('rm-time').innerText = btn.getAttribute('data-time');
        document.getElementById('rm-content').innerText = btn.getAttribute('data-content');
        document.getElementById('rm-replying-to').innerText = '@' + btn.getAttribute('data-author-handle');
        
        const avatarUrl = btn.getAttribute('data-author-avatar');
        if (avatarUrl && avatarUrl !== '') {
            document.getElementById('rm-author-avatar').src = 'uploads/' + avatarUrl;
        } else {
            document.getElementById('rm-author-avatar').src = 'assets/images/default-avatar.png'; // fallback
        }

        // Try to fetch my avatar from the navbar
        const myContainer = document.getElementById('rm-my-avatar-container');
        if (myNavImg) {
            myContainer.innerHTML = `<img src="${myNavImg.src}" style="width:100%; height:100%; object-fit:cover;">`;
        } else if (navUserDiv) {
            // Find the div with initials inside navUserDiv
            const initialsDiv = navUserDiv.querySelector('div > div:not([style*="display:none"])');
            const initials = initialsDiv ? initialsDiv.innerText.trim() : '?';
            myContainer.innerHTML = `<div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:white; font-size:1.1rem; font-weight:bold;">${initials}</div>`;
        } else {
             myContainer.innerHTML = `<div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:white; font-size:1.1rem; font-weight:bold;">?</div>`;
        }
        
        document.getElementById('replyModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('rm-textarea').focus(), 100);
    }

    function closeReplyModal() {
        document.getElementById('replyModal').style.display = 'none';
        document.body.style.overflow = '';
        document.getElementById('replyModalForm').reset();
        clearRmImage();
    }
    
    function previewRmImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('rm-image-preview').src = e.target.result;
                document.getElementById('rm-image-preview-container').style.display = 'block';
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
    
    function clearRmImage() {
        document.getElementById('rm-image-input').value = '';
        document.getElementById('rm-image-preview-container').style.display = 'none';
        document.getElementById('rm-image-preview').src = '';
    }

    document.getElementById('replyModalForm')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const submitBtn = document.getElementById('rm-submit-btn');
        const origText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Posting...';
        
        try {
            const formData = new FormData(this);
            const res = await fetch('api/post_comment.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                const entityId = document.getElementById('rm-entity-id').value;
                const countSpan = document.getElementById('comment-count-' + entityId);
                if (countSpan) countSpan.innerText = parseInt(countSpan.innerText) + 1;
                
                // if we are in community_post.php, we might want to inject the comment into the DOM
                const repliesContainer = document.getElementById('comments-list');
                if (repliesContainer && window.location.pathname.includes('community_post.php') && new URLSearchParams(window.location.search).get('id') === entityId) {
                    const emptyMsg = repliesContainer.querySelector('p');
                    if (emptyMsg && emptyMsg.textContent.includes('No comments yet')) emptyMsg.remove();
                    repliesContainer.insertAdjacentHTML('afterbegin', data.html); // Add to top
                }
                
                closeReplyModal();
            } else {
                alert('Error: ' + data.message);
            }
        } catch (err) {
            alert('An error occurred.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = origText;
        }
    });
    </script>
    <!-- Global Compose Modal -->
    <div id="composeModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:9999; align-items:flex-start; justify-content:center; overflow-y:auto; padding-top:4rem; padding-bottom:2rem;">
        <div style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:16px; width:95%; max-width:600px; padding:0; position:relative; display:flex; flex-direction:column; box-shadow:0 10px 30px rgba(0,0,0,0.5);">
            <!-- Modal Header -->
            <div style="display:flex; justify-content:space-between; align-items:center; padding:1rem 1.5rem; border-bottom:1px solid rgba(255,255,255,0.05);">
                <button type="button" onclick="closeComposeModal()" style="background:transparent; border:none; color:var(--color-text); font-size:1.5rem; cursor:pointer; line-height:1;">&times;</button>
                <span style="color:var(--color-primary); font-weight:bold; font-size:1rem;">Create Post</span>
            </div>
            
            <!-- Modal Body -->
            <div style="padding:1.5rem; display:flex;">
                <div style="margin-right:1rem; width:48px; flex-shrink:0;">
                    <div style="width:48px; height:48px; border-radius:50%; background:#444; overflow:hidden;" id="cm-my-avatar-container"></div>
                </div>
                <div style="flex:1; display:flex; flex-direction:column;">
                    <form id="composeModalForm" method="POST" action="community.php" enctype="multipart/form-data">
                        <input type="hidden" name="post_feed" value="1">
                        
                        <textarea id="cm-textarea" name="content" rows="4" placeholder="What's happening in Somnia?" required style="width:100%; background:transparent; border:none; color:var(--color-text); font-size:1.1rem; resize:none; outline:none; font-family:inherit; padding-top:0.5rem;"></textarea>
                        
                        <!-- Image Preview Area -->
                        <div id="cm-image-preview-container" style="display:none; margin-top:1rem; position:relative; width:fit-content;">
                            <button type="button" onclick="clearCmImage()" style="position:absolute; top:4px; right:4px; background:rgba(0,0,0,0.6); color:white; border:none; border-radius:50%; width:24px; height:24px; display:flex; align-items:center; justify-content:center; cursor:pointer;">&times;</button>
                            <img id="cm-image-preview" src="" style="max-height:200px; border-radius:8px; border:1px solid var(--color-border);">
                            <video id="cm-video-preview" src="" style="max-height:200px; border-radius:8px; border:1px solid var(--color-border); display:none;" controls></video>
                        </div>
                        
                        <!-- Divider -->
                        <hr style="border:none; border-top:1px solid rgba(255,255,255,0.05); margin:1rem 0;">
                        
                        <!-- Actions & Submit -->
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <div style="display:flex; gap:1rem; color:var(--color-primary); font-size:1.2rem;">
                                <label style="cursor:pointer;" title="Attach Image or Video">
                                    🖼️
                                    <input type="file" name="media" id="cm-media-input" accept="image/*,video/*" style="display:none;" onchange="previewCmMedia(this)">
                                </label>
                            </div>
                            <button type="submit" id="cm-submit-btn" class="btn btn-primary" style="padding:0.5rem 1.5rem; font-weight:bold; border-radius:20px;" disabled>Post</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    function openComposeModal() {
        const navUserDiv = document.getElementById('nav-user');
        const myNavImg = document.querySelector('#nav-user img');
        
        if (!navUserDiv && !document.cookie.includes('PHPSESSID')) {
            window.location.href = 'login.php';
            return;
        }
        
        const myContainer = document.getElementById('cm-my-avatar-container');
        if (myNavImg) {
            myContainer.innerHTML = `<img src="${myNavImg.src}" style="width:100%; height:100%; object-fit:cover;">`;
        } else if (navUserDiv) {
            const initialsDiv = navUserDiv.querySelector('div > div:not([style*="display:none"])');
            const initials = initialsDiv ? initialsDiv.innerText.trim() : '?';
            myContainer.innerHTML = `<div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:white; font-size:1.1rem; font-weight:bold;">${initials}</div>`;
        } else {
             myContainer.innerHTML = `<div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:white; font-size:1.1rem; font-weight:bold;">?</div>`;
        }
        
        document.getElementById('composeModal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
        setTimeout(() => document.getElementById('cm-textarea').focus(), 100);
    }
    
    function closeComposeModal() {
        document.getElementById('composeModal').style.display = 'none';
        document.body.style.overflow = '';
        document.getElementById('composeModalForm').reset();
        clearCmImage();
        document.getElementById('cm-submit-btn').disabled = true;
    }
    
    function previewCmMedia(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const reader = new FileReader();
            
            document.getElementById('cm-image-preview-container').style.display = 'block';
            
            reader.onload = function(e) {
                if (file.type.startsWith('image/')) {
                    document.getElementById('cm-image-preview').src = e.target.result;
                    document.getElementById('cm-image-preview').style.display = 'block';
                    document.getElementById('cm-video-preview').style.display = 'none';
                } else if (file.type.startsWith('video/')) {
                    document.getElementById('cm-video-preview').src = e.target.result;
                    document.getElementById('cm-video-preview').style.display = 'block';
                    document.getElementById('cm-image-preview').style.display = 'none';
                }
            }
            reader.readAsDataURL(file);
        }
    }
    
    function clearCmImage() {
        document.getElementById('cm-media-input').value = '';
        document.getElementById('cm-image-preview-container').style.display = 'none';
        document.getElementById('cm-image-preview').src = '';
        document.getElementById('cm-video-preview').src = '';
    }
    
    document.getElementById('cm-textarea')?.addEventListener('input', function() {
        document.getElementById('cm-submit-btn').disabled = !this.value.trim();
    });
    
    document.getElementById('composeModalForm')?.addEventListener('submit', function() {
        const submitBtn = document.getElementById('cm-submit-btn');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Posting...';
    });
    </script>
    
    <!-- Global Confirm Modal -->
    <div id="confirmModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:10002; align-items:center; justify-content:center; backdrop-filter:blur(5px);">
        <div style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:16px; width:90%; max-width:400px; padding:2rem; position:relative; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.5);">
            <div style="margin-bottom:1.5rem;">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--color-primary)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </div>
            <h3 id="confirmModalTitle" style="color:var(--color-text); margin-top:0; font-size:1.5rem;">Confirm Action</h3>
            <p id="confirmModalText" style="color:var(--color-text-muted); margin-bottom:2rem; line-height:1.6;"></p>
            <div style="display:flex; gap:1rem; justify-content:center;">
                <button type="button" id="confirmModalCancel" class="btn btn-outline" style="border-color:var(--color-border); color:var(--color-text-muted); flex:1; padding:0.8rem;">Cancel</button>
                <button type="button" id="confirmModalConfirm" class="btn btn-primary" style="flex:1; padding:0.8rem; font-weight:bold;">Proceed</button>
            </div>
        </div>
    </div>

    <script>
    function showConfirmModal(title, text, confirmText = 'Proceed', cancelText = 'Cancel') {
        return new Promise((resolve) => {
            const modal = document.getElementById('confirmModal');
            document.getElementById('confirmModalTitle').innerText = title;
            document.getElementById('confirmModalText').innerText = text;
            
            const btnConfirm = document.getElementById('confirmModalConfirm');
            const btnCancel = document.getElementById('confirmModalCancel');
            
            btnConfirm.innerText = confirmText;
            btnCancel.innerText = cancelText;
            
            modal.style.display = 'flex';
            
            btnConfirm.onclick = () => {
                modal.style.display = 'none';
                resolve(true);
            };
            
            btnCancel.onclick = () => {
                modal.style.display = 'none';
                resolve(false);
            };
        });
    }
    </script>
    
    <!-- Global Wallet Selector Modal -->
    <div id="walletSelectorModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:10001; align-items:center; justify-content:center; backdrop-filter:blur(5px);">
        <div style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:16px; width:90%; max-width:350px; padding:2rem; position:relative; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.5);">
            <button type="button" onclick="closeWalletSelector()" style="position:absolute; top:1rem; right:1.5rem; background:transparent; border:none; color:var(--color-text-muted); font-size:1.5rem; cursor:pointer;">&times;</button>
            <h3 style="margin-top:0; margin-bottom:0.5rem; font-size:1.4rem;">Connect Wallet</h3>
            <p style="color:var(--color-text-muted); margin-bottom:1.5rem; font-size:0.9rem;">Select your preferred Web3 wallet</p>
            
            <div style="display:flex; flex-direction:column; gap:0.8rem;">
                <button type="button" class="btn btn-outline" style="justify-content:center; font-size:1.1rem; padding:1rem; border-color:var(--color-border);" onclick="selectWallet('metamask')">
                    🦊 MetaMask
                </button>
                <button type="button" class="btn btn-outline" style="justify-content:center; font-size:1.1rem; padding:1rem; border-color:var(--color-border);" onclick="selectWallet('okx')">
                    ⬛ OKX Wallet
                </button>
                <button type="button" class="btn btn-outline" style="justify-content:center; font-size:1.1rem; padding:1rem; border-color:var(--color-border);" onclick="selectWallet('trust')">
                    🛡️ Trust Wallet
                </button>
                <button type="button" class="btn btn-outline" style="justify-content:center; font-size:1.1rem; padding:1rem; border-color:var(--color-border);" onclick="selectWallet('other')">
                    🌐 Other EVM Wallet
                </button>
            </div>
        </div>
    </div>

    <script>
    let walletResolveCallback = null;

    async function ensureSomniaNetwork(web3Provider) {
        try {
            const chainId = await web3Provider.request({ method: 'eth_chainId' });
            if (chainId !== '0xc488' && chainId !== '50312') { // 50312 is hex 0xc488 in decimal, some providers return decimal
                await web3Provider.request({
                    method: 'wallet_switchEthereumChain',
                    params: [{ chainId: '0xc488' }],
                });
            }
        } catch (switchError) {
            if (switchError.code === 4902) {
                await web3Provider.request({
                    method: 'wallet_addEthereumChain',
                    params: [{
                        chainId: '0xc488',
                        chainName: 'Somnia Network Testnet',
                        rpcUrls: ['https://dream-rpc.somnia.network/'],
                        nativeCurrency: { name: 'STT', symbol: 'STT', decimals: 18 },
                        blockExplorerUrls: ['https://somnia-testnet.socialscan.io/']
                    }]
                });
            } else {
                throw switchError;
            }
        }
    }

    async function getPreferredProvider() {
        const type = localStorage.getItem('preferredWallet');
        if (!type) return null;
        
        let provider = null;
        if (type === 'metamask') {
            if (typeof window.ethereum !== 'undefined') {
                if (window.ethereum.providers) {
                    provider = window.ethereum.providers.find(p => p.isMetaMask) || window.ethereum;
                } else {
                    provider = window.ethereum;
                }
            }
        } else if (type === 'okx') {
            if (typeof window.okxwallet !== 'undefined') provider = window.okxwallet;
        } else if (type === 'trust') {
            if (typeof window.trustwallet !== 'undefined') {
                provider = window.trustwallet;
            } else if (window.ethereum && window.ethereum.isTrust) {
                provider = window.ethereum;
            }
        } else if (type === 'other') {
            if (typeof window.ethereum !== 'undefined') provider = window.ethereum;
        }
        
        return provider;
    }

    function openWalletSelector() {
        return new Promise((resolve) => {
            walletResolveCallback = resolve;
            document.getElementById('walletSelectorModal').style.display = 'flex';
        });
    }

    function closeWalletSelector() {
        document.getElementById('walletSelectorModal').style.display = 'none';
        if (walletResolveCallback) {
            walletResolveCallback(null);
            walletResolveCallback = null;
        }
    }

    function selectWallet(type) {
        document.getElementById('walletSelectorModal').style.display = 'none';
        let provider = null;
        
        if (type === 'metamask') {
            if (typeof window.ethereum === 'undefined' || (window.ethereum && !window.ethereum.isMetaMask && !window.ethereum.providers)) {
                alert('MetaMask extension not detected!');
                closeWalletSelector();
                return;
            }
            if (window.ethereum.providers) {
                provider = window.ethereum.providers.find(p => p.isMetaMask) || window.ethereum;
            } else {
                provider = window.ethereum;
            }
            localStorage.setItem('preferredWallet', 'metamask');
        } else if (type === 'okx') {
            if (typeof window.okxwallet === 'undefined') {
                alert('OKX Wallet extension not detected!');
                closeWalletSelector();
                return;
            }
            provider = window.okxwallet;
            localStorage.setItem('preferredWallet', 'okx');
        } else if (type === 'trust') {
            if (typeof window.trustwallet === 'undefined' && !(window.ethereum && window.ethereum.isTrust)) {
                alert('Trust Wallet extension not detected!');
                closeWalletSelector();
                return;
            }
            provider = window.trustwallet || window.ethereum;
            localStorage.setItem('preferredWallet', 'trust');
        } else if (type === 'other') {
            if (typeof window.ethereum === 'undefined') {
                alert('No EVM wallet detected!');
                closeWalletSelector();
                return;
            }
            provider = window.ethereum;
            localStorage.setItem('preferredWallet', 'other');
        }
        
        if (walletResolveCallback) {
            walletResolveCallback(provider);
            walletResolveCallback = null;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const liveSearchInputs = document.querySelectorAll('.live-search-input');
        if (liveSearchInputs.length > 0) {
            let timeout = null;
            liveSearchInputs.forEach(input => {
                input.addEventListener('input', (e) => {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => {
                        const val = e.target.value;
                        const paramName = e.target.name || 'q';
                        const url = new URL(window.location.href);
                        
                        if (val.trim() === '') {
                            url.searchParams.delete(paramName);
                        } else {
                            url.searchParams.set(paramName, val);
                        }
                        url.searchParams.delete('page');
                        
                        window.location.href = url.toString();
                    }, 300);
                });
    <script>
    function showConfirmModal(title, text, confirmText = 'Proceed', cancelText = 'Cancel') {
        return new Promise((resolve) => {
            const modal = document.getElementById('confirmModal');
            document.getElementById('confirmModalTitle').innerText = title;
            document.getElementById('confirmModalText').innerText = text;
            
            const btnConfirm = document.getElementById('confirmModalConfirm');
            const btnCancel = document.getElementById('confirmModalCancel');
            
            btnConfirm.innerText = confirmText;
            btnCancel.innerText = cancelText;
            
            modal.style.display = 'flex';
            
            btnConfirm.onclick = () => {
                modal.style.display = 'none';
                resolve(true);
            };
            
            btnCancel.onclick = () => {
                modal.style.display = 'none';
                resolve(false);
            };
        });
    }
    </script>
    
    <!-- Global Wallet Selector Modal -->
    <div id="walletSelectorModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:10001; align-items:center; justify-content:center; backdrop-filter:blur(5px);">
        <div style="background:var(--color-surface); border:1px solid var(--color-border); border-radius:16px; width:90%; max-width:350px; padding:2rem; position:relative; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,0.5);">
            <button type="button" onclick="closeWalletSelector()" style="position:absolute; top:1rem; right:1.5rem; background:transparent; border:none; color:var(--color-text-muted); font-size:1.5rem; cursor:pointer;">&times;</button>
            <h3 style="margin-top:0; margin-bottom:0.5rem; font-size:1.4rem;">Connect Wallet</h3>
            <p style="color:var(--color-text-muted); margin-bottom:1.5rem; font-size:0.9rem;">Select your preferred Web3 wallet</p>
            
            <div style="display:flex; flex-direction:column; gap:0.8rem;">
                <button type="button" class="btn btn-outline" style="justify-content:center; font-size:1.1rem; padding:1rem; border-color:var(--color-border);" onclick="selectWallet('metamask')">
                    🦊 MetaMask
                </button>
                <button type="button" class="btn btn-outline" style="justify-content:center; font-size:1.1rem; padding:1rem; border-color:var(--color-border);" onclick="selectWallet('okx')">
                    ⬛ OKX Wallet
                </button>
                <button type="button" class="btn btn-outline" style="justify-content:center; font-size:1.1rem; padding:1rem; border-color:var(--color-border);" onclick="selectWallet('trust')">
                    🛡️ Trust Wallet
                </button>
                <button type="button" class="btn btn-outline" style="justify-content:center; font-size:1.1rem; padding:1rem; border-color:var(--color-border);" onclick="selectWallet('other')">
                    🌐 Other EVM Wallet
                </button>
            </div>
        </div>
    </div>

    <script>
    let walletResolveCallback = null;

    async function ensureSomniaNetwork(web3Provider) {
        try {
            const chainId = await web3Provider.request({ method: 'eth_chainId' });
            if (chainId !== '0xc488' && chainId !== '50312') { // 50312 is hex 0xc488 in decimal, some providers return decimal
                await web3Provider.request({
                    method: 'wallet_switchEthereumChain',
                    params: [{ chainId: '0xc488' }],
                });
            }
        } catch (switchError) {
            if (switchError.code === 4902) {
                await web3Provider.request({
                    method: 'wallet_addEthereumChain',
                    params: [{
                        chainId: '0xc488',
                        chainName: 'Somnia Network Testnet',
                        rpcUrls: ['https://dream-rpc.somnia.network/'],
                        nativeCurrency: { name: 'STT', symbol: 'STT', decimals: 18 },
                        blockExplorerUrls: ['https://somnia-testnet.socialscan.io/']
                    }]
                });
            } else {
                throw switchError;
            }
        }
    }

    async function getPreferredProvider() {
        const type = localStorage.getItem('preferredWallet');
        if (!type) return null;
        
        let provider = null;
        if (type === 'metamask') {
            if (typeof window.ethereum !== 'undefined') {
                if (window.ethereum.providers) {
                    provider = window.ethereum.providers.find(p => p.isMetaMask) || window.ethereum;
                } else {
                    provider = window.ethereum;
                }
            }
        } else if (type === 'okx') {
            if (typeof window.okxwallet !== 'undefined') provider = window.okxwallet;
        } else if (type === 'trust') {
            if (typeof window.trustwallet !== 'undefined') {
                provider = window.trustwallet;
            } else if (window.ethereum && window.ethereum.isTrust) {
                provider = window.ethereum;
            }
        } else if (type === 'other') {
            if (typeof window.ethereum !== 'undefined') provider = window.ethereum;
        }
        
        return provider;
    }

    function openWalletSelector() {
        return new Promise((resolve) => {
            walletResolveCallback = resolve;
            document.getElementById('walletSelectorModal').style.display = 'flex';
        });
    }

    function closeWalletSelector() {
        document.getElementById('walletSelectorModal').style.display = 'none';
        if (walletResolveCallback) {
            walletResolveCallback(null);
            walletResolveCallback = null;
        }
    }

    function selectWallet(type) {
        document.getElementById('walletSelectorModal').style.display = 'none';
        let provider = null;
        
        if (type === 'metamask') {
            if (typeof window.ethereum === 'undefined' || (window.ethereum && !window.ethereum.isMetaMask && !window.ethereum.providers)) {
                alert('MetaMask extension not detected!');
                closeWalletSelector();
                return;
            }
            if (window.ethereum.providers) {
                provider = window.ethereum.providers.find(p => p.isMetaMask) || window.ethereum;
            } else {
                provider = window.ethereum;
            }
            localStorage.setItem('preferredWallet', 'metamask');
        } else if (type === 'okx') {
            if (typeof window.okxwallet === 'undefined') {
                alert('OKX Wallet extension not detected!');
                closeWalletSelector();
                return;
            }
            provider = window.okxwallet;
            localStorage.setItem('preferredWallet', 'okx');
        } else if (type === 'trust') {
            if (typeof window.trustwallet === 'undefined' && !(window.ethereum && window.ethereum.isTrust)) {
                alert('Trust Wallet extension not detected!');
                closeWalletSelector();
                return;
            }
            provider = window.trustwallet || window.ethereum;
            localStorage.setItem('preferredWallet', 'trust');
        } else if (type === 'other') {
            if (typeof window.ethereum === 'undefined') {
                alert('No EVM wallet detected!');
                closeWalletSelector();
                return;
            }
            provider = window.ethereum;
            localStorage.setItem('preferredWallet', 'other');
        }
        
        if (walletResolveCallback) {
            walletResolveCallback(provider);
            walletResolveCallback = null;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const liveSearchInputs = document.querySelectorAll('.live-search-input');
        if (liveSearchInputs.length > 0) {
            let timeout = null;
            liveSearchInputs.forEach(input => {
                input.addEventListener('input', (e) => {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => {
                        const val = e.target.value;
                        const paramName = e.target.name || 'q';
                        const url = new URL(window.location.href);
                        
                        if (val.trim() === '') {
                            url.searchParams.delete(paramName);
                        } else {
                            url.searchParams.set(paramName, val);
                        }
                        url.searchParams.delete('page');
                        
                        window.location.href = url.toString();
                    }, 300);
                });
            });
        }
    });
    </script>
    <script src="assets/js/main.js?v=<?= time() ?>"></script>
    <!-- Background Agent Task Trigger -->
    <script>
        // Silently trigger Agent Somnia cron task every 10 seconds
        setInterval(() => {
            fetch('api/agent_cron.php').catch(() => {});
        }, 10000);
    </script>
</body>
</html>
