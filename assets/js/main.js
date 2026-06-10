document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Navbar Toggle
    const toggleBtn = document.querySelector('.mobile-toggle');
    const navLinks = document.querySelector('.nav-links');

    if (toggleBtn && navLinks) {
        toggleBtn.addEventListener('click', () => {
            navLinks.classList.toggle('active');
            toggleBtn.classList.toggle('active');
        });
    }

    // 2. Custom SPA Routing (Smooth Transitions)
    document.addEventListener('click', e => {
        const link = e.target.closest('a');
        // Only intercept internal links, ignore target="_blank" or hash links
        if (link && 
            link.href.startsWith(window.location.origin) && 
            !link.hasAttribute('target') &&
            !link.href.includes('#') &&
            !link.href.includes('admin') // don't SPA the admin panel
        ) {
            e.preventDefault();
            
            // If it's the exact same page, do nothing (or close mobile menu)
            if (link.href === window.location.href) {
                if (navLinks.classList.contains('active')) {
                    navLinks.classList.remove('active');
                    toggleBtn.classList.remove('active');
                }
                return;
            }
            
            // Start transition out
            document.body.classList.add('is-animating');
            
            // Close mobile menu if open
            if (navLinks && navLinks.classList.contains('active')) {
                navLinks.classList.remove('active');
                if (toggleBtn) toggleBtn.classList.remove('active');
            }

            // Fetch new page
            fetch(link.href)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    
                    const newMain = doc.querySelector('main.content-wrapper');
                    
                    if (newMain) {
                        // Wait for CSS transition out (300ms)
                        setTimeout(() => {
                            // 1. Swap main content only (Navbar stays untouched)
                            document.querySelector('main.content-wrapper').innerHTML = newMain.innerHTML;
                            document.title = doc.title;
                            
                            // 2. Safely update active state on navbar links
                            const currentLinks = document.querySelectorAll('.nav-links a');
                            const newActiveLink = doc.querySelector('.nav-links a.active');
                            const activeHref = newActiveLink ? newActiveLink.getAttribute('href') : null;
                            
                            currentLinks.forEach(a => {
                                if (a.getAttribute('href') === activeHref) {
                                    a.classList.add('active');
                                } else {
                                    a.classList.remove('active');
                                }
                            });
                            
                            // 2.5 Update Navbar badges
                            const idsToUpdate = ['nav-notif', 'nav-msgs', 'nav-user'];
                            idsToUpdate.forEach(id => {
                                const oldEl = document.getElementById(id);
                                const newEl = doc.getElementById(id);
                                if (oldEl && newEl) {
                                    oldEl.innerHTML = newEl.innerHTML;
                                }
                            });
                            
                            // 3. Update URL
                            window.history.pushState({}, '', link.href);
                            
                            // 4. Re-execute any scripts in the new main content (like countdowns)
                            const scripts = document.querySelector('main.content-wrapper').querySelectorAll('script');
                            scripts.forEach(oldScript => {
                                const newScript = document.createElement('script');
                                Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                                newScript.appendChild(document.createTextNode(oldScript.innerHTML));
                                oldScript.parentNode.replaceChild(newScript, oldScript);
                            });

                            // 5. Scroll to top and transition in
                            window.scrollTo(0, 0);
                            document.body.classList.remove('is-animating');
                        }, 300);
                    } else {
                        // Fallback if parsing fails
                        window.location.href = link.href;
                    }
                })
                .catch(err => {
                    // Fallback on error
                    window.location.href = link.href;
                });
        }
    });

    // Handle back button
    window.addEventListener('popstate', () => {
        window.location.reload();
    });
});

// Poll for global notifications every 10 seconds
setInterval(async () => {
    try {
        const res = await fetch('api/check_notifications.php');
        const data = await res.json();
        if (data.success) {
            // Update messages badge
            const navMsg = document.getElementById('nav-msgs');
            if (navMsg) {
                let badge = navMsg.querySelector('span');
                if (data.unread_msgs > 0) {
                    if (!badge) {
                        badge = document.createElement('span');
                        badge.style.cssText = 'background:#ef4444; color:white; font-size:0.7rem; padding:2px 6px; border-radius:10px; font-weight:bold; margin-left:0.5rem;';
                        navMsg.appendChild(badge);
                    }
                    badge.innerText = data.unread_msgs;
                } else if (badge) {
                    badge.remove();
                }
            }
            
            // Update notif badge
            const navNotif = document.getElementById('nav-notif');
            if (navNotif) {
                let badge = navNotif.querySelector('span');
                if (data.unread > 0) {
                    if (!badge) {
                        badge = document.createElement('span');
                        badge.id = 'notif-badge';
                        badge.style.cssText = 'background:#ef4444; color:white; font-size:0.7rem; padding:2px 6px; border-radius:10px; font-weight:bold; margin-left:0.5rem;';
                        navNotif.appendChild(badge);
                    }
                    badge.innerText = data.unread;
                } else if (badge) {
                    badge.remove();
                }
            }
            
            // Update total badge on user avatar
            const navUser = document.getElementById('nav-user');
            if (navUser) {
                let totalBadge = document.getElementById('total-notif-badge');
                if (data.unread + data.unread_msgs > 0) {
                    if (!totalBadge) {
                        totalBadge = document.createElement('div');
                        totalBadge.id = 'total-notif-badge';
                        totalBadge.style.cssText = 'position:absolute; top:-2px; right:-2px; background:#ef4444; width:12px; height:12px; border-radius:50%; border:2px solid var(--color-surface);';
                        navUser.querySelector('div[style*="position:relative"]').appendChild(totalBadge);
                    }
                } else if (totalBadge) {
                    totalBadge.remove();
                }
            }
        }
    } catch(err) {}
}, 10000);
