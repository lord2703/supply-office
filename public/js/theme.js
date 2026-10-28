// Light and dark look. Loaded in the page head so the saved look applies before the page shows.
(function () {
    const root = document.documentElement;
    const KEY = 'supply-office-theme';
    const systemDark = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    // Colors written directly on page elements, with their dark versions (by kind, then "r,g,b,a").
    const INLINE_COLORS = {"bg":{"15,23,42,1":"var(--dk-strong)","17,17,17,1":"var(--dk-strong)","30,41,59,1":"var(--dk-strong)","34,29,21,1":"var(--dk-strong)","37,99,235,1":"#1B2A49","59,130,246,1":"#192B49","100,116,139,1":"#7B8CA3","107,114,128,1":"#848B9A","110,103,89,1":"#9A9283","156,163,175,1":"#616873","187,247,208,1":"#0B341E","190,221,204,1":"#053422","203,213,225,1":"var(--dk-line)","220,252,231,1":"#0A341F","226,232,240,1":"var(--dk-line)","229,231,235,1":"var(--dk-line)","234,243,228,1":"#233019","237,246,241,1":"var(--dk-page)","239,68,68,1":"#451E1C","240,201,174,1":"#412209","240,235,225,1":"var(--dk-page)","240,253,244,1":"#1A3123","241,245,249,1":"var(--dk-page)","243,244,246,1":"var(--dk-page)","244,240,232,1":"var(--dk-page)","245,158,11,1":"#3E2503","245,197,24,1":"#372A00","248,249,252,1":"var(--dk-raised)","248,250,252,1":"var(--dk-raised)","249,115,22,1":"#43210E","250,251,252,1":"var(--dk-raised)","252,165,165,1":"#451E1F","252,211,77,1":"#362A00","253,230,138,1":"#342B00","253,241,234,1":"#3A2619","254,202,202,1":"#451E20","254,215,170,1":"#3E2502","254,226,226,1":"#421F21","254,242,242,1":"#3B2425","254,243,199,1":"#342B00","255,247,237,1":"#372815","255,251,235,1":"#322B10","255,255,255,1":"var(--dk-card)","0,0,0,0.12":"rgba(255, 255, 255, 0.15)","0,0,0,0.18":"rgba(255, 255, 255, 0.225)","0,0,0,0.25":"rgba(255, 255, 255, 0.3)","15,23,42,0.18":"rgba(255, 255, 255, 0.225)","15,23,42,0.25":"rgba(255, 255, 255, 0.3)","15,23,42,0.45":"rgba(0, 0, 0, 0.6)","255,255,255,0.5":"color-mix(in srgb, var(--dk-card) 50%, transparent)","80,55,30,0.1":"rgba(255, 255, 255, 0.125)"},"text":{"15,23,42,1":"var(--dk-text)","17,17,17,1":"var(--dk-text)","20,83,45,1":"#91CFA2","21,128,61,1":"#77D68E","22,163,74,1":"#5BCD77","29,78,216,1":"#9EBDFD","30,41,59,1":"var(--dk-text)","30,58,15,1":"#A8CA99","31,107,69,1":"#88D1A5","34,29,21,1":"var(--dk-text)","34,197,94,1":"#5ACD78","37,99,235,1":"#9DBEFD","51,65,85,1":"var(--dk-text-2)","55,65,81,1":"var(--dk-text-2)","59,130,246,1":"#84B2FD","67,20,7,1":"#EAAD9C","71,85,105,1":"var(--dk-text-2)","85,85,85,1":"var(--dk-text-2)","87,82,74,1":"var(--dk-text-2)","100,116,139,1":"var(--dk-muted)","107,114,128,1":"var(--dk-muted)","110,103,89,1":"var(--dk-muted)","124,45,18,1":"#FEA386","153,27,27,1":"#FEA197","154,63,20,1":"#FCA582","156,163,175,1":"var(--dk-faint)","180,83,9,1":"#FA9257","184,79,30,1":"#FE8E61","184,81,31,1":"#FD8F60","194,65,12,1":"#FB906E","203,213,225,1":"var(--dk-faint)","217,98,43,1":"#FE8E60","217,119,6,1":"#F9953A","220,38,38,1":"#FD8C80","239,68,68,1":"#FD8C83","249,115,22,1":"#FC9157","0,0,0,0.12":"color-mix(in srgb, var(--dk-text) 12%, transparent)","0,0,0,0.18":"color-mix(in srgb, var(--dk-text) 18%, transparent)","0,0,0,0.5":"color-mix(in srgb, var(--dk-text) 50%, transparent)","0,0,0,0.55":"color-mix(in srgb, var(--dk-text) 55%, transparent)","0,0,0,0.6":"color-mix(in srgb, var(--dk-text) 60%, transparent)","0,0,0,0.25":"color-mix(in srgb, var(--dk-text) 25%, transparent)","124,109,196,0.85":"rgba(176, 162, 254, 0.85)","15,23,42,0.18":"color-mix(in srgb, var(--dk-text) 18%, transparent)","15,23,42,0.25":"color-mix(in srgb, var(--dk-text) 25%, transparent)","15,23,42,0.45":"color-mix(in srgb, var(--dk-text) 45%, transparent)","217,98,43,0.4":"rgba(254, 142, 96, 0.4)","217,119,6,0.85":"rgba(249, 149, 58, 0.85)","217,98,43,0.08":"rgba(254, 142, 96, 0.08)","217,98,43,0.85":"rgba(254, 142, 96, 0.85)","217,98,43,0.12":"rgba(254, 142, 96, 0.12)","22,163,74,0.3":"rgba(91, 205, 119, 0.3)","220,38,38,0.85":"rgba(253, 140, 128, 0.85)","37,99,235,0.35":"rgba(157, 190, 253, 0.35)","46,140,93,0.85":"rgba(109, 199, 149, 0.85)","46,140,93,0.12":"rgba(109, 199, 149, 0.12)","80,55,30,0.1":"color-mix(in srgb, var(--dk-text-2) 10%, transparent)"},"border":{"15,23,42,1":"var(--dk-border-strong)","17,17,17,1":"var(--dk-border-strong)","30,41,59,1":"var(--dk-border-strong)","34,29,21,1":"var(--dk-border-strong)","51,65,85,1":"var(--dk-border-strong)","55,65,81,1":"var(--dk-border-strong)","71,85,105,1":"var(--dk-border-strong)","85,85,85,1":"var(--dk-border-strong)","87,82,74,1":"var(--dk-border-strong)","100,116,139,1":"var(--dk-border-strong)","107,114,128,1":"var(--dk-border-strong)","110,103,89,1":"var(--dk-border-strong)","156,163,175,1":"var(--dk-border-strong)","169,209,142,1":"#465E34","187,247,208,1":"#3A5F48","190,221,204,1":"#485A50","203,213,225,1":"var(--dk-border)","220,252,231,1":"#485B4E","226,232,240,1":"var(--dk-border)","229,231,235,1":"var(--dk-border)","234,243,228,1":"#52574E","237,246,241,1":"var(--dk-border)","240,201,174,1":"#675040","240,235,225,1":"var(--dk-border)","240,253,244,1":"#505752","241,245,249,1":"var(--dk-border)","243,244,246,1":"var(--dk-border)","244,240,232,1":"var(--dk-border)","245,197,24,1":"#685309","248,249,252,1":"var(--dk-border)","248,250,252,1":"var(--dk-border)","250,251,252,1":"var(--dk-border)","252,165,165,1":"#784445","252,211,77,1":"#67530D","253,230,138,1":"#635517","253,241,234,1":"#5B5450","254,202,202,1":"#6B4C4C","254,215,170,1":"#675135","254,226,226,1":"#615151","254,242,242,1":"var(--dk-border)","254,243,199,1":"#5C553B","255,247,237,1":"#59544F","255,251,235,1":"#58554C","255,255,255,1":"var(--dk-border)","0,0,0,0.12":"rgba(255, 255, 255, 0.152)","0,0,0,0.18":"rgba(255, 255, 255, 0.218)","0,0,0,0.5":"rgba(255, 255, 255, 0.25)","0,0,0,0.55":"rgba(255, 255, 255, 0.25)","0,0,0,0.6":"rgba(255, 255, 255, 0.25)","0,0,0,0.25":"rgba(255, 255, 255, 0.25)","15,23,42,0.18":"rgba(255, 255, 255, 0.218)","15,23,42,0.25":"rgba(255, 255, 255, 0.25)","15,23,42,0.45":"rgba(255, 255, 255, 0.25)","80,55,30,0.1":"rgba(255, 255, 255, 0.13)"},"shadow":{"187,247,208,1":"rgba(72, 146, 103, 0.35)","190,221,204,1":"rgba(64, 147, 109, 0.35)","203,213,225,1":"rgba(255, 255, 255, 0.08)","220,252,231,1":"rgba(71, 146, 104, 0.35)","234,243,228,1":"rgba(105, 141, 76, 0.35)","240,201,174,1":"rgba(173, 112, 65, 0.35)","240,253,244,1":"rgba(72, 146, 102, 0.35)","252,211,77,1":"rgba(153, 125, 26, 0.35)","253,230,138,1":"rgba(149, 127, 26, 0.35)","253,241,234,1":"rgba(175, 110, 69, 0.35)","254,202,202,1":"rgba(180, 102, 105, 0.35)","254,215,170,1":"rgba(166, 117, 54, 0.35)","254,226,226,1":"rgba(180, 102, 106, 0.35)","254,243,199,1":"rgba(146, 128, 49, 0.35)","255,247,237,1":"rgba(164, 118, 53, 0.35)","255,251,235,1":"rgba(147, 127, 49, 0.35)","15,23,42,0.18":"rgba(0, 0, 0, 0.55)","15,23,42,0.25":"rgba(0, 0, 0, 0.55)","15,23,42,0.45":"rgba(0, 0, 0, 0.55)","80,55,30,0.1":"rgba(0, 0, 0, 0.4)"}};

    // Gets the look the user picked, if any.
    function savedTheme() {
        try {
            const value = localStorage.getItem(KEY);
            return value === 'dark' || value === 'light' ? value : null;
        } catch {
            return null;
        }
    }

    // Gets the look to use: the user's pick, or the device setting.
    function preferredTheme() {
        return savedTheme() || (systemDark && systemDark.matches ? 'dark' : 'light');
    }

    const isDark = () => root.dataset.theme === 'dark';

    // Inline colors

    const changed = new WeakMap();

    // Gets which kind of color a style property holds.
    function colorKind(prop) {
        if (prop.startsWith('background')) return 'bg';
        if (prop === 'color' || prop === 'fill' || prop === 'stroke') return 'text';
        if (prop.startsWith('border') || prop.startsWith('outline')) return 'border';
        if (prop === 'box-shadow' || prop === 'text-shadow') return 'shadow';
        return null;
    }

    // Turns "rgba(15, 23, 42, 0.45)" into "15,23,42,0.45".
    function colorKey(color) {
        const n = color.match(/[\d.]+/g) || [];
        return [n[0], n[1], n[2], n[3] === undefined ? 1 : +n[3]].join(',');
    }

    // Switches an element's inline colors to their dark versions.
    function darkenInline(el) {
        const style = el.style;
        if (!style || !style.length) return;
        let record = changed.get(el);
        for (let i = 0; i < style.length; i++) {
            const prop = style[i];
            const table = INLINE_COLORS[colorKind(prop)];
            if (!table) continue;
            const value = style.getPropertyValue(prop);
            if (record && record[prop] && record[prop][1] === value) continue;
            const dark = value.replace(/rgba?\([^)]*\)/g, (c) => table[colorKey(c)] || c);
            if (dark === value) continue;
            style.setProperty(prop, dark, style.getPropertyPriority(prop));
            record = record || {};
            record[prop] = [value, style.getPropertyValue(prop)];
            changed.set(el, record);
        }
    }

    // Puts an element's inline colors back to the light versions.
    function restoreInline(el) {
        const record = changed.get(el);
        if (!record) return;
        for (const prop in record) {
            const [light, dark] = record[prop];
            if (el.style.getPropertyValue(prop) === dark) el.style.setProperty(prop, light, el.style.getPropertyPriority(prop));
        }
        changed.delete(el);
    }

    new MutationObserver((records) => {
        if (!isDark()) return;
        for (const r of records) {
            if (r.type === 'attributes') {
                darkenInline(r.target);
                continue;
            }
            r.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) return;
                darkenInline(node);
                node.querySelectorAll('[style]').forEach(darkenInline);
            });
        }
    }).observe(root, { subtree: true, childList: true, attributes: true, attributeFilter: ['style'] });

    // Charts

    // Checks if a chart color is white (used for the lines between pie slices and around points).
    const isWhite = (c) => typeof c === 'string' && /^(#fff|#ffffff|white|rgba?\(255, ?255, ?255(, ?1)?\))$/i.test(c.trim());

    // Sets a chart's grid, label and edge colors for the current look.
    function themeChart(chart) {
        const dark = isDark();
        const css = getComputedStyle(root);
        const text = css.getPropertyValue('--dk-muted').trim() || '#A89F93';
        const card = css.getPropertyValue('--dk-card').trim() || '#1F1C18';
        const o = chart.options;
        const light = chart.$lightColors || (chart.$lightColors = {
            scales: {},
            legend: o.plugins && o.plugins.legend && o.plugins.legend.labels ? o.plugins.legend.labels.color : undefined,
            sets: chart.data.datasets.map((d) => [d.borderColor, d.pointBorderColor]),
        });

        Object.entries(o.scales || {}).forEach(([id, s]) => {
            const l = light.scales[id] || (light.scales[id] = {
                grid: s.grid && s.grid.color, ticks: s.ticks && s.ticks.color,
                angle: s.angleLines && s.angleLines.color, points: s.pointLabels && s.pointLabels.color,
            });
            if (s.grid) s.grid.color = dark ? 'rgba(255, 255, 255, 0.07)' : l.grid;
            if (s.ticks) s.ticks.color = dark ? text : l.ticks;
            if (s.angleLines) s.angleLines.color = dark ? 'rgba(255, 255, 255, 0.07)' : l.angle;
            if (s.pointLabels) s.pointLabels.color = dark ? text : l.points;
        });
        if (o.plugins && o.plugins.legend && o.plugins.legend.labels) {
            o.plugins.legend.labels.color = dark ? text : light.legend;
        }
        chart.data.datasets.forEach((d, i) => {
            const [border, point] = light.sets[i] || [];
            if (isWhite(border)) d.borderColor = dark ? card : border;
            if (isWhite(point)) d.pointBorderColor = dark ? card : point;
        });
    }

    // Updates every chart on the page.
    function themeCharts() {
        if (!window.Chart || !window.Chart.instances) return;
        Object.values(window.Chart.instances).forEach((chart) => {
            themeChart(chart);
            chart.update('none');
        });
    }

    // Lets new charts start in the current look.
    function watchCharts() {
        if (!window.Chart || window.Chart.$themeReady) return;
        window.Chart.$themeReady = true;
        window.Chart.register({ id: 'appTheme', afterInit: themeChart });
        themeCharts();
    }

    // Switching

    let switchTimer;

    // Updates the switch buttons' labels.
    function updateButtons() {
        const label = isDark() ? 'Switch to light mode' : 'Switch to dark mode';
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            btn.title = label;
            btn.setAttribute('aria-label', label);
            btn.setAttribute('aria-pressed', isDark() ? 'true' : 'false');
        });
    }

    // Applies a look to the page.
    function applyTheme(theme, animate) {
        if (theme === root.dataset.theme && !animate) return;
        if (animate) {
            root.classList.add('theme-switching');
            clearTimeout(switchTimer);
            switchTimer = setTimeout(() => root.classList.remove('theme-switching'), 400);
        }
        root.dataset.theme = theme;
        document.querySelectorAll('[style]').forEach(theme === 'dark' ? darkenInline : restoreInline);
        updateButtons();
        themeCharts();
    }

    applyTheme(preferredTheme(), false);

    document.addEventListener('click', (e) => {
        if (!e.target.closest || !e.target.closest('[data-theme-toggle]')) return;
        const next = isDark() ? 'light' : 'dark';
        try {
            localStorage.setItem(KEY, next);
        } catch {}
        applyTheme(next, true);
    });

    // Keeps other open tabs and the device setting in step.
    window.addEventListener('storage', (e) => {
        if (e.key === KEY) applyTheme(preferredTheme(), true);
    });
    if (systemDark && systemDark.addEventListener) {
        systemDark.addEventListener('change', () => {
            if (!savedTheme()) applyTheme(preferredTheme(), true);
        });
    }
    window.addEventListener('pageshow', () => applyTheme(preferredTheme(), false));
    document.addEventListener('prerenderingchange', () => applyTheme(preferredTheme(), false));

    document.addEventListener('DOMContentLoaded', () => {
        updateButtons();
        watchCharts();
    });
    window.addEventListener('load', watchCharts);
})();
