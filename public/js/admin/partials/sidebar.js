/* Admin sidebar: opens and closes the mobile drawer. The toggle button is in
   the topbar, so this runs after DOMContentLoaded. */

document.addEventListener('DOMContentLoaded', function() {

    const toggle  = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    function openSidebar() {
        sidebar?.classList.add('open');
        overlay?.classList.add('show');
        document.body.classList.add('sidebar-locked');
    }

    function closeSidebar() {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('show');
        document.body.classList.remove('sidebar-locked');
    }

    toggle?.addEventListener('click', (e) => {
        e.stopPropagation();
        if (sidebar?.classList.contains('open')) closeSidebar();
        else openSidebar();
    });

    // Tapping the dimmed backdrop closes the drawer
    overlay?.addEventListener('click', closeSidebar);

    // Clicking anywhere outside the sidebar/toggle closes it
    document.addEventListener('click', e => {
        if (sidebar && toggle && !sidebar.contains(e.target) && !toggle.contains(e.target))
            closeSidebar();
    });

    // Escape key closes it too (keyboard accessibility)
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeSidebar();
    });

    // Reset the drawer when the window is resized to desktop width.
    window.addEventListener('resize', () => {
        if (window.innerWidth > 768) closeSidebar();
    });

});