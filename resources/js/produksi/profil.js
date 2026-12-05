document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('profile-form');
    // Profil JS hanya berjalan di halaman Profil.
    if (!form) return;

    const edit = document.getElementById('edit-profile-btn');
    const actions = document.getElementById('profile-actions');
    const feedback = document.getElementById('profile-save-feedback');
    const inputs = [...form.querySelectorAll('input[name]')];
    const key = 'presma_produksi_profile_demo_v1';
    let saved = null;
    try { saved = JSON.parse(localStorage.getItem(key) || 'null'); } catch (_) {}
    if (saved) inputs.forEach(input => { if (saved[input.name] !== undefined) input.value = saved[input.name]; });

    const sync = () => {
        const nameInput = form.querySelector('[name="name"]');
        const name = nameInput?.value || 'Kepala Produksi';
        const display = document.getElementById('profile-display-name');
        const avatar = document.getElementById('profile-avatar');
        if (display) display.textContent = name;
        if (avatar) avatar.textContent = name.trim().split(/\s+/).map(part => part[0]).join('').slice(0, 2).toUpperCase() || 'KP';
    };
    const setEditing = editing => {
        inputs.forEach(input => { input.readOnly = !editing; });
        actions?.classList.toggle('hidden', !editing);
        edit?.classList.toggle('hidden', editing);
    };

    edit?.addEventListener('click', () => {
        inputs.forEach(input => { input.dataset.before = input.value; });
        setEditing(true);
        inputs[0]?.focus();
    });
    document.getElementById('cancel-profile-btn')?.addEventListener('click', () => {
        inputs.forEach(input => { input.value = input.dataset.before ?? input.value; });
        setEditing(false);
        sync();
        if (feedback) feedback.textContent = 'Perubahan dibatalkan.';
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        const data = Object.fromEntries(new FormData(form));
        if (!String(data.name || '').trim()) {
            if (feedback) feedback.textContent = 'Nama lengkap tidak boleh kosong.';
            return;
        }
        localStorage.setItem(key, JSON.stringify(data));
        setEditing(false);
        sync();
        if (feedback) feedback.textContent = 'Perubahan tersimpan pada browser untuk demo. Penyimpanan permanen memerlukan endpoint update profil Laravel.';
    });
    document.getElementById('change-password-btn')?.addEventListener('click', () => {
        document.getElementById('password-form')?.classList.toggle('hidden');
    });
    sync();
});
