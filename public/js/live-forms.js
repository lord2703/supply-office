/* Submits POST forms in the background instead of reloading the page.
   Needs js/vendor/idiomorph.min.js.

   The response (the page the controller redirects back to) is morphed into
   the current page:
     - tables, stat cards and badges update in place
     - search boxes and status filters keep their values and are re-applied
     - a modal closes on success; on a validation error it stays open with
       the user's input and the error is shown in a dialog
     - the flash message is shown as a toast

   Skipped: forms with data-no-ajax, logout, target="_blank" and GET forms,
   and forms whose own submit handler cancels the submit. */
(function () {
    if (!window.Idiomorph || !window.fetch || !window.DOMParser) return;

    // Parts of the page that get refreshed after an action.
    const REGIONS = ['.page-body', '.ccis-page-body', '.sidebar-nav', '.ccis-nav'];

    const css = `
    .app-toast-wrap {
        position: fixed;
        right: 20px;
        bottom: 20px;
        z-index: 10001;
        display: flex;
        flex-direction: column;
        gap: 10px;
        max-width: min(380px,calc(100vw - 32px));
        pointer-events: none;
    }

    .app-toast {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        padding: 12px 14px;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 10px 30px rgba(15,23,42,.18);
        border-left: 4px solid var(--t);
        font: 500 13.5px/1.45 'Inter',system-ui,sans-serif;
        color: #1E293B;
        pointer-events: auto;
        opacity: 0;
        transform: translateY(8px);
        transition: opacity .2s,transform .2s;
    }

    .app-toast.show {
        opacity: 1;
        transform: none;
    }

    .app-toast i {
        color: var(--t);
        margin-top: 2px;
    }

    .app-busy-bar {
        position: fixed;
        top: 0;
        left: 0;
        height: 3px;
        width: 0;
        z-index: 10002;
        background: var(--busy,#2563EB);
        transition: width 8s cubic-bezier(.1,.8,.2,1);
    }

    .app-busy-bar.run {
        width: 85%;
    }

    .app-busy-bar.done {
        width: 100%;
        opacity: 0;
        transition: width .2s,opacity .3s .2s;
    }

    form.is-submitting button {
        cursor: progress;
        opacity: .7;
    }

    @media (max-width:480px) {
        .app-toast-wrap {
            left: 16px;
            right: 16px;
            bottom: 16px;
            max-width: none;
        }
    }

    @media (prefers-reduced-motion:reduce) {
        .app-toast, .app-busy-bar {
            transition: none;
        }
    }
`;
    const style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);

    // Toast
    let toastWrap;
    function toast(message, type = 'success') {
        if (!message) return;
        if (!toastWrap) {
            toastWrap = document.createElement('div');
            toastWrap.className = 'app-toast-wrap';
            toastWrap.setAttribute('role', 'status');
            toastWrap.setAttribute('aria-live', 'polite');
            document.body.appendChild(toastWrap);
        }
        const t = document.createElement('div');
        t.className = 'app-toast';
        t.style.setProperty('--t', type === 'error' ? '#DC2626' : '#16A34A');
        t.innerHTML = `<i class="fas ${type === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'}" aria-hidden="true"></i><span></span>`;
        t.querySelector('span').textContent = message;
        toastWrap.appendChild(t);
        void t.offsetWidth;                 // reflow so the fade-in transition runs
        t.classList.add('show');
        setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 250); },
                   type === 'error' ? 6000 : 3500);
    }
    window.appToast = toast;

    // Progress bar
    function busyBar() {
        const bar = document.createElement('div');
        bar.className = 'app-busy-bar';
        const accent = document.querySelector('script[data-accent]')?.dataset.accent;
        if (accent) bar.style.setProperty('--busy', accent);
        document.body.appendChild(bar);
        void bar.offsetWidth;
        bar.classList.add('run');
        return () => { bar.classList.add('done'); setTimeout(() => bar.remove(), 600); };
    }

    // Search boxes and status filters sit outside forms: they keep their values
    // and are re-applied after the update.
    const isFilterControl = el =>
        el.nodeType === 1 && el.matches('input, select, textarea') && !el.closest('form');

    function sameUrl(a, b) {
        return a.origin === b.origin && a.pathname === b.pathname && a.search === b.search;
    }

    function applyPage(doc, keep) {
        // Keep the open modal as it is (listeners, typed values, open state):
        // set it aside during the morph and put it back afterwards.
        let keepHolder = null;
        if (keep && keep.id && keep.isConnected) {
            keepHolder = document.createComment('keep');
            keep.replaceWith(keepHolder);
        } else {
            keep = null;
        }

        for (const sel of REGIONS) {
            const oldRegion = document.querySelector(sel);
            const newRegion = doc.querySelector(sel);
            if (!oldRegion || !newRegion) continue;

            Idiomorph.morph(oldRegion, newRegion, {
                morphStyle: 'innerHTML',
                callbacks: {
                    beforeNodeMorphed(oldNode) {
                        if (isFilterControl(oldNode)) return false;
                    },
                },
            });

            // Inline data scripts (e.g. window.CCIS_ITEM_CATALOG = …) don't run when
            // morphed in, so swap each for a fresh <script> element, which runs.
            oldRegion.querySelectorAll('script:not([src])').forEach(s => {
                const fresh = document.createElement('script');
                fresh.textContent = s.textContent;
                s.replaceWith(fresh);
            });

            oldRegion.querySelectorAll('input, select').forEach(el => {
                if (isFilterControl(el) && el.value) {
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        }

        if (keep) {
            const fresh = document.getElementById(keep.id);
            if (fresh) { fresh.replaceWith(keep); keepHolder.remove(); }
            else keepHolder.replaceWith(keep);
        }
        if (typeof window.refreshNotifications === 'function') window.refreshNotifications();
        if (typeof window.labelControls === 'function') window.labelControls();
    }

    async function submitLive(form, submitter) {
        form.dataset.submitting = '1';
        form.classList.add('is-submitting');
        const buttons = [...form.querySelectorAll('button, input[type="submit"]')];
        buttons.forEach(b => { b.dataset.wasDisabled = b.disabled ? '1' : ''; b.disabled = true; });
        const stopBar = busyBar();

        const restore = () => {
            delete form.dataset.submitting;
            form.classList.remove('is-submitting');
            buttons.forEach(b => { if (b.isConnected && !b.dataset.wasDisabled) b.disabled = false; });
            stopBar();
        };

        // Time out so a stuck request doesn't leave the buttons disabled.
        const timeout = new AbortController();
        const timer = setTimeout(() => timeout.abort(), 30000);

        let res;
        try {
            // No X-Requested-With header, so Laravel handles this like a normal form
            // post (redirect with flash messages and validation errors).
            res = await fetch(form.action || location.href, {
                method: 'POST',
                body: new FormData(form, submitter || undefined),
                headers: { 'Accept': 'text/html' },
                credentials: 'same-origin',
                signal: timeout.signal,
            });
        } catch (err) {
            restore();
            if (timeout.signal.aborted) {
                // The action may still have succeeded, so reload to show the current state.
                await appAlert('The server is taking too long to answer. The page will reload to show the latest status.', 'Still working…');
                location.reload();
            } else {
                appAlert('Could not reach the server. Check your connection and try again.', 'Connection problem');
            }
            return;
        } finally {
            clearTimeout(timer);
        }

        if (res.status === 419) {
            restore();
            await appAlert('Your session expired. The page will reload, then please try again.', 'Session expired');
            location.reload();
            return;
        }
        if (!res.ok) {
            restore();
            appAlert(res.status === 413 ? 'The file is too large. Please choose a smaller file.'
                : res.status === 403 ? 'You don\'t have permission to do that.'
                : res.status === 429 ? 'Too many requests. Please wait a moment and try again.'
                : 'The action could not be completed. Please try again. If it keeps happening, contact the Supply Office.',
                'Something went wrong');
            return;
        }

        const finalUrl = new URL(res.url || location.href, location.href);
        const isHtml = (res.headers.get('content-type') || '').includes('text/html');
        if (!isHtml || !sameUrl(finalUrl, new URL(location.href))) {
            // Redirected to another page (login, another tab, …): go there.
            location.assign(finalUrl.href);
            return;
        }

        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const flash = doc.getElementById('pageFlash')?.dataset || {};
        const hasErrors = flash.errors === '1';

        // On a validation error keep the form's modal open with what was typed.
        const modal = hasErrors ? form.closest('.modal-overlay, .ccis-modal, [id$="Modal"]') : null;

        restore();
        applyPage(doc, modal);

        if (hasErrors) {
            if (modal) appAlert(flash.firstError || 'Please check the form and try again.', 'Please fix this');
            else toast(flash.firstError, 'error');
        } else {
            toast(flash.error, 'error');
            toast(flash.success, 'success');
        }
    }

    // Listens on window (bubble phase) so it runs after page scripts and the
    // confirm dialog; a submit they cancelled is skipped.
    window.addEventListener('submit', function (e) {
        const form = e.target;
        if (e.defaultPrevented || !(form instanceof HTMLFormElement)) return;
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
        if (form.hasAttribute('data-no-ajax') || (form.target && form.target !== '_self')) return;
        if (/\/logout\b/.test(form.action)) return;

        e.preventDefault();
        if (form.dataset.submitting) return;          // double-click guard
        submitLive(form, e.submitter);
    });
})();
