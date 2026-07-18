/* public/js/ccis/partials/sidebar.js — sidebar open/close toggle
   Split out of topbar.js so the sidebar owns its own behavior.
   Note: the toggle *button* (#ccisToggle) lives in the topbar's
   markup, not the sidebar's — wrapping in DOMContentLoaded means
   this works correctly regardless of which partial's HTML the
   browser has parsed first. */

document.addEventListener('DOMContentLoaded', function() {

    const toggle  = document.getElementById('ccisToggle');
    const sidebar = document.getElementById('ccisSidebar');

    toggle?.addEventListener('click', () => sidebar?.classList.toggle('open'));

    document.addEventListener('click', e => {
        if (sidebar && toggle && !sidebar.contains(e.target) && !toggle.contains(e.target))
            sidebar.classList.remove('open');
    });

}); 