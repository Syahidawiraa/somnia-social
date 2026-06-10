let syncLastCheck = Math.floor(Date.now() / 1000) - 5;

function pollSync() {
    fetch(window.location.origin + '/somnia-news/api/sync.php?last_check=' + syncLastCheck)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                syncLastCheck = data.timestamp;

                // Update unread notifications badge
                const notifBadge = document.querySelector('.nav-icon[href="notifications.php"] .nav-badge');
                if (notifBadge && data.unread_notifications > 0) {
                    notifBadge.textContent = data.unread_notifications;
                    notifBadge.style.display = 'flex';
                } else if (notifBadge && data.unread_notifications === 0) {
                    notifBadge.style.display = 'none';
                }

                // Update unread messages badge
                const msgBadge = document.querySelector('.nav-icon[href="messages.php"] .nav-badge');
                if (msgBadge && data.unread_messages > 0) {
                    msgBadge.textContent = data.unread_messages;
                    msgBadge.style.display = 'flex';
                } else if (msgBadge && data.unread_messages === 0) {
                    msgBadge.style.display = 'none';
                }

                // Update admin reports badge
                const reportBadge = document.querySelector('.sidebar a[href="reports.php"] .sidebar-badge');
                if (reportBadge) {
                    if (data.unread_reports > 0) {
                        reportBadge.textContent = data.unread_reports;
                        reportBadge.style.display = 'flex';
                    } else {
                        reportBadge.style.display = 'none';
                    }
                }

                // Handle deleted posts
                if (data.deleted_posts && data.deleted_posts.length > 0) {
                    data.deleted_posts.forEach(id => {
                        const postEl = document.getElementById('post-' + id);
                        if (postEl) {
                            postEl.style.transition = 'opacity 0.5s ease, transform 0.5s ease, margin 0.5s ease, height 0.5s ease';
                            postEl.style.opacity = '0';
                            postEl.style.transform = 'scale(0.95)';
                            postEl.style.height = '0px';
                            postEl.style.margin = '0px';
                            postEl.style.overflow = 'hidden';
                            setTimeout(() => postEl.remove(), 500);
                        }
                    });
                }

                // Handle deleted comments
                if (data.deleted_comments && data.deleted_comments.length > 0) {
                    data.deleted_comments.forEach(id => {
                        const commentEl = document.getElementById('comment-' + id);
                        if (commentEl) {
                            commentEl.style.transition = 'opacity 0.5s ease';
                            commentEl.style.opacity = '0';
                            setTimeout(() => commentEl.remove(), 500);
                        }
                    });
                }

                // Handle new posts (show a toast)
                if (data.latest_post_id) {
                    if (window.currentLatestPostId === undefined) {
                        window.currentLatestPostId = data.latest_post_id;
                    } else if (data.latest_post_id > window.currentLatestPostId) {
                        window.currentLatestPostId = data.latest_post_id;
                        if (typeof window.showToast === 'function') {
                            window.showToast("Ada post/event baru! Refresh untuk melihat.", "info");
                        } else {
                            // Fallback simple toast
                            let t = document.createElement('div');
                            t.innerHTML = "✨ New post available! Click to refresh.";
                            t.style = "position:fixed; bottom:20px; right:20px; background:var(--color-primary, #00ffcc); color:#000; padding:10px 20px; border-radius:8px; cursor:pointer; font-weight:bold; z-index:9999; box-shadow:0 4px 12px rgba(0,0,0,0.5);";
                            t.onclick = () => window.location.reload();
                            document.body.appendChild(t);
                            setTimeout(() => t.remove(), 10000);
                        }
                    }
                }
            }
        })
        .catch(err => {
            // Silently fail if offline or error, wait for next poll
        })
        .finally(() => {
            setTimeout(pollSync, 3000);
        });
}

document.addEventListener('DOMContentLoaded', () => {
    // Only run if not already running (Swup protection)
    if (!window.pollSyncStarted) {
        window.pollSyncStarted = true;
        pollSync();
    }
});
