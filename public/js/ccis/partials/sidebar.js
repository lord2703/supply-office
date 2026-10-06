// CCIS sidebar on phones and tablets.

document.addEventListener('DOMContentLoaded', function() {
    const toggle  = document.getElementById('ccisToggle');
    const sidebar = document.getElementById('ccisSidebar');
    const overlay = document.getElementById('ccisSidebarOverlay');

    // Opens the sidebar.
    function openSidebar() {
        sidebar?.classList.add('open');
        overlay?.classList.add('show');
        document.body.classList.add('ccis-sidebar-locked');
    }

    // Closes the sidebar.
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

    // Close on backdrop click
    overlay?.addEventListener('click', closeSidebar);

    // Close on a click outside the sidebar
    document.addEventListener('click', e => {
        if (sidebar && toggle && !sidebar.contains(e.target) && !toggle.contains(e.target))
            closeSidebar();
    });

    // Close with the Escape key
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeSidebar();
    });

    // Reset on desktop width
    window.addEventListener('resize', () => {
        if (window.innerWidth > 768) closeSidebar();
    });
});