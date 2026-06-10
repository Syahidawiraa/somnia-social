document.addEventListener('DOMContentLoaded', function() {
    function checkForm(form) {
        const submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
        const requiredInputs = form.querySelectorAll('input[required], textarea[required], select[required]');
        
        if (submitBtns.length === 0 || requiredInputs.length === 0) return;

        let isValid = true;
        requiredInputs.forEach(input => {
            if (input.type === 'checkbox' || input.type === 'radio') {
                if (!input.checked) isValid = false;
            } else {
                if (!input.value.trim()) isValid = false;
            }
        });
        
        if (form.getAttribute('data-require-change') === 'true') {
            if (!form.dataset.initialState) {
                // Store initial state
                const data = new FormData(form);
                form.dataset.initialState = new URLSearchParams(data).toString();
            } else {
                // Compare current state
                const currentData = new FormData(form);
                // Exclude current_password from diff if it's the only thing that changed?
                // Actually if they only type current_password but nothing else, it shouldn't enable.
                // We'll handle this in profile.php specifically or just compare full formData.
                // Let's remove current_password/new_password from the equality check if they are empty
                if (currentData.get('new_password') === '') {
                    currentData.delete('new_password');
                    currentData.delete('current_password');
                }
                const currentStr = new URLSearchParams(currentData).toString();
                // To avoid comparing passwords that might be empty vs non-existent, let's just do a naive compare first
                // Wait, file inputs (avatar) are tricky in FormData stringification.
                // We will handle data-require-change logic manually in profile.php instead of generic script because file inputs are complex to diff.
            }
        }
        
        submitBtns.forEach(btn => {
            if (btn.innerHTML.includes('Waiting') || btn.innerHTML.includes('Posting') || btn.innerHTML.includes('Generating')) {
                return;
            }
            btn.disabled = !isValid || (form.getAttribute('data-is-changed') === 'false');
        });
    }

    // Initial check for all existing forms
    document.querySelectorAll('form').forEach(checkForm);

    // Use event delegation for all input events
    document.body.addEventListener('input', function(e) {
        if (e.target.matches('input[required], textarea[required], select[required]')) {
            const form = e.target.closest('form');
            if (form) checkForm(form);
        }
    });

    document.body.addEventListener('change', function(e) {
        if (e.target.matches('input[required], textarea[required], select[required]')) {
            const form = e.target.closest('form');
            if (form) checkForm(form);
        }
    });

    // Also watch for DOM additions to check new forms immediately (e.g. AJAX loaded forms)
    const observer = new MutationObserver(function(mutations) {
        let needsCheck = false;
        mutations.forEach(m => {
            if (m.addedNodes.length > 0) needsCheck = true;
        });
        if (needsCheck) {
            document.querySelectorAll('form').forEach(checkForm);
        }
    });
    observer.observe(document.body, { childList: true, subtree: true });
});
