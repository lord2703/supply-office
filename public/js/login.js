/* ============================================================
   Supply Office — Login Page Scripts
   public/js/login.js

   Sections:
   1. Password toggle
   2. Client-side validation
   3. Input focus label highlight
   4. Lockout countdown (server-driven)
   ============================================================ */


/* ── 1. Password Toggle ────────────────────────────────────── */
(function () {
    const toggleBtn  = document.getElementById('togglePw');
    const pwInput    = document.getElementById('password');
    const toggleIcon = document.getElementById('toggleIcon');

    if (!toggleBtn || !pwInput || !toggleIcon) return;

    toggleBtn.addEventListener('click', () => {
        const isHidden   = pwInput.type === 'password';
        pwInput.type     = isHidden ? 'text' : 'password';
        toggleIcon.className = isHidden
            ? 'fas fa-eye-slash'
            : 'fas fa-eye';
        toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
    });
})();


/* ── 2. Client-Side Validation ─────────────────────────────── */
(function () {
    const form            = document.getElementById('loginForm');
    const loginBtn        = document.getElementById('loginBtn');
    const usernameInput   = document.getElementById('username');
    const pwInput         = document.getElementById('password');
    const usernameError   = document.getElementById('usernameError');
    const pwError         = document.getElementById('passwordError');
    const usernameGroup   = document.getElementById('usernameGroup');
    const pwGroup         = document.getElementById('passwordGroup');

    if (!form) return;

    function setError(group, errorEl, msg) {
        if (!group || !errorEl) return;
        group.classList.add('has-error');
        errorEl.textContent = msg;
        const input = group.querySelector('input');
        if (input) {
            input.style.borderColor = 'var(--error)';
            input.style.boxShadow   = '0 0 0 3px rgba(217,105,92,0.12)';
        }
    }

    function clearError(group, errorEl) {
        if (!group || !errorEl) return;
        group.classList.remove('has-error');
        errorEl.textContent = '';
        const input = group.querySelector('input');
        if (input) {
            input.style.borderColor = '';
            input.style.boxShadow   = '';
        }
    }

    usernameInput?.addEventListener('input', () => clearError(usernameGroup, usernameError));
    pwInput?.addEventListener('input',       () => clearError(pwGroup, pwError));

    form.addEventListener('submit', function (e) {
        // Blocked while a lockout countdown is running
        if (form.dataset.lockedOut === '1') {
            e.preventDefault();
            return;
        }

        let valid = true;

        const usernameVal = usernameInput?.value.trim() || '';
        const pwVal       = pwInput?.value || '';

        if (!usernameVal) {
            setError(usernameGroup, usernameError, 'Username is required.');
            valid = false;
        } else {
            clearError(usernameGroup, usernameError);
        }

        if (!pwVal) {
            setError(pwGroup, pwError, 'Password is required.');
            valid = false;
        } else if (pwVal.length < 6) {
            setError(pwGroup, pwError, 'Password must be at least 6 characters.');
            valid = false;
        } else {
            clearError(pwGroup, pwError);
        }

        if (!valid) {
            e.preventDefault();
            return;
        }

        if (loginBtn) {
            loginBtn.classList.add('loading');
            loginBtn.disabled = true;
        }
    });
})();


/* ── 3. Input Focus Label Highlight ────────────────────────── */
(function () {
    document.querySelectorAll('.input-wrapper input').forEach(input => {
        input.addEventListener('focus', () => {
            input.closest('.form-group')?.querySelector('label')?.classList.add('focused');
        });
        input.addEventListener('blur', () => {
            input.closest('.form-group')?.querySelector('label')?.classList.remove('focused');
        });
    });
})();


/* ── 4. Lockout Countdown ──────────────────────────────────────
   The server flashes session('lockout_seconds') after too many
   failed attempts. The blade form exposes it as:
       <form ... data-lockout="{{ session('lockout_seconds', 0) }}">

   While counting down:
     • the Sign In button is disabled and shows the remaining time
     • the red error alert's "wait N seconds" text ticks down live
   This is UX only — the server enforces the real limit even if
   someone disables or edits this script.
   ────────────────────────────────────────────────────────────── */
(function () {
    const form     = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');
    if (!form || !loginBtn) return;

    let remaining = parseInt(form.dataset.lockout || '0', 10);
    if (!remaining || remaining <= 0) return;

    const btnText  = loginBtn.querySelector('.btn-text');
    const original = btnText ? btnText.textContent : 'Sign In';

    // Find the error element that contains "wait N seconds" so we
    // can tick its number down too. We search generically (no class
    // name assumed) among leaf elements.
    const waitRegex = /wait\s+\d+\s+seconds?/i;
    const errEl = Array.from(document.querySelectorAll('span, p, div, li'))
        .filter(el => el.children.length === 0 && waitRegex.test(el.textContent))
        .pop() || null;

    form.dataset.lockedOut = '1';
    loginBtn.disabled = true;

    function fmt(s) {
        if (s < 60) return s + 's';
        const m = Math.floor(s / 60), r = s % 60;
        return m + 'm ' + (r < 10 ? '0' : '') + r + 's';
    }

    function tick() {
        if (remaining <= 0) {
            form.dataset.lockedOut = '0';
            loginBtn.disabled = false;
            if (btnText) btnText.textContent = original;
            if (errEl) errEl.textContent = 'You can try signing in again now.';
            return;
        }

        if (btnText) btnText.textContent = 'Wait ' + fmt(remaining);
        if (errEl) {
            errEl.textContent = errEl.textContent.replace(
                waitRegex,
                'wait ' + remaining + ' second' + (remaining === 1 ? '' : 's')
            );
        }

        remaining--;
        setTimeout(tick, 1000);
    }

    tick();
})();