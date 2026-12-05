document.addEventListener('DOMContentLoaded', () => {
    const page = document.querySelector('[data-notification-page]');
    // Skrip ini juga dimuat di halaman lain; jangan akses elemen yang tidak ada.
    if (!page) return;

    const key = 'presma_produksi_notifications_read_v1';
    let read = new Set();
    try { read = new Set(JSON.parse(localStorage.getItem(key) || '[]')); } catch (_) {}

    const urgent = (() => {
        try { return JSON.parse(localStorage.getItem('presma_produksi_stock_alerts_v1') || '[]'); }
        catch (_) { return []; }
    })();
    const stockItem = page.querySelector('[data-notification="stock-005"]');
    if (stockItem) {
        if (!urgent.length) stockItem.remove();
        else {
            const text = stockItem.querySelector('p');
            if (text) text.textContent = urgent.map(x => `${x.name} ${String(x.status || '').toLowerCase()} (${x.qty} ${x.unit})`).join('; ') + '.';
        }
    }

    const update = () => {
        page.querySelectorAll('[data-notification]').forEach(item => {
            const done = read.has(item.dataset.notification);
            item.classList.toggle('unread', !done);
            const button = item.querySelector('[data-read]');
            if (button) button.hidden = done;
        });
        const count = page.querySelectorAll('[data-notification].unread').length;
        const label = page.querySelector('#notification-unread-count');
        if (label) label.textContent = `${count} belum dibaca`;
    };

    page.querySelectorAll('[data-read]').forEach(button => button.addEventListener('click', () => {
        const item = button.closest('[data-notification]');
        if (!item) return;
        read.add(item.dataset.notification);
        localStorage.setItem(key, JSON.stringify([...read]));
        update();
    }));

    page.querySelector('#mark-all-read')?.addEventListener('click', () => {
        page.querySelectorAll('[data-notification]').forEach(item => read.add(item.dataset.notification));
        localStorage.setItem(key, JSON.stringify([...read]));
        update();
    });
    update();
});
