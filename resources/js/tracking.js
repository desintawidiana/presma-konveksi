(() => {
    const board = document.getElementById('trackingBoard');
    if (!board || board.dataset.initialized === '1') return;
    board.dataset.initialized = '1';

    const search = document.getElementById('trackingSearch');
    const filter = document.getElementById('trackingFilter');
    const modal = document.getElementById('trackingDetailModal');
    const noResults = document.getElementById('trackingNoResults');
    // Nama tahap dibaca dari kolom papan (berasal dari tabel tahap_produksi).
    const stageNames = {};
    board.querySelectorAll('.tracking-column').forEach((column) => {
        stageNames[column.dataset.stage] = column.querySelector('h3')?.textContent.trim() || '';
    });

    const safe = (value) => String(value ?? '-').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[char]));

    function applyFilters() {
        const keyword = (search?.value || '').trim().toLocaleLowerCase('id');
        const selectedStage = filter?.value || 'all';
        let visibleCards = 0;
        board.querySelectorAll('.tracking-column').forEach((column) => {
            const stageMatches = selectedStage === 'all' || column.dataset.stage === selectedStage;
            let columnVisible = 0;
            column.querySelectorAll('.tracking-order-card').forEach((card) => {
                const data = JSON.parse(card.dataset.order || '{}');
                const text = [data.code, data.client, data.product, data.confirmed, data.status].join(' ').toLocaleLowerCase('id');
                const show = stageMatches && (!keyword || text.includes(keyword));
                card.hidden = !show;
                if (show) { columnVisible++; visibleCards++; }
            });
            column.hidden = !stageMatches;
            const count = column.querySelector('.tracking-count');
            if (count) count.textContent = `${columnVisible} order`;
        });
        if (noResults) noResults.hidden = visibleCards > 0;
    }

    function openDetails(order) {
        document.getElementById('detailCode').textContent = order.code || '-';
        document.getElementById('detailClient').textContent = order.client || '-';
        document.getElementById('detailProduct').textContent = order.product || '-';
        document.getElementById('detailQty').textContent = order.qty || '-';
        document.getElementById('detailStage').textContent = stageNames[order.stage] || '-';
        document.getElementById('detailStatus').textContent = order.status || '-';
        document.getElementById('detailDate').textContent = order.date || '-';
        document.getElementById('detailConfirmed').textContent = order.confirmed || 'Belum tercatat';

        const wo = document.getElementById('detailWo');
        if (order.wo?.url && order.wo.url !== '#') {
            wo.innerHTML = `<a href="${safe(order.wo.url)}" target="_blank" rel="noopener"><span class="material-symbols-outlined">attach_file</span>${safe(order.wo.label || 'Buka file WO')}</a>`;
        } else if (order.wo?.url === '#') {
            wo.textContent = 'Work Order sudah dibuat, tetapi berkasnya belum diunggah.';
        } else {
            wo.textContent = 'Belum ada file/link WO.';
        }

        const notes = document.getElementById('detailNotes');
        if (Array.isArray(order.notes) && order.notes.length) {
            notes.innerHTML = order.notes.map((note) => `
                <article class="tracking-note-item">
                    <div class="tracking-note-meta"><strong>${safe(note.by)}</strong><span>${safe(note.date)}</span></div>
                    <div class="tracking-note-text">${safe(note.text)}</div>
                </article>`).join('');
        } else {
            notes.innerHTML = '<p class="tracking-no-note">Belum ada catatan untuk pesanan ini.</p>';
        }
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('tracking-modal-open');
    }

    function closeModal() {
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('tracking-modal-open');
    }

    board.addEventListener('click', (event) => {
        const card = event.target.closest('.tracking-order-card');
        if (!card) return;
        try { openDetails(JSON.parse(card.dataset.order || '{}')); }
        catch (error) { console.error('Data detail tracking tidak valid.', error); }
    });
    modal?.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-tracking]')) closeModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal?.getAttribute('aria-hidden') === 'false') closeModal();
    });
    search?.addEventListener('input', applyFilters);
    filter?.addEventListener('change', applyFilters);
    applyFilters();

    // ----- alur pesanan bergeser: tombol panah, seret dengan mouse, dan tahap aktif terlihat -----
    const prevBtn = document.getElementById('trackingPrev');
    const nextBtn = document.getElementById('trackingNext');

    const langkah = () => {
        const kolom = board.querySelector('.tracking-column:not([hidden])');
        return (kolom ? kolom.getBoundingClientRect().width + 12 : 260) * 2;
    };
    const perbaruiPanah = () => {
        const maks = board.scrollWidth - board.clientWidth - 1;
        if (prevBtn) prevBtn.disabled = board.scrollLeft <= 1;
        if (nextBtn) nextBtn.disabled = board.scrollLeft >= maks;
    };
    prevBtn?.addEventListener('click', () => board.scrollBy({ left: -langkah(), behavior: 'smooth' }));
    nextBtn?.addEventListener('click', () => board.scrollBy({ left: langkah(), behavior: 'smooth' }));
    board.addEventListener('scroll', perbaruiPanah, { passive: true });
    window.addEventListener('resize', perbaruiPanah);

    // Seret dengan mouse (sentuhan sudah ditangani browser). Klik kartu tetap berfungsi bila tidak digeser.
    let seret = null;
    board.addEventListener('pointerdown', (event) => {
        if (event.pointerType !== 'mouse' || event.button !== 0) return;
        seret = { x: event.clientX, kiri: board.scrollLeft, bergerak: false };
    });
    window.addEventListener('pointermove', (event) => {
        if (!seret) return;
        const jarak = event.clientX - seret.x;
        if (Math.abs(jarak) > 5) {
            seret.bergerak = true;
            board.classList.add('is-dragging');
        }
        if (seret.bergerak) board.scrollLeft = seret.kiri - jarak;
    });
    window.addEventListener('pointerup', () => {
        if (!seret) return;
        const bergerak = seret.bergerak;
        seret = null;
        board.classList.remove('is-dragging');
        if (bergerak) board.dataset.baruDiseret = '1';
        window.setTimeout(() => { delete board.dataset.baruDiseret; }, 0);
    });
    // Setelah menyeret, jangan buka detail kartu secara tidak sengaja.
    board.addEventListener('click', (event) => {
        if (board.dataset.baruDiseret === '1') { event.stopPropagation(); event.preventDefault(); }
    }, true);

    // Tampilkan tahap pertama yang berisi order agar alur langsung terlihat.
    const aktif = [...board.querySelectorAll('.tracking-column')].find((k) => k.querySelector('.tracking-order-card'));
    if (aktif) board.scrollLeft = Math.max(0, aktif.offsetLeft - board.offsetLeft - 2);
    perbaruiPanah();
})();
