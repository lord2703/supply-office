/* ============================================================
   Supply Office — Login Page Scripts
   public/js/login.js
   ============================================================ */

/* ── Simple Floating Shapes Background ─────────────────────── */
(function () {
    const canvas = document.getElementById('bg-canvas');
    const ctx    = canvas.getContext('2d');
    let W, H, shapes = [];

    const COLORS = [
        'rgba(245,197,24,',   // gold
        'rgba(255,255,255,',  // white
        'rgba(100,140,200,',  // soft blue
    ];

    const SHAPE_COUNT = 18;

    function resize() {
        W = canvas.width  = window.innerWidth;
        H = canvas.height = window.innerHeight;
    }

    function rand(a, b) { return a + Math.random() * (b - a); }

    function createShape() {
        const type = Math.random() > 0.5 ? 'circle' : 'square';
        return {
            type,
            x:     rand(0, W),
            y:     rand(0, H),
            size:  rand(6, 20),
            vx:    rand(-0.15, 0.15),
            vy:    rand(-0.20, -0.05),
            alpha: rand(0.04, 0.12),
            color: COLORS[Math.floor(Math.random() * COLORS.length)],
            rot:   rand(0, Math.PI * 2),
            rotV:  rand(-0.003, 0.003),
        };
    }

    function init() {
        shapes = [];
        for (let i = 0; i < SHAPE_COUNT; i++) shapes.push(createShape());
    }

    function draw() {
        ctx.clearRect(0, 0, W, H);

        shapes.forEach(s => {
            ctx.save();
            ctx.globalAlpha = s.alpha;
            ctx.strokeStyle = `${s.color}0.6)`;
            ctx.lineWidth   = 1.2;
            ctx.translate(s.x, s.y);
            ctx.rotate(s.rot);

            if (s.type === 'circle') {
                ctx.beginPath();
                ctx.arc(0, 0, s.size, 0, Math.PI * 2);
                ctx.stroke();
            } else {
                const h = s.size * 2;
                ctx.strokeRect(-s.size, -s.size, h, h);
            }

            ctx.restore();

            // Move
            s.x   += s.vx;
            s.y   += s.vy;
            s.rot += s.rotV;

            // Wrap
            if (s.y < -40)  { s.y = H + 40; s.x = rand(0, W); }
            if (s.x < -40)  s.x = W + 40;
            if (s.x > W+40) s.x = -40;
        });

        requestAnimationFrame(draw);
    }

    resize();
    init();
    draw();
    window.addEventListener('resize', () => { resize(); init(); });
})();


/* ── Password Toggle ───────────────────────────────────────── */
(function () {
    const toggleBtn  = document.getElementById('togglePw');
    const pwInput    = document.getElementById('password');
    const toggleIcon = document.getElementById('toggleIcon');

    if (!toggleBtn) return;

    toggleBtn.addEventListener('click', () => {
        const isHidden = pwInput.type === 'password';
        pwInput.type   = isHidden ? 'text' : 'password';
        toggleIcon.className = isHidden
            ? 'fas fa-eye-slash'
            : 'fas fa-eye';
    });
})();


/* ── Client-Side Validation ────────────────────────────────── */
(function () {
    const form        = document.getElementById('loginForm');
    const loginBtn    = document.getElementById('loginBtn');
    const emailInput  = document.getElementById('email');
    const pwInput     = document.getElementById('password');
    const emailError  = document.getElementById('emailError');
    const pwError     = document.getElementById('passwordError');
    const emailGroup  = document.getElementById('emailGroup');
    const pwGroup     = document.getElementById('passwordGroup');

    if (!form) return;

    function validateEmail(val) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val.trim());
    }

    function setError(group, errorEl, msg) {
        group.classList.add('has-error');
        errorEl.textContent = msg;
        const input = group.querySelector('input');
        if (input) {
            input.style.borderColor = 'var(--error)';
            input.style.boxShadow   = '0 0 0 3px rgba(255,92,92,0.18)';
        }
    }

    function clearError(group, errorEl) {
        group.classList.remove('has-error');
        errorEl.textContent = '';
        const input = group.querySelector('input');
        if (input) {
            input.style.borderColor = '';
            input.style.boxShadow   = '';
        }
    }

    // Live clear on input
    emailInput.addEventListener('input', () => clearError(emailGroup, emailError));
    pwInput.addEventListener('input',    () => clearError(pwGroup, pwError));

    form.addEventListener('submit', function (e) {
        let valid = true;

        const emailVal = emailInput.value.trim();
        const pwVal    = pwInput.value;

        if (!emailVal) {
            setError(emailGroup, emailError, 'Email address is required.');
            valid = false;
        } else if (!validateEmail(emailVal)) {
            setError(emailGroup, emailError, 'Please enter a valid email address.');
            valid = false;
        } else {
            clearError(emailGroup, emailError);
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

        // Show loading state
        loginBtn.classList.add('loading');
        loginBtn.disabled = true;
    });
})();


/* ── Input Float Animation (Label lift on focus) ───────────── */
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