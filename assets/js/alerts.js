window.alert = function(message) {
    const overlay = document.createElement('div');
    overlay.style.position = 'fixed';
    overlay.style.top = '0';
    overlay.style.left = '0';
    overlay.style.width = '100vw';
    overlay.style.height = '100vh';
    overlay.style.backgroundColor = 'rgba(0, 0, 0, 0.6)';
    overlay.style.zIndex = '99999';
    overlay.style.display = 'flex';
    overlay.style.alignItems = 'center';
    overlay.style.justifyContent = 'center';
    overlay.style.opacity = '0';
    overlay.style.transition = 'opacity 0.2s ease-in-out';

    const modal = document.createElement('div');
    modal.style.background = 'var(--color-surface)';
    modal.style.border = '1px solid var(--color-border)';
    modal.style.borderRadius = '8px';
    modal.style.padding = '2rem';
    modal.style.maxWidth = '400px';
    modal.style.width = '90%';
    modal.style.color = 'var(--color-text)';
    modal.style.textAlign = 'center';
    modal.style.boxShadow = '0 10px 25px rgba(0,0,0,0.5)';
    modal.style.transform = 'translateY(-20px)';
    modal.style.transition = 'transform 0.2s ease-in-out';

    const icon = document.createElement('div');
    icon.innerHTML = '🔔';
    icon.style.fontSize = '2rem';
    icon.style.marginBottom = '1rem';

    const text = document.createElement('p');
    text.style.margin = '0 0 1.5rem 0';
    text.style.fontSize = '1.1rem';
    text.style.lineHeight = '1.5';
    text.innerText = message;

    const btn = document.createElement('button');
    btn.className = 'btn btn-primary';
    btn.innerText = 'OK';
    btn.style.width = '100%';
    
    btn.onclick = () => {
        overlay.style.opacity = '0';
        modal.style.transform = 'translateY(-20px)';
        setTimeout(() => overlay.remove(), 200);
    };

    modal.appendChild(icon);
    modal.appendChild(text);
    modal.appendChild(btn);
    overlay.appendChild(modal);
    document.body.appendChild(overlay);

    // Animate in
    requestAnimationFrame(() => {
        overlay.style.opacity = '1';
        modal.style.transform = 'translateY(0)';
    });
};

window.SomniaConfirm = function(message) {
    return new Promise((resolve) => {
        const overlay = document.createElement('div');
        overlay.style.position = 'fixed';
        overlay.style.top = '0';
        overlay.style.left = '0';
        overlay.style.width = '100vw';
        overlay.style.height = '100vh';
        overlay.style.backgroundColor = 'rgba(0, 0, 0, 0.6)';
        overlay.style.zIndex = '99999';
        overlay.style.display = 'flex';
        overlay.style.alignItems = 'center';
        overlay.style.justifyContent = 'center';
        overlay.style.opacity = '0';
        overlay.style.transition = 'opacity 0.2s ease-in-out';

        const modal = document.createElement('div');
        modal.style.background = 'var(--color-surface)';
        modal.style.border = '1px solid var(--color-border)';
        modal.style.borderRadius = '8px';
        modal.style.padding = '2rem';
        modal.style.maxWidth = '400px';
        modal.style.width = '90%';
        modal.style.color = 'var(--color-text)';
        modal.style.textAlign = 'center';
        modal.style.boxShadow = '0 10px 25px rgba(0,0,0,0.5)';
        modal.style.transform = 'translateY(-20px)';
        modal.style.transition = 'transform 0.2s ease-in-out';

        const icon = document.createElement('div');
        icon.innerHTML = '❓';
        icon.style.fontSize = '2rem';
        icon.style.marginBottom = '1rem';

        const text = document.createElement('p');
        text.style.margin = '0 0 1.5rem 0';
        text.style.fontSize = '1.1rem';
        text.style.lineHeight = '1.5';
        text.innerText = message;

        const btnGroup = document.createElement('div');
        btnGroup.style.display = 'flex';
        btnGroup.style.gap = '1rem';

        const btnCancel = document.createElement('button');
        btnCancel.className = 'btn btn-outline';
        btnCancel.innerText = 'Cancel';
        btnCancel.style.flex = '1';
        btnCancel.onclick = () => {
            overlay.style.opacity = '0';
            modal.style.transform = 'translateY(-20px)';
            setTimeout(() => { overlay.remove(); resolve(false); }, 200);
        };

        const btnOk = document.createElement('button');
        btnOk.className = 'btn btn-primary';
        btnOk.innerText = 'Confirm';
        btnOk.style.flex = '1';
        btnOk.onclick = () => {
            overlay.style.opacity = '0';
            modal.style.transform = 'translateY(-20px)';
            setTimeout(() => { overlay.remove(); resolve(true); }, 200);
        };

        btnGroup.appendChild(btnCancel);
        btnGroup.appendChild(btnOk);
        modal.appendChild(icon);
        modal.appendChild(text);
        modal.appendChild(btnGroup);
        overlay.appendChild(modal);
        document.body.appendChild(overlay);

        // Animate in
        requestAnimationFrame(() => {
            overlay.style.opacity = '1';
            modal.style.transform = 'translateY(0)';
        });
    });
};
