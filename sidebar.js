document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');
    const sidebarOpenBtn = document.getElementById('sidebarOpenBtn');
    const content = document.getElementById('content');

    // Fermer le sidebar
    if (sidebarCloseBtn) {
        sidebarCloseBtn.addEventListener('click', function() {
            sidebar.classList.add('collapsed');
            content.classList.add('expanded'); // pour mobile si nécessaire
            sidebarOpenBtn.style.display = 'block';
        });
    }

    // Ouvrir le sidebar
    if (sidebarOpenBtn) {
        sidebarOpenBtn.addEventListener('click', function() {
            sidebar.classList.remove('collapsed');
            content.classList.remove('expanded');
            sidebarOpenBtn.style.display = 'none';
        });
    }
});
