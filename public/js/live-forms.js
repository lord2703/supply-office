// Sends forms in the background and updates the page without reloading it.
(function () {
    if (!window.Idiomorph || !window.fetch || !window.DOMParser) return;

    // Parts of the page that are updated
    const REGIONS = ['.page-body', '.ccis-page-body', '.sidebar-nav', '.ccis-nav', '.topbar-name', '.ccis-user-name'];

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
        pointer-events: none;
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

    html[data-theme="dark"] .app-toast {
        background: var(--dk-raised);
        color: var(--dk-text);
        box-shadow: 0 10px 30px rgba(0,0,0,.5);
    }
`;
    const style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);

    let toastWrap;
    // Checks if the page already shows this message as a banner.
    function shownOnPage(message) {
        return [...document.querySelectorAll('.alert-success-msg, .ccis-alert-success, .notif-page-alert, .alert-error-msg, .ccis-alert-error')]
            .some(el => el.offsetParent !== null && el.textContent.includes(message));
    }

    // Shows a short message, unless the page already shows it.
    function toast(message, type = 'success') {
        if (!message || shownOnPage(message)) return;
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
        void t.offsetWidth;
        t.classList.add('show');
        setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 250); },
                   type === 'error' ? 5000 : 3500);
    }
    window.appToast = toast;

    // Shows or hides the progress bar.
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

    // Checks if an element is a search box or filter.
    const isFilterControl = el =>
        el.nodeType === 1 && el.matches('input, select, textarea') && !el.closest('form');

    // Checks if two links point to the same page.
    function sameUrl(a, b) {
        return a.origin === b.origin && a.pathname === b.pathname && a.search === b.search;
    }

    // Updates the page with the new HTML; a background refresh leaves the bell and messages alone.
    function applyPage(doc, keep, background = false) {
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

            Idiomorph.morph(oldRegion, [...newRegion.childNodes], {
                morphStyle: 'innerHTML',
                callbacks: {
                    beforeNodeMorphed(oldNode) {
                        if (isFilterControl(oldNode)) return false;
                        if (oldNode.nodeName === 'CANVAS') return false;
                    },
                },
            });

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
        if (typeof window.labelControls === 'function') window.labelControls();
        if (background) return;
        if (typeof window.refreshNotifications === 'function') window.refreshNotifications();
        if (typeof window.fadeAlerts === 'function') window.fadeAlerts(document, true);
    }

    // Background refresh: pages marked data-live-refresh reload their content every 10 seconds.
    let heldByErrors = document.getElementById('pageFlash')?.dataset.errors === '1';
    let lastRefresh = Date.now();

    // Checks if a form on screen has values typed in but not sent yet (forms in closed windows don't count).
    function hasUnsavedInput() {
        return [...document.querySelectorAll('form')].some(form => form.getClientRects().length > 0 && [...form.elements].some(el => {
            if (!el.name || ['hidden', 'submit', 'button', 'reset'].includes(el.type)) return false;
            if (el.type === 'checkbox' || el.type === 'radio') return el.checked !== el.defaultChecked;
            if (el.tagName === 'SELECT') {
                if (el.multiple) return false;
                const initial = [...el.options].findIndex(o => o.defaultSelected);
                return el.selectedIndex !== (initial === -1 ? 0 : initial);
            }
            return el.value !== el.defaultValue;
        }));
    }

    // Checks if the page can be refreshed now without disturbing the user.
    function canRefresh(force) {
        if (!document.querySelector('[data-live-refresh]') || heldByErrors) return false;
        if (!force && Date.now() - lastRefresh < 9000) return false;
        if (document.querySelector('.appdlg-backdrop, form.is-submitting')) return false;
        if ([...document.querySelectorAll('.modal-overlay, .ccis-modal')].some(m => getComputedStyle(m).display !== 'none')) return false;
        if (document.querySelector('.alert-success-msg, .alert-error-msg, .ccis-alert-success, .ccis-alert-error, .notif-page-alert')) return false;
        const active = document.activeElement;
        if (active && active.matches('input, textarea, select') && active.closest('form')) return false;
        return !hasUnsavedInput();
    }

    // Reloads the page's content in the background and updates only what changed.
    async function refreshPage(force = false) {
        if (!canRefresh(force)) return;
        lastRefresh = Date.now();
        let res;
        try {
            res = await fetch(location.href, {
                headers: { 'Accept': 'text/html', 'X-Live-Refresh': '1' },
                credentials: 'same-origin',
            });
        } catch {
            return;
        }
        const isHtml = (res.headers.get('content-type') || '').includes('text/html');
        if (!res.ok || !isHtml || !sameUrl(new URL(res.url || location.href, location.href), new URL(location.href))) return;
        const html = await res.text();
        if (!canRefresh(true)) return;
        applyPage(new DOMParser().parseFromString(html, 'text/html'), null, true);
    }
    window.refreshPage = () => refreshPage(true);
    if (typeof window.livePoll === 'function') window.livePoll(() => refreshPage(false), 10000);

    // A page that was prepared in the background gets the latest data once it is opened.
    document.addEventListener('prerenderingchange', () => {
        if (Date.now() - lastRefresh > 2000) refreshPage(true);
    });

    // Page numbers and other links to the same screen open in place, without reloading the page.
    const pagePath = location.pathname;
    let shownUrl = location.pathname + location.search;
    let navigation = null;

    // Gets the address of a clicked link that can open in place.
    function inPlaceUrl(e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return null;
        const link = e.target.closest('a[href]');
        if (!link || !link.closest('.page-body, .ccis-page-body')) return null;
        if ((link.target && link.target !== '_self') || link.hasAttribute('download') || link.hasAttribute('data-no-ajax')) return null;
        if (link.getAttribute('href').startsWith('#')) return null;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || url.pathname !== pagePath || url.hash || url.search === location.search) return null;
        return url;
    }

    // Loads another page of this screen and shows it in place.
    async function openInPlace(url, addToHistory) {
        navigation?.abort();
        const current = navigation = new AbortController();
        const stopBar = busyBar();
        let doc, finalUrl;
        try {
            const res = await fetch(url.href, {
                headers: { 'Accept': 'text/html' },
                credentials: 'same-origin',
                signal: current.signal,
            });
            finalUrl = new URL(res.url || url.href, location.href);
            const isHtml = (res.headers.get('content-type') || '').includes('text/html');
            if (!res.ok || !isHtml || finalUrl.pathname !== pagePath) throw new Error('full load');
            doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        } catch (err) {
            stopBar();
            if (!current.signal.aborted) location.assign(url.href);
            return;
        }
        stopBar();
        if (current !== navigation) return;
        navigation = null;

        if (addToHistory) history.pushState({ inPlace: true }, '', finalUrl.href);
        shownUrl = location.pathname + location.search;
        if (doc.title) document.title = doc.title;
        heldByErrors = false;
        lastRefresh = Date.now();
        applyPage(doc, null);
        if (addToHistory) [document.scrollingElement, document.body].forEach(el => { if (el) el.scrollTop = 0; });
    }

    document.addEventListener('click', e => {
        const url = inPlaceUrl(e);
        if (!url) return;
        e.preventDefault();
        openInPlace(url, true);
    });

    // Back and Forward between pages that were opened in place.
    window.addEventListener('popstate', () => {
        if (location.pathname + location.search === shownUrl) return;
        if (location.pathname === pagePath) openInPlace(new URL(location.href), false);
        else location.reload();
    });

    // Links to other screens are prepared in the background, so they open instantly when clicked.
    // The procurement tabs are prepared as soon as the page opens; other links when the pointer rests on them.
    if (HTMLScriptElement.supports?.('speculationrules')) {
        const skip = [
            { not: { href_matches: ['/*print*', '/*export*', '/*logout*', '/*/open', '/*/attachment*', '/*/messages*', '/*/live*', '/*/fetch*'] } },
            { not: { selector_matches: '[target], [download], [data-no-ajax], [href^="#"], .app-pagination a' } },
        ];
        const rules = document.createElement('script');
        rules.type = 'speculationrules';
        rules.textContent = JSON.stringify({
            prerender: [
                { where: { and: [{ selector_matches: '.procurement-tab:not(.active)' }, ...skip] }, eagerness: 'immediate' },
                { where: { and: [{ href_matches: '/*' }, ...skip] }, eagerness: 'moderate' },
            ],
        });
        document.head.appendChild(rules);
    }

    // Sends a form in the background.
    async function submitLive(form, submitter) {
        form.dataset.submitting = '1';
        form.classList.add('is-submitting');
        const buttons = [...form.querySelectorAll('button, input[type="submit"]')];
        buttons.forEach(b => { b.dataset.wasDisabled = b.disabled ? '1' : ''; b.disabled = true; });
        const stopBar = busyBar();

        // Turns the form's buttons back on.
        const restore = () => {
            delete form.dataset.submitting;
            form.classList.remove('is-submitting');
            buttons.forEach(b => { if (b.isConnected && !b.dataset.wasDisabled) b.disabled = false; });
            stopBar();
        };

        const timeout = new AbortController();
        const timer = setTimeout(() => timeout.abort(), 30000);

        let res;
        try {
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
            location.assign(finalUrl.href);
            return;
        }

        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const flash = doc.getElementById('pageFlash')?.dataset || {};
        const hasErrors = flash.errors === '1';

        const modal = hasErrors ? form.closest('.modal-overlay, .ccis-modal, [id$="Modal"]') : null;

        restore();
        heldByErrors = hasErrors;
        lastRefresh = Date.now();
        applyPage(doc, modal);

        if (hasErrors) {
            if (modal) appAlert(flash.firstError || 'Please check the form and try again.', 'Please fix this');
            else toast(flash.firstError, 'error');
        } else {
            toast(flash.error, 'error');
            toast(flash.success, 'success');
        }
    }

    // Catch form submits
    window.addEventListener('submit', function (e) {
        const form = e.target;
        if (e.defaultPrevented || !(form instanceof HTMLFormElement)) return;
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
        if (form.hasAttribute('data-no-ajax') || (form.target && form.target !== '_self')) return;
        if (/\/logout\b/.test(form.action)) return;

        e.preventDefault();
        if (form.dataset.submitting) return;
        submitLive(form, e.submitter);
    });
})();
