// Sign-in transition: plays once after a successful sign-in.

(function () {
    const overlay = document.getElementById('signinTransition');
    if (!overlay) return;

    const body = document.body;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const waiting = [];
    let revealed = false;

    body.classList.add('signin-active', 'signin-reveal');

    // Runs a function once the dashboard starts to show (used by the dashboard's own animations).
    window.afterSignInTransition = function (fn) {
        if (revealed) fn();
        else waiting.push(fn);
    };

    // Starts the dashboard animations.
    function reveal() {
        if (revealed) return;
        revealed = true;
        waiting.splice(0).forEach((fn) => fn());
    }

    // Removes the overlay and its classes.
    function finish() {
        reveal();
        overlay.remove();
        body.classList.remove('signin-active');
        setTimeout(() => body.classList.remove('signin-reveal', 'signin-skipped'), 1200);
    }

    // Ends the animation early.
    function skip() {
        if (overlay.classList.contains('signin-skip')) return;
        overlay.classList.add('signin-skip');
        body.classList.add('signin-skipped');
        reveal();
    }

    // Centers the closing circle on the logo and sizes it to reach the farthest corner.
    function centerOnLogo() {
        const mark = overlay.querySelector('.signin-mark').getBoundingClientRect();
        const x = mark.left + mark.width / 2;
        const y = mark.top + mark.height / 2;
        const r = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
        overlay.style.setProperty('--cx', `${x}px`);
        overlay.style.setProperty('--cy', `${y}px`);
        overlay.style.setProperty('--r', `${Math.ceil(r) + 2}px`);
    }

    centerOnLogo();
    setTimeout(reveal, reduced ? 900 : 1450);
    overlay.addEventListener('animationend', (e) => {
        if (e.target === overlay) finish();
    });
    setTimeout(() => { if (overlay.isConnected) finish(); }, 3000);
    overlay.addEventListener('click', skip);
    document.addEventListener('keydown', function onKey(e) {
        if (e.key === 'Escape' || e.key === 'Enter' || e.key === ' ') {
            skip();
            document.removeEventListener('keydown', onKey);
        }
    });
})();
