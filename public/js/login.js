/* ============================================================
   Supply Office — Login Page Scripts
   public/js/login.js

   Sections:
   1. Password toggle
   2. Client-side validation
   3. Input focus label highlight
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