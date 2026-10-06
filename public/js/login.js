// Login page.

// Show or hide the password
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

// Check the form before sending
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

    // Shows an error under a field.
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

    // Clears the error of a field.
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

// Highlight the focused field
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

// Lockout countdown
(function () {
    const form     = document.getElementById('loginForm');
    const loginBtn = document.getElementById('loginBtn');
    if (!form || !loginBtn) return;

    let remaining = parseInt(form.dataset.lockout || '0', 10);
    if (!remaining || remaining <= 0) return;

    const btnText  = loginBtn.querySelector('.btn-text');
    const original = btnText ? btnText.textContent : 'Sign In';

    const waitRegex = /wait\s+\d+\s+seconds?/i;
    const errEl = Array.from(document.querySelectorAll('span, p, div, li'))
        .filter(el => el.children.length === 0 && waitRegex.test(el.textContent))
        .pop() || null;

    form.dataset.lockedOut = '1';
    loginBtn.disabled = true;

    // Formats seconds as minutes and seconds.
    function fmt(s) {
        if (s < 60) return s + 's';
        const m = Math.floor(s / 60), r = s % 60;
        return m + 'm ' + (r < 10 ? '0' : '') + r + 's';
    }

    // Counts down the lockout.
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

// Alerts fade in, then fade out after a few seconds
(function () {
    const form      = document.getElementById('loginForm');
    const lockedOut = form && parseInt(form.dataset.lockout || '0', 10) > 0;

    // Hides an alert.
    function dismiss(el, delayMs) {
        setTimeout(() => {
            el.style.transition = 'opacity .45s ease, max-height .45s ease, margin .45s ease, padding .45s ease';
            el.style.overflow   = 'hidden';
            el.style.maxHeight  = el.offsetHeight + 'px';
            void el.offsetHeight;
            el.style.opacity    = '0';
            el.style.maxHeight  = '0';
            el.style.marginTop  = '0';
            el.style.marginBottom = '0';
            el.style.paddingTop = '0';
            el.style.paddingBottom = '0';
            setTimeout(() => el.remove(), 500);
        }, delayMs);
    }

    document.querySelectorAll('.alert-success, .alert-error').forEach(el =>
        el.animate([{ opacity: 0, transform: 'translateY(-6px)' }, { opacity: 1, transform: 'none' }],
            { duration: 400, easing: 'ease-out' }));

    document.querySelectorAll('.alert-success').forEach(el => dismiss(el, 3000));

    if (!lockedOut) {
        document.querySelectorAll('.alert-error').forEach(el => dismiss(el, 5000));
    }
})();