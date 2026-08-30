const btnMenu = document.getElementById('btnMenuMobile');
const sidebar = document.getElementById('sidebar');

if (btnMenu && sidebar) {
    btnMenu.addEventListener('click', () => sidebar.classList.toggle('ouverte'));
    document.addEventListener('click', (e) => {
        if (window.innerWidth > 900) return;
        if (!sidebar.contains(e.target) && !btnMenu.contains(e.target)) {
            sidebar.classList.remove('ouverte');
        }
    });
}
