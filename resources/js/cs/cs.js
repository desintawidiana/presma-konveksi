import './api.js';
import './dashboard.js';
import './customer.js';
import './order.js';
import './order-detail.js';
import './work-order.js';
import './invoice-pembayaran.js';
import './notification.js';
import './profile.js';

// Navigasi CS: desktop collapse dan mobile off-canvas, mengikuti pola Owner.
document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.getElementById('cs-sidebar');
  const shell = document.querySelector('.cs-shell');
  const header = document.querySelector('.cs-header');
  const mobileToggle = document.getElementById('cs-menu-toggle');
  const collapseToggle = document.getElementById('cs-sidebar-toggle');
  const backdrop = document.getElementById('cs-backdrop');
  const mobile = window.matchMedia('(max-width: 900px)');
  const storageKey = 'presma-cs-sidebar-collapsed';

  if (sidebar) {
    const setCollapsed = (collapsed) => {
      sidebar.classList.toggle('collapsed', collapsed);
      document.body.classList.toggle('sidebar-collapsed', collapsed);
      collapseToggle?.setAttribute('aria-expanded', String(!collapsed));
      const icon = collapseToggle?.querySelector('.material-symbols-outlined');
      if (icon) icon.textContent = collapsed ? 'chevron_right' : 'chevron_left';
      if (collapseToggle) {
        collapseToggle.title = collapsed ? 'Buka sidebar' : 'Ciutkan sidebar';
        collapseToggle.setAttribute('aria-label', collapseToggle.title);
      }
    };

    const closeMobile = () => {
      sidebar.classList.remove('mobile-open');
      document.body.classList.remove('cs-mobile-menu-open');
      backdrop?.setAttribute('hidden', '');
      mobileToggle?.setAttribute('aria-expanded', 'false');
    };
    const openMobile = () => {
      sidebar.classList.add('mobile-open');
      // Drawer mobile selalu full-label, tidak mewarisi mode collapse desktop.
      sidebar.classList.remove('collapsed');
      document.body.classList.remove('sidebar-collapsed');
      document.body.classList.add('cs-mobile-menu-open');
      backdrop?.removeAttribute('hidden');
      mobileToggle?.setAttribute('aria-expanded', 'true');
    };

    const initialize = () => {
      if (mobile.matches) {
        closeMobile();
        sidebar.classList.remove('collapsed');
        document.body.classList.remove('sidebar-collapsed');
      } else {
        closeMobile();
        setCollapsed(localStorage.getItem(storageKey) === '1');
      }
    };
    initialize();
    mobile.addEventListener('change', initialize);

    mobileToggle?.addEventListener('click', (event) => {
      event.preventDefault();
      if (!mobile.matches) return;
      sidebar.classList.contains('mobile-open') ? closeMobile() : openMobile();
    });
    collapseToggle?.addEventListener('click', (event) => {
      event.preventDefault();
      if (mobile.matches) {
        closeMobile();
      } else {
        const collapsed = !sidebar.classList.contains('collapsed');
        localStorage.setItem(storageKey, collapsed ? '1' : '0');
        setCollapsed(collapsed);
      }
    });
    backdrop?.addEventListener('click', closeMobile);
    sidebar.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
      if (mobile.matches) closeMobile();
    }));
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') closeMobile();
    });
  }

  // Dropdown header CS.
  const dropdownPairs = [
    ['cs-notification-toggle', 'cs-notification-menu'],
    ['cs-profile-toggle', 'cs-profile-menu'],
  ];
  const closeDropdowns = () => {
    dropdownPairs.forEach(([buttonId, menuId]) => {
      document.getElementById(menuId)?.classList.add('hidden');
      document.getElementById(buttonId)?.setAttribute('aria-expanded', 'false');
    });
  };
  dropdownPairs.forEach(([buttonId, menuId]) => {
    const button = document.getElementById(buttonId);
    const menu = document.getElementById(menuId);
    button?.addEventListener('click', (event) => {
      event.preventDefault();
      event.stopPropagation();
      const shouldOpen = menu?.classList.contains('hidden') ?? false;
      closeDropdowns();
      if (shouldOpen) {
        menu?.classList.remove('hidden');
        button.setAttribute('aria-expanded', 'true');
      }
    });
    menu?.addEventListener('click', (event) => event.stopPropagation());
  });
  document.addEventListener('click', closeDropdowns);
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeDropdowns();
  });
});
