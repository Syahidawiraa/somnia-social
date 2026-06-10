        </main>
    </div>
    </div> <!-- Close #swup -->
    
    <!-- SweetAlert2 for beautiful custom modals -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Initialize Lucide icons
        if (typeof lucide !== 'undefined') lucide.createIcons();

        // Initialize Swup for SPA-like smooth transitions
        const swup = new Swup({
            plugins: [new SwupScriptsPlugin({
                head: true,
                body: true
            })]
        });

        // Update active sidebar links on page transitions
        swup.hooks.on('page:view', () => {
            const currentPath = window.location.pathname.split('/').pop() || 'index.php';
            
            document.querySelectorAll('.sidebar-nav a[data-pages]').forEach(a => {
                const pages = a.getAttribute('data-pages').split(',');
                if (pages.includes(currentPath)) {
                    a.classList.add('active');
                    const details = a.closest('details');
                    if (details) details.setAttribute('open', '');
                } else {
                    a.classList.remove('active');
                }
            });
            
            // Re-initialize Lucide icons for any new content
            if (typeof lucide !== 'undefined') lucide.createIcons();
        });

        // Maintain scroll position after actions (reloads on same page)
        document.addEventListener("DOMContentLoaded", function() { 
            var path = window.location.pathname;
            var scrollpos = sessionStorage.getItem('scrollpos_' + path);
            if (scrollpos) {
                window.scrollTo(0, scrollpos);
                sessionStorage.removeItem('scrollpos_' + path);
            }
        });

        window.addEventListener("beforeunload", function() {
            sessionStorage.setItem('scrollpos_' + window.location.pathname, window.scrollY);
        });

        function initSweetAlert() {
            document.querySelectorAll('a[onclick*="confirm"]').forEach(link => {
                const match = link.getAttribute('onclick').match(/confirm\(['"](.+?)['"]\)/);
                if (match) {
                    const message = match[1];
                    link.removeAttribute('onclick');
                    link.setAttribute('data-no-swup', 'true'); // Cegah swup langsung eksekusi link ini
                    
                    link.addEventListener('click', function(e) {
                        e.preventDefault();
                        Swal.fire({
                            title: 'Confirmation Required',
                            text: message,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: 'var(--color-primary, #00ffcc)',
                            cancelButtonColor: 'rgba(255,255,255,0.1)',
                            background: '#111118',
                            color: '#ffffff',
                            confirmButtonText: 'Yes, proceed',
                            cancelButtonText: 'Cancel',
                            customClass: {
                                popup: 'swal-dark-popup',
                                confirmButton: 'swal-dark-confirm',
                                cancelButton: 'swal-dark-cancel'
                            }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                window.location.href = link.href;
                            }
                        });
                    });
                }
            });
        }
        
        function initLiveSearch() {
            document.querySelectorAll('.live-search-input').forEach(input => {
                // Prevent duplicate listeners
                if (input.dataset.liveSearchInit) return;
                input.dataset.liveSearchInit = 'true';
                
                let timeout = null;
                input.addEventListener('input', (e) => {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => {
                        const val = e.target.value;
                        const paramName = e.target.name || 'search';
                        const url = new URL(window.location.href);
                        
                        if (val.trim() === '') {
                            url.searchParams.delete(paramName);
                        } else {
                            url.searchParams.set(paramName, val);
                        }
                        url.searchParams.set('page', 1);
                        
                        fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                            .then(res => res.text())
                            .then(html => {
                                const parser = new DOMParser();
                                const doc = parser.parseFromString(html, 'text/html');
                                
                                const newTable = doc.querySelector('.data-table, .admin-table');
                                const currentTable = document.querySelector('.data-table, .admin-table');
                                if (newTable && currentTable) currentTable.innerHTML = newTable.innerHTML;
                                
                                const newPagination = doc.querySelector('.pagination');
                                const currentPagination = document.querySelector('.pagination');
                                if (newPagination && currentPagination) {
                                    currentPagination.innerHTML = newPagination.innerHTML;
                                } else if (newPagination && !currentPagination) {
                                    document.querySelector('.table-responsive').insertAdjacentHTML('afterend', newPagination.outerHTML);
                                } else if (!newPagination && currentPagination) {
                                    currentPagination.remove();
                                }
                                
                                window.history.replaceState({}, '', url);
                                initSweetAlert();
                            })
                            .catch(err => console.error('Search failed', err));
                    }, 300);
                });
            });
        }
        
        document.addEventListener('DOMContentLoaded', () => {
            initSweetAlert();
            initLiveSearch();
        });

        // Re-initialize scripts after Swup page transition
        swup.hooks.on('page:view', () => {
            if (typeof lucide !== 'undefined') lucide.createIcons();
            initSweetAlert();
            initLiveSearch();
        });
    </script>

    <style>
        /* SweetAlert2 Dark Tweaks */
        div:where(.swal2-container) div:where(.swal2-popup).swal-dark-popup {
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 12px;
        }
        div:where(.swal2-container) button:where(.swal2-styled).swal-dark-confirm {
            color: #000 !important;
            font-weight: 600;
        }
        div:where(.swal2-container) button:where(.swal2-styled).swal-dark-cancel {
            color: #fff !important;
        }
        div:where(.swal2-container) button:where(.swal2-styled).swal-dark-cancel:hover {
            background: rgba(255,255,255,0.2) !important;
        }
    </style>
</body>
</html>
