document.addEventListener('DOMContentLoaded', () => {
    // 1. Ecosystem / Page Live Search
    const searchForms = document.querySelectorAll('form.eco-search');
    searchForms.forEach(form => {
        const input = form.querySelector('input[type="text"], input[name="q"]');
        if (!input) return;

        let debounceTimer;
        input.addEventListener('input', function(e) {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                const formData = new FormData(form);
                const searchParams = new URLSearchParams(formData);
                const actionUrl = form.getAttribute('action') || window.location.pathname;
                const targetUrl = actionUrl + '?' + searchParams.toString();
                
                fetch(targetUrl)
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        
                        const currentGrids = document.querySelectorAll('.eco-grid');
                        const newGrids = doc.querySelectorAll('.eco-grid');
                        const currentFilters = document.querySelector('.eco-filters');
                        const newFilters = doc.querySelector('.eco-filters');
                        
                        if (currentGrids.length > 0 && currentGrids.length === newGrids.length) {
                            const updateDOM = () => {
                                for(let i=0; i<currentGrids.length; i++) {
                                    currentGrids[i].innerHTML = newGrids[i].innerHTML;
                                }
                                if (currentFilters && newFilters) {
                                    currentFilters.innerHTML = newFilters.innerHTML;
                                }
                            };
                            if (document.startViewTransition) document.startViewTransition(updateDOM);
                            else updateDOM();
                            window.history.replaceState({}, '', targetUrl);
                            return;
                        }
                    })
                    .catch(err => console.error('Live search error:', err));
            }, 300);
        });
        
        form.addEventListener('submit', (e) => {
            e.preventDefault();
        });
    });

    // 2. Global Navbar Search Dropdown
    const navbarSearchInput = document.getElementById('navbarSearchInput');
    const navbarSearchResults = document.getElementById('navbarSearchResults');
    if (navbarSearchInput && navbarSearchResults) {
        let navDebounce;
        
        // Hide dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!navbarSearchInput.contains(e.target) && !navbarSearchResults.contains(e.target)) {
                navbarSearchResults.style.display = 'none';
            }
        });

        // Show on focus if there's value
        navbarSearchInput.addEventListener('focus', () => {
            if (navbarSearchInput.value.trim() !== '' && navbarSearchResults.innerHTML.trim() !== '') {
                navbarSearchResults.style.display = 'block';
            }
        });

        navbarSearchInput.addEventListener('input', function() {
            clearTimeout(navDebounce);
            const q = this.value.trim();
            
            if (q === '') {
                navbarSearchResults.style.display = 'none';
                return;
            }
            
            navDebounce = setTimeout(() => {
                // Get base URL dynamically just in case
                const baseUrl = window.location.pathname.includes('/admin/') ? '../' : '';
                fetch(baseUrl + 'api/global_search.php?q=' + encodeURIComponent(q))
                    .then(res => res.json())
                    .then(data => {
                        let html = '';
                        
                        if (data.users.length > 0) {
                            html += '<div style="padding: 0.5rem 1rem; font-size: 0.8rem; font-weight: bold; color: #888; background: #1a1a1a;">Users</div>';
                            data.users.forEach(u => {
                                const avatarHtml = u.avatar ? `<img src="uploads/${u.avatar}" style="width:24px; height:24px; border-radius:50%; object-fit:cover;">` : `<div style="width:24px; height:24px; border-radius:50%; background:#333; display:flex; align-items:center; justify-content:center; font-size:0.8rem;">${u.username.charAt(0).toUpperCase()}</div>`;
                                html += `
                                    <a href="user.php?username=${encodeURIComponent(u.username)}" style="display:flex; align-items:center; gap:0.75rem; padding:0.75rem 1rem; text-decoration:none; color:#fff; border-bottom:1px solid #222; transition:background 0.2s;" onmouseover="this.style.background='#222'" onmouseout="this.style.background='transparent'">
                                        ${avatarHtml}
                                        <span>@${u.username}</span>
                                    </a>
                                `;
                            });
                        }
                        
                        if (data.posts && data.posts.length > 0) {
                            html += '<div style="padding: 0.5rem 1rem; font-size: 0.8rem; font-weight: bold; color: #888; background: #1a1a1a;">Posts</div>';
                            data.posts.forEach(p => {
                                html += `
                                    <a href="community_post.php?id=${p.id}" style="display:block; padding:0.75rem 1rem; text-decoration:none; color:#fff; border-bottom:1px solid #222; transition:background 0.2s;" onmouseover="this.style.background='#222'" onmouseout="this.style.background='transparent'">
                                        <div style="font-size:0.85rem; color:var(--color-primary); margin-bottom:0.25rem;">@${p.author_handle}</div>
                                        <div style="font-size:0.9rem; color:#ccc;">${p.content_snippet}</div>
                                    </a>
                                `;
                            });
                        }

                        if (data.replies && data.replies.length > 0) {
                            html += '<div style="padding: 0.5rem 1rem; font-size: 0.8rem; font-weight: bold; color: #888; background: #1a1a1a;">Replies</div>';
                            data.replies.forEach(r => {
                                html += `
                                    <a href="community_post.php?id=${r.entity_id}" style="display:block; padding:0.75rem 1rem; text-decoration:none; color:#fff; border-bottom:1px solid #222; transition:background 0.2s;" onmouseover="this.style.background='#222'" onmouseout="this.style.background='transparent'">
                                        <div style="font-size:0.85rem; color:var(--color-primary); margin-bottom:0.25rem;">Reply by @${r.author_handle}</div>
                                        <div style="font-size:0.9rem; color:#ccc;">${r.content_snippet}</div>
                                    </a>
                                `;
                            });
                        }

                        if (data.news && data.news.length > 0) {
                            html += '<div style="padding: 0.5rem 1rem; font-size: 0.8rem; font-weight: bold; color: #888; background: #1a1a1a;">News</div>';
                            data.news.forEach(n => {
                                html += `
                                    <a href="article.php?slug=${n.slug}" style="display:block; padding:0.75rem 1rem; text-decoration:none; color:#fff; border-bottom:1px solid #222; transition:background 0.2s;" onmouseover="this.style.background='#222'" onmouseout="this.style.background='transparent'">
                                        <div style="font-size:0.9rem; color:#ccc;">${n.title}</div>
                                    </a>
                                `;
                            });
                        }

                        if (data.ecosystem && data.ecosystem.length > 0) {
                            html += '<div style="padding: 0.5rem 1rem; font-size: 0.8rem; font-weight: bold; color: #888; background: #1a1a1a;">Ecosystem</div>';
                            data.ecosystem.forEach(e => {
                                html += `
                                    <a href="ecosystem.php?q=${encodeURIComponent(e.title)}" style="display:block; padding:0.75rem 1rem; text-decoration:none; color:#fff; border-bottom:1px solid #222; transition:background 0.2s;" onmouseover="this.style.background='#222'" onmouseout="this.style.background='transparent'">
                                        <div style="font-size:0.85rem; color:var(--color-primary); margin-bottom:0.25rem;">${e.category}</div>
                                        <div style="font-size:0.9rem; color:#ccc;">${e.title}</div>
                                    </a>
                                `;
                            });
                        }

                        if (data.events && data.events.length > 0) {
                            html += '<div style="padding: 0.5rem 1rem; font-size: 0.8rem; font-weight: bold; color: #888; background: #1a1a1a;">Events</div>';
                            data.events.forEach(ev => {
                                html += `
                                    <a href="event_detail.php?id=${ev.id}" style="display:block; padding:0.75rem 1rem; text-decoration:none; color:#fff; border-bottom:1px solid #222; transition:background 0.2s;" onmouseover="this.style.background='#222'" onmouseout="this.style.background='transparent'">
                                        <div style="font-size:0.85rem; color:var(--color-primary); margin-bottom:0.25rem;">${ev.type}</div>
                                        <div style="font-size:0.9rem; color:#ccc;">${ev.title}</div>
                                    </a>
                                `;
                            });
                        }
                        
                        if (html === '') {
                            html = '<div style="padding: 1rem; text-align: center; color: #888; font-size: 0.9rem;">No results found for "'+q+'"</div>';
                        }
                        
                        navbarSearchResults.innerHTML = html;
                        navbarSearchResults.style.display = 'block';
                    })
                    .catch(err => console.error(err));
            }, 250);
        });
    }
});
