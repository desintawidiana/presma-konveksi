
document.addEventListener('DOMContentLoaded', () => {
    const storageKey = 'presma_owner_karyawan_demo_v2';

    const modal = document.getElementById('employee-modal');
    const form = document.getElementById('employee-form');
    const rows = document.getElementById('employee-rows');
    const error = document.getElementById('employee-error');

    const openButton = document.getElementById('employee-open-modal');
    const closeButton = document.getElementById('employee-close-modal');
    const cancelButton = document.getElementById('employee-cancel');

    const initialEmployees = Array.isArray(window.initialEmployees)
        ? window.initialEmployees
        : [];

    let employees = [];

    try {
        const saved = localStorage.getItem(storageKey);
        employees = saved ? JSON.parse(saved) : initialEmployees;
        if (!Array.isArray(employees)) employees = initialEmployees;
    } catch {
        employees = initialEmployees;
    }

    const escapeHTML = (value) => String(value ?? '').replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);

    const saveData = () => {
        localStorage.setItem(storageKey, JSON.stringify(employees));
    };

    const formatDate = (date) => {
        if (!date) return '-';

        const parsed = new Date(date);
        if (Number.isNaN(parsed.getTime())) return '-';

        return parsed.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
    };

    const updateStats = () => {
        const total = employees.length;
        const cs = employees.filter(item => item.peran === 'CS').length;
        const produksi = employees.filter(item => item.peran === 'PRODUKSI').length;
        const nonaktif = employees.filter(item => Number(item.aktif) === 0).length;

        document.getElementById('employee-total').textContent = total;
        document.getElementById('employee-cs').textContent = cs;
        document.getElementById('employee-produksi').textContent = produksi;
        document.getElementById('employee-nonaktif').textContent = nonaktif;
        document.getElementById('employee-count').textContent =
            `Menampilkan ${total} akun`;
    };

    const renderEmployees = () => {
        rows.innerHTML = '';

        if (employees.length === 0) {
            rows.innerHTML = `
                <tr>
                    <td colspan="7" class="owner-empty">
                        Belum ada data karyawan.
                    </td>
                </tr>
            `;
            updateStats();
            return;
        }

        employees.forEach(employee => {
            const isOwner = employee.peran === 'OWNER';
            const isActive = Number(employee.aktif) === 1;

            const tr = document.createElement('tr');

            tr.innerHTML = `
                <td>${escapeHTML(employee.nama)}</td>
                <td>${escapeHTML(employee.username)}</td>
                <td>${escapeHTML(employee.peran)}</td>
                <td>${escapeHTML(employee.jabatan || '-')}</td>
                <td>${formatDate(employee.dibuat_pada)}</td>
                <td>
                    <span class="employee-status ${isActive ? 'is-active' : 'is-inactive'}">
                        ${isActive ? 'Aktif' : 'Nonaktif'}
                    </span>
                </td>
                <td>
                    <div class="employee-actions">
                        ${isOwner ? `
                            <span class="owner-muted">Akun utama</span>
                        ` : `
                            <button type="button"
                                class="employee-action-icon"
                                data-toggle-status="${escapeHTML(employee.id)}"
                                title="${isActive ? 'Nonaktifkan akun' : 'Aktifkan akun'}"
                                aria-label="${isActive ? 'Nonaktifkan akun' : 'Aktifkan akun'}">
                                <svg viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.8"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="6" width="20" height="12" rx="6"/>
                                    <circle cx="${isActive ? '16' : '8'}" cy="12" r="3"/>
                                </svg>
                            </button>

                            <button type="button"
                                class="employee-action-icon employee-delete"
                                data-delete="${escapeHTML(employee.id)}"
                                title="Hapus akun"
                                aria-label="Hapus akun">
                                <svg viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.8"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 6h18M9 6V4h6v2"/>
                                    <path d="M5 6l1 14h12l1-14"/>
                                    <path d="M10 10v6m4-6v6"/>
                                </svg>
                            </button>
                        `}
                    </div>
                </td>
            `;

            rows.appendChild(tr);
        });

        updateStats();
    };

    const showError = (message) => {
        error.textContent = message;
        error.hidden = false;
    };

    const clearError = () => {
        error.textContent = '';
        error.hidden = true;
    };

    const openModal = () => {
        clearError();
        form.reset();
        modal.showModal();
    };

    const closeModal = () => {
        modal.close();
        clearError();
        form.reset();
    };

    openButton?.addEventListener('click', openModal);
    closeButton?.addEventListener('click', closeModal);
    cancelButton?.addEventListener('click', closeModal);

    modal?.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });

    document.querySelectorAll('[data-password-target]').forEach(button => {
        button.addEventListener('click', () => {
            const target = document.getElementById(button.dataset.passwordTarget);
            if (!target) return;

            target.type = target.type === 'password' ? 'text' : 'password';
        });
    });

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        clearError();

        const data = new FormData(form);

        const nama = String(data.get('nama') || '').trim();
        const username = String(data.get('username') || '').trim();
        const peran = String(data.get('peran') || '').trim();
        const jabatan = String(data.get('jabatan') || '').trim();
        const password = String(data.get('password') || '');
        const confirmation = String(data.get('password_confirmation') || '');

        if (!nama || !username || !peran || !jabatan) {
            showError('Semua data karyawan wajib diisi.');
            return;
        }

        if (password.length < 8) {
            showError('Password minimal harus 8 karakter.');
            return;
        }

        if (password !== confirmation) {
            showError('Konfirmasi password tidak sesuai.');
            return;
        }

        const duplicate = employees.some(item =>
            String(item.username).toLowerCase() === username.toLowerCase()
        );

        if (duplicate) {
            showError('Username sudah digunakan.');
            return;
        }

        employees.push({
            id: Date.now(),
            nama,
            username,
            peran,
            jabatan,
            aktif: 1,
            dibuat_pada: new Date().toISOString().slice(0, 10)
        });

        saveData();
        renderEmployees();
        closeModal();

        alert('Data karyawan berhasil ditambahkan sebagai data demo. Data belum tersimpan ke database.');
    });

    rows?.addEventListener('click', (event) => {
        const toggleButton = event.target.closest('[data-toggle-status]');
        const deleteButton = event.target.closest('[data-delete]');

        if (toggleButton) {
            const id = toggleButton.dataset.toggleStatus;
            const employee = employees.find(item => String(item.id) === String(id));

            if (!employee || employee.peran === 'OWNER') return;

            employee.aktif = Number(employee.aktif) === 1 ? 0 : 1;

            saveData();
            renderEmployees();
        }

        if (deleteButton) {
            const id = deleteButton.dataset.delete;
            const employee = employees.find(item => String(item.id) === String(id));

            if (!employee || employee.peran === 'OWNER') return;

            if (!confirm(`Hapus akun ${employee.nama}?`)) return;

            employees = employees.filter(item => String(item.id) !== String(id));

            saveData();
            renderEmployees();
        }
    });

    renderEmployees();
});
