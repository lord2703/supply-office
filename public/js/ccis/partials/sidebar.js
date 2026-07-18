/* public/js/ccis/partials/sidebar.js — sidebar open/close toggle
   Split out of topbar.js so the sidebar owns its own behavior.
   Note: the toggle *button* (#ccisToggle) lives in the topbar's
   markup, not the sidebar's — wrapping in DOMContentLoaded means
   this works correctly regardless of which partial's HTML the
   browser has parsed first.

   FIX: added a dimmed backdrop (#ccisSidebarOverlay), body-scroll
   lock while the drawer is open, Escape-to-close, and a reset if the
   window is resized back up to desktop width while "open" — matching
   what the admin-side drawer already needed. */

document.addEventListener('DOMContentLoaded', function() {

    const toggle  = document.getElementById('ccisToggle');
    const sidebar = document.getElementById('ccisSidebar');
    const overlay = document.getElementById('ccisSidebarOverlay');

    function openSidebar() {
        sidebar?.classList.add('open');
        overlay?.classList.add('show');
        document.body.classList.add('ccis-sidebar-locked');
    }

    function closeSidebar() {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('show');
        document.body.classList.remove('ccis-sidebar-locked');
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

    // Reset state if resized back up to desktop width while open
    window.addEventListener('resize', () => {
        if (window.innerWidth > 768) closeSidebar();
    });

});