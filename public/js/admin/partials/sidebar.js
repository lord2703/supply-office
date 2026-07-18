/* public/js/admin/partials/sidebar.js — sidebar open/close toggle
   Split out of topbar.js so the sidebar owns its own behavior.
   Note: the toggle *button* (#sidebarToggle) lives in the topbar's
   markup, not the sidebar's — wrapping in DOMContentLoaded means
   this works correctly regardless of which partial's HTML the
   browser has parsed first.

   FIX (mobile responsiveness bug): this file previously looked for
   #ccisToggle / #ccisSidebar, which don't exist in the admin markup
   (the admin partial uses #sidebarToggle / #sidebar). Because of that
   mismatch, tapping the hamburger button on mobile did nothing at all
   — the sidebar could never be opened on phones/small tablets. Fixed
   below, and a dimmed backdrop + body-scroll lock were added so the
   mobile drawer behaves like a proper off-canvas menu. */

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

    // If the viewport is resized back up to desktop width while the
    // drawer is open, reset state so it doesn't stay "open" (and the
    // body doesn't stay scroll-locked) once it's no longer an overlay.
    window.addEventListener('resize', () => {
        if (window.innerWidth > 768) closeSidebar();
    });

});