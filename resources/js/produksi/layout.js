document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('produksi-sidebar');
    const toggle = document.getElementById('produksi-sidebar-toggle');
    const mobileToggle = document.getElementById('produksi-mobile-menu');
    const backdrop = document.getElementById('produksi-sidebar-backdrop');
    const shell = document.querySelector('.produksi-shell');
    const header = document.querySelector('.produksi-header');
    const mobile = window.matchMedia('(max-width: 760px)');
    let collapsed = localStorage.getItem('presma-produksi-sidebar-collapsed') === '1';

    const closeMobile = () => {
        sidebar?.classList.remove('mobile-open');
        backdrop?.classList.remove('is-visible');
        mobileToggle?.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('produksi-menu-open');
    };
    const openMobile = () => {
        sidebar?.classList.add('mobile-open');
        backdrop?.classList.add('is-visible');
        mobileToggle?.setAttribute('aria-expanded', 'true');
        document.body.classList.add('produksi-menu-open');
    };
    const applyDesktop = () => {
        sidebar?.classList.toggle('is-collapsed', collapsed);
        shell?.classList.toggle('sidebar-is-collapsed', collapsed);
        if (sidebar) sidebar.style.width = collapsed ? '76px' : '260px';
        if (shell) {
            shell.style.marginLeft = collapsed ? '76px' : '260px';
            shell.style.width = collapsed ? 'calc(100% - 76px)' : 'calc(100% - 260px)';
        }
        if (header) header.style.left = collapsed ? '76px' : '260px';
        const arrow = document.getElementById('produksi-sidebar-arrow');
        if (arrow) arrow.textContent = collapsed ? 'chevron_right' : 'chevron_left';
    };
    const syncLayout = () => {
        if (mobile.matches) {
            sidebar?.classList.remove('is-collapsed');
            shell?.classList.remove('sidebar-is-collapsed');
            if (sidebar) sidebar.style.width = '';
            if (shell) { shell.style.marginLeft = '0'; shell.style.width = '100%'; }
            if (header) header.style.left = '0';
            closeMobile();
        } else {
            closeMobile();
            applyDesktop();
        }
    };
    toggle?.addEventListener('click', () => {
        if (mobile.matches) return;
        collapsed = !collapsed;
        localStorage.setItem('presma-produksi-sidebar-collapsed', collapsed ? '1' : '0');
        applyDesktop();
    });
    mobileToggle?.addEventListener('click', () => sidebar?.classList.contains('mobile-open') ? closeMobile() : openMobile());
    backdrop?.addEventListener('click', closeMobile);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeMobile(); });
    sidebar?.querySelectorAll('a').forEach(link => link.addEventListener('click', () => { if (mobile.matches) closeMobile(); }));
    mobile.addEventListener?.('change', syncLayout);
    syncLayout();

    // Tabel desktop tetap utuh; pada layar kecil setiap baris berubah menjadi kartu.
    const prepareResponsiveTables = (scope = document) => {
        scope.querySelectorAll('.produksi-table').forEach(table => {
            const headers = [...table.querySelectorAll('thead th')].map(th => th.textContent.trim());
            table.querySelectorAll('tbody tr').forEach(row => {
                [...row.children].forEach((cell, index) => {
                    if (cell.tagName === 'TD' && !cell.hasAttribute('colspan') && headers[index]) {
                        cell.dataset.label = headers[index];
                    }
                });
            });
        });
    };
    prepareResponsiveTables();
    document.querySelectorAll('.produksi-table tbody').forEach(body => {
        new MutationObserver(() => prepareResponsiveTables(body.closest('.produksi-table-wrap') || document)).observe(body, { childList: true, subtree: true });
    });

    document.addEventListener('click', event => {
        if (!event.target.closest('.produksi-header')) {
            document.querySelectorAll('.prod-header-dropdown').forEach(menu => menu.classList.add('hidden'));
        }
    });
});
