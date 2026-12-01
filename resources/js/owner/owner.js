document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.getElementById('owner-sidebar');
  const toggle = document.getElementById('owner-sidebar-toggle');
  const menu = document.getElementById('owner-mobile-menu');
  const shell = document.querySelector('.owner-shell');
  const header = document.querySelector('.owner-header');
  const mobile = window.matchMedia('(max-width: 760px)');
  const key = 'presma-owner-sidebar-collapsed';

  const setCollapsed = (value) => {
      sidebar?.classList.toggle('is-collapsed', value);
      shell?.classList.toggle('sidebar-collapsed', value);
      header?.classList.toggle('sidebar-collapsed', value);

      const arrow = document.getElementById('owner-sidebar-arrow');
      if (arrow) {
          arrow.textContent = value ? 'chevron_right' : 'chevron_left';
      }
  };

  const setMobileMenu = (open) => {
      sidebar?.classList.toggle('mobile-open', open);
      sidebar?.classList.toggle('is-collapsed', !open);
      shell?.classList.toggle('sidebar-collapsed', !open);
      header?.classList.toggle('sidebar-collapsed', !open);
      menu?.setAttribute('aria-expanded', String(open));
  };

  const initSidebar = () => {
      if (mobile.matches) {
          setMobileMenu(false);
      } else {
          sidebar?.classList.remove('mobile-open');
          setCollapsed(localStorage.getItem(key) === '1');
      }
  };

  initSidebar();
  mobile.addEventListener('change', initSidebar);

  toggle?.addEventListener('click', () => {
      if (mobile.matches) {
          setMobileMenu(!sidebar?.classList.contains('mobile-open'));
      } else {
          const collapsed = !sidebar?.classList.contains('is-collapsed');
          localStorage.setItem(key, collapsed ? '1' : '0');
          setCollapsed(collapsed);
      }
  });

  menu?.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      setMobileMenu(!sidebar?.classList.contains('mobile-open'));
  });

  document.addEventListener('click', (e) => {
      if (
          mobile.matches &&
          sidebar?.classList.contains('mobile-open') &&
          !sidebar.contains(e.target) &&
          !menu?.contains(e.target)
      ) {
          setMobileMenu(false);
      }
  });

  // Dropdown notifikasi dan profil
  const dropdowns = [
      ['owner-notif-toggle', 'owner-notif-menu'],
      ['owner-profile-toggle', 'owner-profile-menu']
  ];

  dropdowns.forEach(([buttonId, menuId]) => {
      const button = document.getElementById(buttonId);
      const dropdown = document.getElementById(menuId);

      button?.addEventListener('click', (e) => {
          e.stopPropagation();

          document.querySelectorAll('.owner-dropdown').forEach((item) => {
              if (item !== dropdown) item.classList.add('hidden');
          });

          dropdown?.classList.toggle('hidden');
      });
  });

  document.addEventListener('click', (e) => {
      if (!e.target.closest('.owner-dropdown-wrap')) {
          document.querySelectorAll('.owner-dropdown').forEach((item) => {
              item.classList.add('hidden');
          });
      }
  });

  // Pencarian dan filter tabel
  const table = document.getElementById('owner-data-table');
  const search = document.getElementById('owner-search');
  let activeFilter = 'all';

  const applyFilters = () => {
      if (!table?.tBodies.length) return;

      let count = 0;
      const query = (search?.value || '').toLocaleLowerCase('id-ID');

      [...table.tBodies[0].rows].forEach((row) => {
          const states = (row.dataset.state || '').split(/\s+/);
          const matchesState =
              activeFilter === 'all' || states.includes(activeFilter);
          const matchesText = row.innerText
              .toLocaleLowerCase('id-ID')
              .includes(query);

          row.hidden = !(matchesState && matchesText);
          if (!row.hidden) count++;
      });

      const counter = document.getElementById('owner-table-count');
      if (counter) {
          counter.textContent = `Menampilkan ${count} data sesuai pencarian/filter`;
      }
  };

  search?.addEventListener('input', applyFilters);

  document.querySelectorAll('[data-filters] .owner-filter').forEach((button) => {
      button.addEventListener('click', () => {
          button.parentElement
              .querySelectorAll('.owner-filter')
              .forEach((item) => item.classList.remove('active'));

          button.classList.add('active');
          activeFilter = button.dataset.filter;
          applyFilters();
      });
  });

  // Modal detail
  const detailModal = document.getElementById('owner-detail-modal');

  document.querySelectorAll('.owner-detail').forEach((button) => {
      button.addEventListener('click', () => {
          const row = button.closest('tr');
          const target = document.getElementById('owner-detail-content');
          if (!row || !target) return;

          target.textContent = row.innerText.replace(/\n/g, ' · ');
          detailModal?.classList.add('open');
      });
  });

  // Buka dan tutup modal
  document.querySelectorAll('[data-open-modal]').forEach((button) => {
      button.addEventListener('click', () => {
          document.getElementById(button.dataset.openModal)?.classList.add('open');
      });
  });

  document.querySelectorAll('[data-close-modal]').forEach((button) => {
      button.addEventListener('click', () => {
          button.closest('.owner-modal')?.classList.remove('open');
      });
  });

  document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
          document.querySelectorAll('.owner-modal.open').forEach((modal) => {
              modal.classList.remove('open');
          });
          if (mobile.matches) setMobileMenu(false);
      }
  });

  // Form simulasi
  document.querySelectorAll('[data-demo-form]').forEach((form) => {
      form.addEventListener('submit', (e) => {
          e.preventDefault();
          alert('Data simulasi belum disimpan ke database.');
          form.closest('.owner-modal')?.classList.remove('open');
          form.reset();
      });
  });

  // Persetujuan pembelian simulasi
  document.querySelectorAll('.owner-approve, .owner-reject').forEach((button) => {
      button.addEventListener('click', () => {
          const row = button.closest('tr');
          const status = row?.querySelector('[data-purchase-status]');
          if (!row || !status) return;

          const approved = button.classList.contains('owner-approve');
          status.textContent = approved ? 'Disetujui' : 'Ditolak';
          status.className = 'owner-badge ' + (approved ? 'green' : 'red');

          row.querySelectorAll('button').forEach((item) => {
              item.disabled = true;
          });

          const lastCell = row.querySelector('td:last-child');
          if (lastCell) {
              lastCell.textContent = approved ? 'Disetujui Owner' : 'Ditolak Owner';
          }
      });
  });

  // Pengaturan demo
  document.querySelector('[data-settings-form]')?.addEventListener('submit', (e) => {
      e.preventDefault();

      localStorage.setItem(
          'presma-owner-settings-demo',
          JSON.stringify(Object.fromEntries(new FormData(e.currentTarget)))
      );

      const feedback = document.getElementById('owner-settings-feedback');
      if (feedback) feedback.textContent = 'Pengaturan demo tersimpan di browser.';
  });

  // Status notifikasi
  const notifKey = 'presma-owner-notif-read';
  let read = new Set();

  try {
      read = new Set(JSON.parse(localStorage.getItem(notifKey) || '[]'));
  } catch {
      read = new Set();
  }

  const renderNotifs = () => {
      document.querySelectorAll('[data-notif]').forEach((notification) => {
          const done = read.has(notification.dataset.notif);
          notification.classList.toggle('unread', !done);

          const button = notification.querySelector('[data-read]');
          if (button) button.hidden = done;
      });

      const counter = document.getElementById('owner-unread-count');
      if (counter) {
          counter.textContent =
              `${document.querySelectorAll('[data-notif].unread').length} belum dibaca`;
      }
  };

  const saveNotifs = () => {
      localStorage.setItem(notifKey, JSON.stringify([...read]));
      renderNotifs();
  };

  document.querySelectorAll('[data-read]').forEach((button) => {
      button.addEventListener('click', () => {
          const notification = button.closest('[data-notif]');
          if (notification) {
              read.add(notification.dataset.notif);
              saveNotifs();
          }
      });
  });

  document.getElementById('owner-mark-all-read')?.addEventListener('click', () => {
      document.querySelectorAll('[data-notif]').forEach((notification) => {
          read.add(notification.dataset.notif);
      });
      saveNotifs();
  });

  renderNotifs();

  // Ekspor laporan CSV demo
  document.getElementById('owner-report-export')?.addEventListener('click', () => {
      const rows = [
          ['Laporan', 'Nilai'],
          ['Total Produksi', '28 SPK'],
          ['Omzet', 'Rp 184.500.000'],
          ['Efisiensi Produksi', '96,4%'],
          ['Ketepatan Deadline', '88,5%'],
          ['Pemasukan', 'Rp 186.400.000'],
          ['Pengeluaran', 'Rp 104.300.000']
      ];

      const csv = rows.map((row) =>
          row.map((value) => '"' + value.replace(/"/g, '""') + '"').join(',')
      ).join('\r\n');

      const blob = new Blob(['\ufeff' + csv], {
          type: 'text/csv;charset=utf-8'
      });

      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = 'laporan-owner-presma-demo.csv';
      link.click();
      URL.revokeObjectURL(url);
  });

  // Tampilkan atau sembunyikan password
  document.querySelectorAll('[data-toggle-password]').forEach((button) => {
      button.addEventListener('click', () => {
          const input = document.getElementById(button.dataset.togglePassword);
          if (!input) return;

          const visible = input.type === 'password';
          input.type = visible ? 'text' : 'password';

          const icon = button.querySelector('.material-symbols-outlined');
          if (icon) {
              icon.textContent = visible ? 'visibility_off' : 'visibility';
          }

          button.setAttribute(
              'aria-label',
              visible ? 'Sembunyikan password' : 'Tampilkan password'
          );
      });
  });

  // Aksi karyawan masih berupa pratinjau
  document.querySelector('[data-employee-demo-form]')?.addEventListener('submit', (e) => {
      e.preventDefault();

      const data = new FormData(e.currentTarget);
      if (data.get('password') !== data.get('password_confirmation')) {
          alert('Konfirmasi password tidak sama.');
          return;
      }

      alert('Validasi berhasil. Akun belum dibuat karena backend belum terintegrasi.');
      e.currentTarget.reset();
  });

  document.querySelectorAll('[data-demo-employee-action]').forEach((button) => {
      button.addEventListener('click', () => {
          alert('Aksi ini masih pratinjau. Akun belum diubah di database.');
      });
  });
});