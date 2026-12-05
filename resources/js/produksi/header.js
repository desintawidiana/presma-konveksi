// Dropdown header Produksi. Diekspos ke window karena tombol Blade memakai onclick.
(function () {
    const closeMenus = (except = null) => {
        document.querySelectorAll('.prod-header-dropdown').forEach(menu => {
            if (menu !== except) menu.classList.add('hidden');
        });
    };

    window.toggleProduksiMenu = function (id) {
        const target = document.getElementById(id);
        if (!target) return;
        const willOpen = target.classList.contains('hidden');
        closeMenus(target);
        target.classList.toggle('hidden', !willOpen);
        const trigger = document.querySelector(`[onclick*="${id}"]`);
        trigger?.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    };

    document.addEventListener('click', event => {
        if (!event.target.closest('.produksi-header')) closeMenus();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeMenus();
    });
})();
