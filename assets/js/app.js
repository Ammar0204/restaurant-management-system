/**
 * Spice Garden — Global UI Interactions
 * Handles mobile navigation, dismissible alerts, toast notifications,
 * custom confirmation dialogs, and button loading indicators.
 */
(function () {
    'use strict';

    // 1. Mobile Navigation Drawer
    const navToggle = document.getElementById('navToggle');
    const navLinks = document.getElementById('navLinks');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => {
            const isOpen = navLinks.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', String(isOpen));
            const icon = navToggle.querySelector('i');
            if (icon) {
                icon.className = isOpen ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
            }
        });
    }

    // 2. Dismissible Flash Alerts
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('.alert');
            if (alert) {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 180);
            }
        });
    });

    // 3. Global Toast Notification Helper
    window.showToast = function (message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = 'toast' + (type === 'error' ? ' toast-error' : '');
        const iconClass = type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check';
        toast.innerHTML = `<i class="fa-solid ${iconClass}"></i><span></span>`;
        toast.querySelector('span').textContent = message;

        container.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            toast.style.transition = 'all 0.25s ease';
            setTimeout(() => toast.remove(), 260);
        }, 3400);
    };

    // 4. Custom Confirmation Modal (replaces native browser confirm())
    const modal = document.getElementById('confirmModal');
    const modalTitle = document.getElementById('confirmModalTitle');
    const modalMsg = document.getElementById('confirmModalMessage');
    const cancelBtn = document.getElementById('confirmCancelBtn');
    const proceedBtn = document.getElementById('confirmProceedBtn');

    let pendingResolve = null;

    function closeConfirm(result) {
        if (modal) modal.hidden = true;
        if (pendingResolve) {
            const fn = pendingResolve;
            pendingResolve = null;
            fn(result);
        }
    }

    if (cancelBtn) cancelBtn.addEventListener('click', () => closeConfirm(false));
    if (proceedBtn) proceedBtn.addEventListener('click', () => closeConfirm(true));
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeConfirm(false);
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.hidden) closeConfirm(false);
    });

    window.confirmAction = function (message, title = 'Confirm Action') {
        if (!modal) {
            return Promise.resolve(window.confirm(message));
        }
        if (modalTitle) modalTitle.textContent = title;
        if (modalMsg) modalMsg.textContent = message;
        modal.hidden = false;
        return new Promise((resolve) => {
            pendingResolve = resolve;
        });
    };

    // Attach to any form carrying data-confirm="..."
    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;

        const msg = form.getAttribute('data-confirm');
        if (msg && !form.dataset.confirmed) {
            e.preventDefault();
            const title = form.getAttribute('data-confirm-title') || 'Please Confirm';
            window.confirmAction(msg, title).then((ok) => {
                if (ok) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
            return;
        }

        // Loading indicator on submit button
        const submitBtn = form.querySelector('button[type="submit"]:not(.no-loading)');
        if (submitBtn && !submitBtn.disabled) {
            submitBtn.classList.add('is-loading');
        }
    });
})();

