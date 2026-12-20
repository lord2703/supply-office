// Sign-in transition: plays once after a successful sign-in.

(function () {
    const overlay = document.getElementById('signinTransition');
    if (!overlay) return;

    const body = document.body;
    const waiting = [];
    let revealed = false;

    body.classList.add('signin-active');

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
    }

    // Ends the animation early.
    function skip() {
        if (overlay.classList.contains('signin-skip')) return;
        overlay.classList.add('signin-skip');
        reveal();
    }

    setTimeout(reveal, 1100);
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
