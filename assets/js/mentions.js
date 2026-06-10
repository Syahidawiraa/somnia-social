document.addEventListener('DOMContentLoaded', () => {
    // Inject the mentions popup container to body
    const popup = document.createElement('div');
    popup.id = 'mentions-popup';
    popup.style.position = 'absolute';
    popup.style.display = 'none';
    popup.style.background = 'var(--color-surface)';
    popup.style.border = '1px solid var(--color-border)';
    popup.style.borderRadius = '8px';
    popup.style.boxShadow = '0 5px 15px rgba(0,0,0,0.5)';
    popup.style.zIndex = '9999';
    popup.style.minWidth = '200px';
    popup.style.maxHeight = '250px';
    popup.style.overflowY = 'auto';
    document.body.appendChild(popup);

    let currentTextarea = null;
    let mentionStartIndex = -1;
    let selectedIndex = -1;
    let mentionResults = [];

    // Listen to input on all textareas and text inputs
    document.addEventListener('input', (e) => {
        const tag = e.target.tagName.toLowerCase();
        if (tag === 'textarea' || (tag === 'input' && e.target.type === 'text')) {
            handleInput(e.target);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (popup.style.display === 'block' && e.target === currentTextarea) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                selectedIndex = (selectedIndex + 1) % mentionResults.length;
                renderPopup();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                selectedIndex = (selectedIndex - 1 + mentionResults.length) % mentionResults.length;
                renderPopup();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (selectedIndex >= 0 && selectedIndex < mentionResults.length) {
                    insertMention(mentionResults[selectedIndex].username);
                }
            } else if (e.key === 'Escape') {
                closePopup();
            }
        }
    });

    document.addEventListener('click', (e) => {
        if (popup.style.display === 'block' && e.target !== currentTextarea && !popup.contains(e.target)) {
            closePopup();
        }
    });

    async function handleInput(textarea) {
        currentTextarea = textarea;
        const val = textarea.value;
        const cursorPosition = textarea.selectionStart;

        // Find the start of the current word
        let wordStart = cursorPosition;
        while (wordStart > 0 && !/\s/.test(val[wordStart - 1])) {
            wordStart--;
        }

        // Check if the current word starts with @
        if (val[wordStart] === '@') {
            mentionStartIndex = wordStart;
            const query = val.slice(wordStart + 1, cursorPosition);
            
            if (query.length >= 0) {
                await fetchMentions(query);
            } else {
                closePopup();
            }
        } else {
            closePopup();
        }
    }

    async function fetchMentions(query) {
        try {
            const res = await fetch(`api/search_users.php?q=${encodeURIComponent(query)}`);
            const data = await res.json();
            
            if (data.success && data.results.length > 0) {
                mentionResults = data.results;
                selectedIndex = 0;
                
                // Position popup
                const rect = currentTextarea.getBoundingClientRect();
                
                // A very basic positioning (under textarea)
                // For a more advanced one, we'd calculate exact text cursor coordinates
                popup.style.top = (rect.bottom + window.scrollY + 5) + 'px';
                popup.style.left = (rect.left + window.scrollX) + 'px';
                popup.style.display = 'block';
                
                renderPopup();
            } else {
                closePopup();
            }
        } catch (e) {
            console.error(e);
            closePopup();
        }
    }

    function renderPopup() {
        popup.innerHTML = '';
        mentionResults.forEach((u, idx) => {
            const div = document.createElement('div');
            div.style.padding = '10px';
            div.style.display = 'flex';
            div.style.alignItems = 'center';
            div.style.gap = '10px';
            div.style.cursor = 'pointer';
            div.style.background = idx === selectedIndex ? 'rgba(0, 255, 204, 0.1)' : 'transparent';
            div.style.transition = 'background 0.2s';
            
            div.onmouseover = () => {
                selectedIndex = idx;
                renderPopup();
            };
            
            div.onclick = () => {
                insertMention(u.username);
            };

            let avatarHtml = '';
            if (u.avatar) {
                const avatarUrl = u.avatar.startsWith('http') ? u.avatar : 'uploads/' + u.avatar;
                avatarHtml = `<img src="${avatarUrl}" style="width:100%; height:100%; border-radius:50%; object-fit:cover;">`;
            } else {
                avatarHtml = `<div class="feed-avatar-inner" style="width:100%; height:100%; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#fff;">${u.username.charAt(0).toUpperCase()}</div>`;
            }
            
            let avatarClass = 'role-avatar';
            let badgeHtml = '';
            if (u.roles) {
                if (u.roles.includes('Somnia Team')) { avatarClass += ' role-border-team'; badgeHtml = '<span style="color:#ffb703; font-size:12px; margin-left:5px;">👑 Team</span>'; }
                else if (u.roles.includes('Somnia Guardian')) { avatarClass += ' role-border-guardian'; badgeHtml = '<span style="color:#00f5ff; font-size:12px; margin-left:5px;">🛡️ Guardian</span>'; }
                else if (u.roles.includes('Builder')) { avatarClass += ' role-border-builder'; badgeHtml = '<span style="color:#00ffcc; font-size:12px; margin-left:5px;">🛠️ Builder</span>'; }
                else if (u.roles.includes('Art Core')) { avatarClass += ' role-border-artcore'; badgeHtml = '<span style="color:#ff00ff; font-size:12px; margin-left:5px;">🎨 Art Core</span>'; }
                else if (u.roles.includes('OG Somniac')) { avatarClass += ' role-border-og'; badgeHtml = '<span style="color:#b026ff; font-size:12px; margin-left:5px;">🌟 OG</span>'; }
            }

            div.innerHTML = `
                <div class="${avatarClass}" style="width:30px; height:30px; border-radius:50%; background:#333; display:flex; align-items:center; justify-content:center; font-weight:bold; color:#fff; flex-shrink:0; font-size:14px;">
                    ${avatarHtml}
                </div>
                <div style="font-weight:bold; color:#fff; display:flex; align-items:center;">
                    @${u.username} ${badgeHtml}
                </div>
            `;
            popup.appendChild(div);
        });
    }

    function insertMention(username) {
        if (!currentTextarea || mentionStartIndex === -1) return;
        
        const val = currentTextarea.value;
        const cursorPosition = currentTextarea.selectionStart;
        
        const before = val.substring(0, mentionStartIndex);
        const after = val.substring(cursorPosition);
        
        currentTextarea.value = before + '@' + username + ' ' + after;
        
        // Restore focus and cursor
        currentTextarea.focus();
        currentTextarea.selectionStart = currentTextarea.selectionEnd = mentionStartIndex + username.length + 2;
        
        closePopup();
    }

    function closePopup() {
        popup.style.display = 'none';
        mentionStartIndex = -1;
        mentionResults = [];
    }
});
