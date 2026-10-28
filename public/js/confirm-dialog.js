// Confirm and notice dialogs, and shared helpers.
(function () {
    const script = document.currentScript;
    const accent = (script && script.dataset.accent) || '#2563EB';

    const VARIANTS = {
        primary: { color: accent,    soft: accent + '1A', icon: 'fa-circle-question' },
        success: { color: '#16A34A', soft: '#DCFCE7',     icon: 'fa-circle-check' },
        danger:  { color: '#DC2626', soft: '#FEE2E2',     icon: 'fa-triangle-exclamation' },
        info:    { color: accent,    soft: accent + '1A', icon: 'fa-circle-info' },
    };

    const css = `
    .appdlg-backdrop {
        position: fixed;
        inset: 0;
        z-index: 10000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15,23,42,.45);
        opacity: 0;
        transition: opacity .15s ease;
    }

    .appdlg-backdrop.open {
        opacity: 1;
    }

    .appdlg {
        width: 100%;
        max-width: 420px;
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 20px 50px rgba(15,23,42,.25);
        font-family: 'Inter',system-ui,sans-serif;
        transform: translateY(8px) scale(.98);
        transition: transform .15s ease;
        overflow: hidden;
    }

    .appdlg-backdrop.open .appdlg {
        transform: none;
    }

    .appdlg-body {
        display: flex;
        gap: 14px;
        padding: 22px 22px 18px;
    }

    .appdlg-icon {
        flex: 0 0 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
    }

    .appdlg-title {
        margin: 2px 0 6px;
        font-size: 16px;
        font-weight: 700;
        color: #0F172A;
        line-height: 1.3;
    }

    .appdlg-msg {
        margin: 0;
        font-size: 13.5px;
        color: #475569;
        line-height: 1.55;
        white-space: pre-line;
    }

    .appdlg-foot {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 14px 22px;
        background: #F8FAFC;
        border-top: 1px solid #E2E8F0;
    }

    .appdlg-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 18px;
        border-radius: 10px;
        font: 600 13px 'Inter',system-ui,sans-serif;
        cursor: pointer;
        border: 1.5px solid transparent;
        transition: filter .15s,background .15s;
    }

    .appdlg-btn:focus-visible {
        outline: 3px solid rgba(37,99,235,.35);
        outline-offset: 2px;
    }

    .appdlg-cancel {
        background: #fff;
        border-color: #E2E8F0;
        color: #334155;
    }

    .appdlg-cancel:hover {
        background: #F1F5F9;
    }

    .appdlg-ok {
        color: #fff;
    }

    .appdlg-ok:hover {
        filter: brightness(.93);
    }

    @media (max-width:480px) {
        .appdlg-foot {
            flex-direction: column-reverse;
        }

        .appdlg-btn {
            justify-content: center;
        }
    }

    @media (prefers-reduced-motion:reduce) {
        .appdlg-backdrop, .appdlg {
            transition: none;
        }
    }

    html[data-theme="dark"] .appdlg-backdrop {
        background: rgba(0,0,0,.6);
    }

    html[data-theme="dark"] .appdlg {
        background: var(--dk-card);
        border: 1px solid var(--dk-border);
        box-shadow: 0 20px 50px rgba(0,0,0,.55);
    }

    html[data-theme="dark"] .appdlg-title {
        color: var(--dk-text);
    }

    html[data-theme="dark"] .appdlg-msg {
        color: var(--dk-text-2);
    }

    html[data-theme="dark"] .appdlg-foot {
        background: var(--dk-raised);
        border-top-color: var(--dk-border);
    }

    html[data-theme="dark"] .appdlg-cancel {
        background: var(--dk-card);
        border-color: var(--dk-border-strong);
        color: var(--dk-text-2);
    }

    html[data-theme="dark"] .appdlg-cancel:hover {
        background: var(--dk-raised);
    }
`;
    const style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);

    // Escapes text for use in HTML.
    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        }[c]));
    }
    window.escapeHtml = escapeHtml;

    // Allows only links inside this app.
    window.safeAppLink = link => (typeof link === 'string' && /^\/(?!\/)/.test(link)) ? link : '#';

    // Builds an address inside this app, so it also works when the app is in a subfolder.
    window.appUrl = path => (typeof path === 'string' && /^\/(?!\/)/.test(path)) ? (window.APP_BASE || '') + path : path;

    // Live checks: they run only while the tab is shown and someone is using the page.
    const IDLE_AFTER = 15 * 60 * 1000;
    const polls = [];
    let lastActivity = Date.now();
    let holdUntil = 0;

    // Checks if nobody has used the page for a while.
    function isIdle() {
        return Date.now() - lastActivity > IDLE_AFTER;
    }

    // Checks if a form is being sent; live checks wait so they don't get in its way.
    function sendingForm() {
        return Date.now() < holdUntil || !!document.querySelector('form.is-submitting');
    }

    // Starts or stops every live check depending on whether the page is in use.
    function updatePolls() {
        const active = !document.hidden && !isIdle();
        polls.forEach(p => {
            if (active && !p.timer) {
                p.fn();
                p.timer = setInterval(() => {
                    if (isIdle()) updatePolls();
                    else if (!sendingForm()) p.fn();
                }, p.ms);
            } else if (!active && p.timer) {
                clearInterval(p.timer);
                p.timer = null;
            }
        });
    }

    // Runs fn now and then every ms milliseconds while the page is in use.
    window.livePoll = function (fn, ms) {
        polls.push({ fn, ms, timer: null });
        updatePolls();
    };

    window.addEventListener('submit', () => { holdUntil = Date.now() + 3000; }, true);
    document.addEventListener('visibilitychange', updatePolls);
    window.addEventListener('focus', updatePolls);
    ['pointerdown', 'pointermove', 'keydown', 'wheel', 'touchstart', 'scroll'].forEach(type =>
        window.addEventListener(type, () => {
            const wasIdle = isIdle();
            lastActivity = Date.now();
            if (wasIdle) updatePolls();
        }, { passive: true, capture: true }));

    // Page messages fade in, stay a few seconds and fade out: success 4 seconds, errors 5.
    const FADING_ALERTS = [
        ['.alert-success-msg, .ccis-alert-success, .notif-page-alert', 4000],
        ['.alert-error-msg, .ccis-alert-error', 5000],
    ];
    const ANY_ALERT = FADING_ALERTS.map(([selector]) => selector).join(', ');
    const alertTimers = new WeakMap();

    // Gets how long a message stays on screen.
    function alertTime(el) {
        return (FADING_ALERTS.find(([selector]) => el.matches(selector)) || [null, 4000])[1];
    }

    // Fades a message in, and when its time is up fades it out and removes it.
    function fadeAlert(el, restart) {
        if (alertTimers.has(el) && !restart) return;
        clearTimeout(alertTimers.get(el));
        el.getAnimations().forEach(a => a.cancel());
        el.style.overflow = '';
        el.animate([{ opacity: 0, transform: 'translateY(-6px)' }, { opacity: 1, transform: 'none' }],
            { duration: 400, easing: 'ease-out' });

        alertTimers.set(el, setTimeout(() => {
            const fadeOut = el.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 600, easing: 'ease-in', fill: 'forwards' });
            fadeOut.onfinish = () => {
                el.style.overflow = 'hidden';
                const close = el.animate(
                    [{ height: el.offsetHeight + 'px' },
                     { height: 0, marginTop: 0, marginBottom: 0, paddingTop: 0, paddingBottom: 0, borderWidth: 0 }],
                    { duration: 250, easing: 'ease', fill: 'forwards' });
                close.onfinish = () => el.remove();
            };
        }, alertTime(el) - 600));
    }

    // Starts the fade for every message in a part of the page; restart begins their time again.
    function fadeAlerts(root, restart) {
        if (root.matches?.(ANY_ALERT)) fadeAlert(root, restart);
        root.querySelectorAll?.(ANY_ALERT).forEach(el => fadeAlert(el, restart));
    }
    window.fadeAlerts = fadeAlerts;

    fadeAlerts(document);
    new MutationObserver(changes => changes.forEach(c => {
        c.addedNodes.forEach(node => { if (node.nodeType === 1) fadeAlerts(node); });
        // A message area that is reused for a new message starts over.
        const host = (c.target.nodeType === 1 ? c.target : c.target.parentElement)?.closest(ANY_ALERT);
        if (host && host.isConnected) fadeAlert(host, true);
    })).observe(document.documentElement, { childList: true, subtree: true, characterData: true });

    // Adds labels to icon buttons and modals for screen readers.
    function labelControls(root) {
        (root || document).querySelectorAll('button, a').forEach(el => {
            if (el.hasAttribute('aria-label') || el.textContent.trim()) return;
            const label = el.getAttribute('title')
                || (el.matches('.modal-close, .ccis-modal-close') ? 'Close' : '');
            if (label) el.setAttribute('aria-label', label);
        });
        (root || document).querySelectorAll('.modal-overlay, .ccis-modal').forEach(m => {
            if (!m.hasAttribute('role')) {
                m.setAttribute('role', 'dialog');
                m.setAttribute('aria-modal', 'true');
            }
        });
    }
    window.labelControls = labelControls;
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => labelControls());
    } else {
        labelControls();
    }

    // Esc closes the top open modal
    document.addEventListener('keydown', e => {
        if (e.key !== 'Escape' || document.querySelector('.appdlg-backdrop')) return;
        const open = [...document.querySelectorAll('.modal-overlay, .ccis-modal')]
            .filter(m => getComputedStyle(m).display !== 'none');
        if (open.length) {
            open[open.length - 1].style.display = 'none';
            e.preventDefault();
        }
    });

    // Opens a dialog.
    function openDialog({ title = 'Please confirm', message = '', confirmText = 'Confirm',
                          cancelText = 'Cancel', variant = 'primary', alertOnly = false } = {}) {
        const v = VARIANTS[variant] || VARIANTS.primary;
        const previouslyFocused = document.activeElement;

        return new Promise(resolve => {
            const backdrop = document.createElement('div');
            backdrop.className = 'appdlg-backdrop';
            backdrop.innerHTML = `
                <div class="appdlg" role="${alertOnly ? 'dialog' : 'alertdialog'}" aria-modal="true"
                     aria-labelledby="appdlgTitle" aria-describedby="appdlgMsg">
                    <div class="appdlg-body">
                        <div class="appdlg-icon" style="background:${v.soft};color:${v.color}">
                            <i class="fas ${v.icon}" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h2 class="appdlg-title" id="appdlgTitle">${escapeHtml(title)}</h2>
                            <p class="appdlg-msg" id="appdlgMsg">${escapeHtml(message)}</p>
                        </div>
                    </div>
                    <div class="appdlg-foot">
                        ${alertOnly ? '' : `<button type="button" class="appdlg-btn appdlg-cancel" data-act="cancel">${escapeHtml(cancelText)}</button>`}
                        <button type="button" class="appdlg-btn appdlg-ok" data-act="ok" style="background:${v.color}">
                            ${escapeHtml(alertOnly ? 'OK' : confirmText)}
                        </button>
                    </div>
                </div>`;

            // Closes the dialog.
            function close(result) {
                document.removeEventListener('keydown', onKey, true);
                backdrop.classList.remove('open');
                setTimeout(() => backdrop.remove(), 150);
                if (previouslyFocused && previouslyFocused.focus) previouslyFocused.focus();
                resolve(result);
            }

            // Handles the Esc and Tab keys in the dialog.
            function onKey(e) {
                if (e.key === 'Escape') { e.preventDefault(); close(false); }
                if (e.key === 'Tab') {
                    const btns = [...backdrop.querySelectorAll('button')];
                    const i = btns.indexOf(document.activeElement);
                    e.preventDefault();
                    btns[(i + (e.shiftKey ? -1 : 1) + btns.length) % btns.length].focus();
                }
            }

            backdrop.addEventListener('click', e => {
                if (e.target === backdrop) return close(false);
                const act = e.target.closest('[data-act]')?.dataset.act;
                if (act) close(act === 'ok');
            });
            document.addEventListener('keydown', onKey, true);

            document.body.appendChild(backdrop);
            requestAnimationFrame(() => backdrop.classList.add('open'));
            backdrop.querySelector('[data-act="ok"]').focus();
        });
    }

    // Asks the user to confirm.
    window.appConfirm = opts => openDialog(opts);
    // Shows a notice.
    window.appAlert   = (message, title = 'Notice') =>
        openDialog({ title, message, alertOnly: true, variant: 'info' });

    // Forms with data-confirm ask first
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
        if (form.dataset.confirmed === '1') { delete form.dataset.confirmed; return; }

        e.preventDefault();
        openDialog({
            title:       form.dataset.confirmTitle || 'Please confirm',
            message:     form.dataset.confirm,
            confirmText: form.dataset.confirmOk || 'Confirm',
            variant:     form.dataset.confirmVariant || 'primary',
        }).then(ok => {
            if (!ok) return;
            form.dataset.confirmed = '1';
            if (form.requestSubmit) form.requestSubmit(); else form.submit();
        });
    }, true);
})();
