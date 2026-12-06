@extends('layout.produksi')
@section('title','Stok Bahan | Presma Operations')
@section('breadcrumb','Stok Bahan')
@section('content')
<main class="produksi-main" data-stock-page>
    <div class="produksi-page-heading"><div><h1>Stok Bahan</h1><p>Pantau ketersediaan bahan dan catat pemakaian sesuai kebutuhan Work Order.</p></div></div>
    <div class="produksi-metrics">
        <article class="produksi-metric"><div>Total Jenis Bahan <span class="material-symbols-outlined">inventory_2</span></div><strong id="stock-total">0</strong><p>Bahan aktif di gudang</p></article>
        <article class="produksi-metric"><div>Stok Aman <span class="material-symbols-outlined">verified</span></div><strong id="stock-safe">0</strong><p>Di atas batas minimum</p></article>
        <article class="produksi-metric"><div>Perlu Restock <span class="material-symbols-outlined">warning</span></div><strong id="stock-low">0</strong><p>Sudah mencapai batas minimum</p></article>
        <article class="produksi-metric"><div>Stok Habis <span class="material-symbols-outlined">error</span></div><strong id="stock-empty">0</strong><p>Perlu pembelian segera</p></article>
    </div>
    <div class="produksi-note stock-info-note">Catat pemakaian saat bahan dikeluarkan untuk produksi. Status stok dan rekomendasi pembelian akan diperbarui otomatis.</div>

    <section class="produksi-panel stock-actions-panel">
        <div class="produksi-panel-heading"><div><h2>Kelola Persediaan</h2><p>Pilih tindakan sesuai aktivitas gudang dan kebutuhan produksi.</p></div></div>
        <div class="stock-action-buttons">
            <button type="button" class="produksi-btn-primary" data-open-stock-modal="usage-modal"><span class="material-symbols-outlined">remove_circle</span>Catat Pemakaian Bahan</button>
            <button type="button" class="produksi-btn-light" data-open-stock-modal="adjust-modal"><span class="material-symbols-outlined">fact_check</span>Penyesuaian Stok / Stok Opname</button>
        </div>
    </section>

    <div class="stock-modal" id="usage-modal" aria-hidden="true">
        <div class="stock-modal-backdrop" data-close-stock-modal></div>
        <section class="stock-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="usage-modal-title">
            <button type="button" class="stock-modal-close" data-close-stock-modal aria-label="Tutup"><span class="material-symbols-outlined">close</span></button>
            <div class="produksi-panel-heading"><div><h2 id="usage-modal-title">Catat Pemakaian Bahan</h2><p>Isi saat bahan dikeluarkan untuk Work Order.</p></div></div>
            <form id="material-usage-form" class="produksi-form">
                <div class="produksi-form-grid">
                    <label>Work Order<select name="work_order_id" id="usage-wo" required><option value="">Pilih Work Order</option></select></label>
                    <label>Kategori Penggunaan<select name="category" id="usage-category" required><option value="">Pilih kategori</option><option value="PERSIAPAN">Persiapan Bahan</option><option value="CUTTING">Cutting</option><option value="JAHIT">Jahit</option><option value="BORDIR">Bordir</option><option value="SABLON">Sablon</option><option value="FINISHING">Finishing</option><option value="QC">QC</option><option value="PACKING">Packing</option><option value="UMUM">Umum / Persediaan</option></select></label>
                    <label class="full">Nama bahan<input id="usage-material-input" list="usage-material-list" autocomplete="off" required placeholder="Ketik untuk mencari bahan..."><datalist id="usage-material-list"></datalist><input type="hidden" name="material" id="usage-material"><small class="subtext" id="usage-material-hint">Pilih kategori dulu, daftar bahan akan menyesuaikan.</small></label>
                    <label>Jumlah dipakai<input name="qty" type="number" min="0.01" step="0.01" required placeholder="Contoh: 35"></label>
                    <label>Satuan <input id="usage-unit" value="Otomatis mengikuti bahan" readonly></label>
                    <label class="full">Keterangan<input name="note" placeholder="Contoh: kebutuhan cutting 350 pcs"></label>
                </div>
                <div class="produksi-form-actions"><span class="text-xs text-[#766d6d]">Stok tidak boleh menjadi minus.</span><button class="produksi-btn-primary" type="submit"><span class="material-symbols-outlined">remove_circle</span>Simpan Pemakaian</button></div>
                <p id="usage-feedback" class="text-xs mt-3" aria-live="polite"></p>
            </form>
        </section>
    </div>
    <div class="stock-modal" id="adjust-modal" aria-hidden="true">
        <div class="stock-modal-backdrop" data-close-stock-modal></div>
        <section class="stock-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="adjust-modal-title">
            <button type="button" class="stock-modal-close" data-close-stock-modal aria-label="Tutup"><span class="material-symbols-outlined">close</span></button>
            <div class="produksi-panel-heading"><div><h2 id="adjust-modal-title">Penyesuaian Stok / Stok Opname</h2><p>Isi jika jumlah fisik berbeda dari catatan sistem.</p></div></div>
            <form id="stock-adjust-form" class="produksi-form">
                <div class="produksi-form-grid">
                    <label class="full">Nama bahan<input id="adjust-material-input" list="adjust-material-list" autocomplete="off" required placeholder="Ketik untuk mencari bahan..."><datalist id="adjust-material-list"></datalist><input type="hidden" name="material" id="adjust-material"></label>
                    <label>Jumlah stok fisik<input name="qty" type="number" min="0" step="0.01" required placeholder="Jumlah aktual"></label>
                    <label class="full">Alasan penyesuaian<input name="reason" required placeholder="Contoh: hasil hitung ulang gudang"></label>
                </div>
                <div class="produksi-form-actions"><span class="text-xs text-[#766d6d]">Mengganti jumlah sistem dengan jumlah fisik.</span><button class="produksi-btn-light" type="submit">Simpan Stok Opname</button></div>
                <p id="adjust-feedback" class="text-xs mt-3" aria-live="polite"></p>
            </form>
        </section>
    </div>
    <section class="produksi-panel mt-5">
        <div class="produksi-panel-heading"><div><h2>Persediaan Bahan Baku</h2><p>Stok akan berubah setelah pemakaian atau stok opname dicatat</p></div><span class="produksi-chip">Data langsung dari database</span></div>
        <div class="stock-table-tools">
            <label class="stock-search-clean"><span class="material-symbols-outlined">search</span><input id="stock-search" placeholder="Cari nama/kode bahan..." aria-label="Cari nama atau kode bahan"></label>
            <div class="produksi-filter" id="stock-filters"><button class="active" data-filter="all">Semua</button><button data-filter="low">Menipis</button><button data-filter="empty">Habis</button><button data-filter="safe">Aman</button></div>
        </div>
        <div class="produksi-table-wrap"><table class="produksi-table"><thead><tr><th>Kode / Nama Bahan</th><th>Kategori</th><th>Stok Tersedia</th><th>Minimum</th><th>Satuan</th><th>Lokasi</th><th>Prioritas Pembelian</th><th>Status</th></tr></thead><tbody id="stock-rows"></tbody></table></div>
        <div class="produksi-panel-footer"><span id="stock-count">Memuat data bahan...</span><span>Bahan berstatus Tidak prioritas tidak memicu rekomendasi pembelian.</span></div>
    </section>
    <section class="produksi-panel mt-5">
        <div class="produksi-panel-heading"><div><h2>Riwayat Pemakaian & Penyesuaian</h2><p>Aktivitas stok keluar dan stok opname</p></div></div>
        <div class="produksi-table-wrap"><table class="produksi-table"><thead><tr><th>Waktu</th><th>Aktivitas</th><th>Bahan</th><th>Kategori Penggunaan</th><th>Jumlah</th><th>Pesanan / WO</th><th>Catatan</th></tr></thead><tbody id="stock-history"><tr><td colspan="7" class="produksi-empty">Memuat riwayat...</td></tr></tbody></table></div>
    </section>
</main>

@endsection
