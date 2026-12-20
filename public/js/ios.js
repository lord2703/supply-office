// Shared behavior of both portals: page title in the top bar, bottom tabs, and tables that turn into lists.
(function () {
    const root = document.documentElement;

    // Column names that become the heading of a list row, best match first
    const PRIMARY = ['item', 'item name', 'item / description', 'activity name', 'username', 'action'];
    const STATUS  = ['status', 'result', 'type'];
    const WIDE    = ['progress', 'details', 'remarks', 'supply office remarks', 'purpose', 'email'];

    // Adds or removes a class only when needed, so the page observer below settles.
    function mark(el, name, on) {
        if (el.classList.contains(name) !== on) el.classList.toggle(name, on);
    }

    // Finds the first of the given names among the column names.
    function findColumn(names, keys, except) {
        for (const name of names) {
            const i = keys.indexOf(name);
            if (i !== -1 && i !== except) return i;
        }
        return -1;
    }

    // Labels a table's cells and shows it as a list when its columns do not fit.
    function layoutTable(wrapper) {
        const table = wrapper.querySelector('table');
        if (!table || !table.tHead || !wrapper.clientWidth) return;

        const heads   = [...table.tHead.rows[0].cells].map((th) => th.textContent.trim());
        const keys    = heads.map((h) => h.toLowerCase());
        const actions = /^actions?$/.test(keys[keys.length - 1]) ? keys.length - 1 : -1;
        const primary = findColumn(PRIMARY, keys, actions);
        const status  = findColumn(STATUS, keys, -1);

        // Measured as a table first: on smaller screens one that would scroll sideways becomes a list too
        const width = wrapper.clientWidth;
        const was   = wrapper.classList.contains('as-list');
        let list    = width < (heads.length >= 7 ? 820 : 600);
        if (!list && width < 900) {
            wrapper.classList.remove('as-list');
            list = wrapper.scrollWidth > width + 2;
            if (was) wrapper.classList.add('as-list');
        }
        mark(wrapper, 'as-list', list);

        for (const row of table.tBodies[0] ? table.tBodies[0].rows : []) {
            if (row.cells.length !== heads.length) continue;
            [...row.cells].forEach((cell, i) => {
                if (cell.dataset.label !== heads[i]) cell.dataset.label = heads[i];
                mark(cell, 'is-primary', i === primary);
                mark(cell, 'is-status', i === status);
                mark(cell, 'is-actions', i === actions);
                mark(cell, 'is-index', keys[i] === '#');
                mark(cell, 'is-wide', WIDE.includes(keys[i]));
                mark(cell, 'is-blank', i !== primary && ['', '—'].includes(cell.textContent.trim()) && !cell.querySelector('button, a, input'));
            });
        }
    }

    // Sets up the page.
    function start() {
        const body = document.querySelector('.page-body, .ccis-page-body');
        if (!body) return;

        // Tables
        const WRAPPERS = '.table-wrapper, .ccis-table-wrapper';
        const seen     = new WeakSet();
        const sizes    = new ResizeObserver((entries) => entries.forEach((e) => layoutTable(e.target)));
        const layoutAll = () => body.querySelectorAll(WRAPPERS).forEach((wrapper) => {
            if (!seen.has(wrapper)) {
                seen.add(wrapper);
                sizes.observe(wrapper);
            }
            layoutTable(wrapper);
        });
        layoutAll();

        // Live updates replace rows and their classes, so label them again before the page is drawn
        const changes = new MutationObserver((records) => {
            if (!records.some((r) => r.target.closest && r.target.closest(WRAPPERS))) return;
            layoutAll();
            changes.takeRecords();
        });
        changes.observe(body, { subtree: true, childList: true, attributes: true, attributeFilter: ['class', 'data-label'] });

        // The page title moves into the top bar once the large one scrolls away
        const title = document.querySelector('.ios-title');
        if (title) {
            new IntersectionObserver(([e]) => root.classList.toggle('ios-scrolled', !e.isIntersecting), { rootMargin: '-56px 0px 0px' })
                .observe(title);
        }

        // Keeps the chosen tab in view on narrow screens
        const tabs = document.querySelector('.procurement-tabs');
        const tab  = tabs && tabs.querySelector('.active');
        if (tab) tabs.scrollLeft = tab.offsetLeft - tabs.offsetLeft - (tabs.clientWidth - tab.offsetWidth) / 2;

        // "More" opens the full menu
        document.querySelector('[data-ios-more]')?.addEventListener('click', (e) => {
            e.stopPropagation();
            document.getElementById('sidebarToggle')?.click();
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
