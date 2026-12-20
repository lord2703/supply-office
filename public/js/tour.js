// First-time tour: points at each part of the menu and says what it is for.
(function () {
    const { steps, doneUrl } = window.TOUR;
    const GAP = 12;
    let root, spot, card, step = 0, before;

    // Checks if an element can be pointed at. A closed menu sits outside the screen, but a link further
    // down an open menu can be scrolled to, so for menu links this checks the menu itself.
    function onScreen(el) {
        if (!el.getClientRects().length) return false;
        const box = (el.closest('.sidebar, .ccis-sidebar') || el).getBoundingClientRect();
        return box.right > 0 && box.left < innerWidth && box.bottom > 0 && box.top < innerHeight;
    }

    // Finds what a step points at. A menu link can be in the sidebar or in the tabs at the bottom.
    function findTarget(s) {
        const links = s.href ? [...document.querySelectorAll('.sidebar-nav a, .ccis-nav a, .ios-tabbar a')].filter(a => a.href === s.href) : [];
        const main = (s.target ? [document.querySelector(s.target)] : links).find(el => el && onScreen(el));
        if (main) return { el: main };
        const other = s.phone && document.querySelector(s.phone.target);
        return other && onScreen(other) ? { el: other, note: s.phone.text } : {};
    }

    // Puts the highlight on the target and the card beside it.
    function place() {
        const { el } = findTarget(steps[step]);
        root.classList.toggle('no-target', !el);
        if (!el) {
            card.style.left = card.style.top = '';
            return;
        }

        const box = el.getBoundingClientRect();
        const w = card.offsetWidth, h = card.offsetHeight;
        Object.assign(spot.style, { left: box.left - 4 + 'px', top: box.top - 4 + 'px', width: box.width + 8 + 'px', height: box.height + 8 + 'px' });

        let left = box.right + GAP + 4, top = box.top - 8;
        if (left + w > innerWidth - GAP) {
            left = box.left + box.width / 2 - w / 2;
            top = box.bottom + GAP + 4 + h < innerHeight ? box.bottom + GAP + 4 : box.top - GAP - 4 - h;
        }
        card.style.left = Math.max(GAP, Math.min(left, innerWidth - w - GAP)) + 'px';
        card.style.top = Math.max(GAP, Math.min(top, innerHeight - h - GAP)) + 'px';
    }

    // Shows a step.
    function show(i) {
        step = i;
        const s = steps[i];
        const { el, note } = findTarget(s);
        el?.scrollIntoView({ block: 'nearest', inline: 'nearest' });

        card.querySelector('.tour-count').textContent = `${i + 1} of ${steps.length}`;
        card.querySelector('h2').textContent = s.title;
        card.querySelector('p').textContent = [s.text, note].filter(Boolean).join(' ');
        card.querySelector('ol').replaceChildren(...(s.list || []).map(text => {
            const li = document.createElement('li');
            li.textContent = text;
            return li;
        }));
        const link = card.querySelector('.tour-link');
        link.hidden = !s.link;
        if (s.link) { link.textContent = s.link.label; link.href = s.link.url; }

        const last = i === steps.length - 1;
        card.querySelector('[data-tour="skip"]').hidden = last;
        card.querySelector('[data-tour="back"]').hidden = i === 0;
        const next = card.querySelector('[data-tour="next"]');
        next.textContent = last ? 'Done' : i === 0 ? 'Start' : 'Next';
        place();
        next.focus({ preventScroll: true });
    }

    // Remembers that this account saw the tour, so it doesn't open by itself again.
    function markSeen() {
        fetch(doneUrl, {
            method: 'POST',
            keepalive: true,
            credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
        }).catch(() => {});
    }

    // Closes the tour.
    function finish() {
        document.removeEventListener('keydown', onKey, true);
        window.removeEventListener('resize', place);
        window.removeEventListener('scroll', place, true);
        root.remove();
        before?.focus?.({ preventScroll: true });
    }

    // Handles the keyboard: Esc closes, arrows move, Tab stays inside the card.
    function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); finish(); }
        if (e.key === 'ArrowRight' && step < steps.length - 1) show(step + 1);
        if (e.key === 'ArrowLeft' && step > 0) show(step - 1);
        if (e.key === 'Tab') {
            const items = [...card.querySelectorAll('a, button')].filter(el => !el.hidden);
            const i = items.indexOf(document.activeElement);
            e.preventDefault();
            items[i < 0 ? 0 : (i + (e.shiftKey ? -1 : 1) + items.length) % items.length].focus();
        }
    }

    // Opens the tour.
    function start() {
        // Takes ?tour=1 off the address, so reloading the page doesn't start it again
        const url = new URL(location.href);
        if (url.searchParams.has('tour')) {
            url.searchParams.delete('tour');
            history.replaceState(history.state, '', url);
        }

        before = document.activeElement;
        root = document.createElement('div');
        root.className = 'tour';
        root.innerHTML = `
            <div class="tour-spot"></div>
            <div class="tour-card" role="dialog" aria-modal="true" aria-labelledby="tourTitle" aria-describedby="tourText">
                <div aria-live="polite">
                    <span class="tour-count"></span>
                    <h2 id="tourTitle"></h2>
                    <div id="tourText"><p></p><ol></ol></div>
                </div>
                <a class="tour-link"></a>
                <div class="tour-foot">
                    <button type="button" data-tour="skip">Skip tour</button>
                    <button type="button" data-tour="back">Back</button>
                    <button type="button" data-tour="next"></button>
                </div>
            </div>`;
        spot = root.querySelector('.tour-spot');
        card = root.querySelector('.tour-card');
        card.addEventListener('click', e => {
            if (e.target.closest('.tour-link')) return finish();
            const action = e.target.closest('[data-tour]')?.dataset.tour;
            if (action === 'skip') finish();
            if (action === 'back') show(step - 1);
            if (action === 'next') step === steps.length - 1 ? finish() : show(step + 1);
        });
        document.body.appendChild(root);
        document.addEventListener('keydown', onKey, true);
        window.addEventListener('resize', place);
        window.addEventListener('scroll', place, true);
        show(0);
        // Saved on opening, so reloading or leaving halfway doesn't start it again
        markSeen();
    }

    // Waits for the sign-in animation to end.
    function startWhenReady() {
        if (document.getElementById('signinTransition')) setTimeout(startWhenReady, 100);
        else start();
    }

    // A page prepared in the background waits until it is opened.
    if (document.prerendering) document.addEventListener('prerenderingchange', startWhenReady, { once: true });
    else if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', startWhenReady);
    else startWhenReady();
})();
