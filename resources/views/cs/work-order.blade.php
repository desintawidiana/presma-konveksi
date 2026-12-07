@extends('layout.cs')

@section('title', 'Work Order | Presma Operations')

@section('content')
    <main class="cs-wo-page">
        <div class="cs-wo-stack">
            <section class="cs-wo-heading">
                <div>
                    <h1>Work Order Management</h1>
                    <p>Kelola berkas Work Order dari desainer, periksa kelengkapan, lalu teruskan ke tim produksi.</p>
                </div>
                <button type="button" class="cs-wo-primary cs-wo-header-btn" id="wo-open-upload">
                    <span class="material-symbols-outlined">add_circle</span> Tambah Work Order
                </button>
            </section>

            <section class="cs-wo-kpis">
                <article class="cs-wo-kpi">
                    <div class="cs-wo-kpi-top"><span>TOTAL WORK ORDER</span><span class="cs-wo-kpi-icon"><span
                                class="material-symbols-outlined">assignment</span></span></div>
                    <strong class="cs-wo-kpi-number" id="wo-count-total">0</strong>
                    <div class="cs-wo-kpi-foot"><span>Seluruh data WO</span><span class="cs-wo-chip cs-wo-chip-neutral">Dari database</span></div>
                </article>
                <article class="cs-wo-kpi">
                    <div class="cs-wo-kpi-top"><span>BELUM DIBUATKAN WO</span><span
                            class="cs-wo-kpi-icon cs-wo-icon-yellow"><span
                                class="material-symbols-outlined">pending_actions</span></span></div>
                    <strong class="cs-wo-kpi-number" id="wo-count-pending">0</strong>
                    <div class="cs-wo-kpi-foot"><span>Order sudah ada DP, WO belum dibuat</span><span
                            class="cs-wo-chip cs-wo-chip-yellow">Perlu tindakan</span></div>
                </article>
                <article class="cs-wo-kpi">
                    <div class="cs-wo-kpi-top"><span>SIAP DITERUSKAN</span><span
                            class="cs-wo-kpi-icon cs-wo-icon-blue"><span
                                class="material-symbols-outlined">task_alt</span></span></div>
                    <strong class="cs-wo-kpi-number" id="wo-count-ready">0</strong>
                    <div class="cs-wo-kpi-foot"><span>Menunggu diteruskan ke produksi</span><span
                            class="cs-wo-chip cs-wo-chip-blue">Siap</span></div>
                </article>
                <article class="cs-wo-kpi">
                    <div class="cs-wo-kpi-top"><span>DITERUSKAN KE PRODUKSI</span><span
                            class="cs-wo-kpi-icon cs-wo-icon-green"><span
                                class="material-symbols-outlined">local_shipping</span></span></div>
                    <strong class="cs-wo-kpi-number" id="wo-count-sent">0</strong>
                    <div class="cs-wo-kpi-foot"><span>WO telah diteruskan</span><span
                            class="cs-wo-chip cs-wo-chip-green">Terkirim</span></div>
                </article>
            </section>

            <section class="cs-wo-panel">
                <div class="cs-wo-toolbar">
                    <label class="cs-wo-search"><span class="material-symbols-outlined">search</span><input id="wo-search"
                            type="search" placeholder="Cari nomor WO, ID order, pemesan, instansi, desainer..."></label>
                    <div class="cs-wo-filter">
                        <label for="wo-filter">STATUS:</label>
                        <select id="wo-filter">
                            <option value="">Semua Status</option>
                                                        <option value="DIBUAT">Siap Diteruskan</option>
                            <option value="DITERUSKAN">Diteruskan ke Produksi</option>
                        </select>
                    </div>
                </div>
                <div class="cs-wo-table-wrap">
                    <table class="cs-wo-table" id="csWorkOrderTable">
                        <thead>
                            <tr>
                                <th>NOMOR WO</th>
                                <th>ID ORDER</th>
                                <th>PEMESAN &amp; INSTANSI</th>
                                <th>JENIS PRODUK</th>
                                <th>DESAINER</th>
                                <th>STATUS WO</th>
                                <th>BERKAS WORK ORDER</th>
                                <th>CATATAN</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="wo-table-body">
                            <tr class="cs-wo-empty-row"><td colspan="9" class="cs-wo-empty">Memuat data Work Order...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="cs-wo-pagination" id="wo-pagination">
                    <div class="flex items-center gap-3">
                        <span class="cs-wo-page-info" id="wo-page-info">Menampilkan 1–10 dari 7 data</span>
                        <label class="flex items-center gap-2 text-xs text-secondary">
                            Tampilkan
                            <select id="wo-page-size" class="rounded-lg border border-[#D9DADB] px-2 py-1 text-xs">
                                <option value="10" selected>10</option>
                                <option value="20">20</option>
                            </select>
                        </label>
                    </div>
                    <div class="cs-wo-page-controls">
                        <button type="button" id="wo-prev-page" aria-label="Halaman sebelumnya">‹</button>
                        <span id="wo-page-current">1</span>
                        <button type="button" id="wo-next-page" aria-label="Halaman berikutnya">›</button>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <div class="wo-overlay" id="wo-overlay" hidden></div>
    <aside class="wo-drawer" id="wo-drawer" aria-hidden="true">
        <div class="wo-drawer-head">
            <div><span class="wo-eyebrow">DOKUMEN PRODUKSI</span>
                <h2>Buat Work Order</h2>
            </div>
            <button type="button" class="wo-icon-btn" id="wo-close-upload" aria-label="Tutup"><span
                    class="material-symbols-outlined">close</span></button>
        </div>
        <form id="wo-upload-form">
            <div class="wo-field">
                <label for="wo-order">Pesanan terkait</label>
                <select id="wo-order" required>
                        <option value="">Memuat pesanan...</option>
                    </select>
                <small>Hanya pesanan yang sudah punya invoice dan DP, dan belum punya Work Order.</small>
            </div>
            <div class="wo-field">
                <label for="wo-designer">Nama desainer</label>
                <input id="wo-designer" name="desainer" type="text" placeholder="Masukkan nama desainer"
                    autocomplete="off">
                <small>Masukkan nama desainer yang menangani Work Order.</small>
            </div>
            <div class="wo-field">
                <label>Berkas Work Order</label>
                <div class="wo-file-options">
                    <label class="wo-choice"><input type="radio" name="wo-source" value="file" checked> Upload
                        file</label>
                    <label class="wo-choice"><input type="radio" name="wo-source" value="link"> Cantumkan
                        link</label>
                </div>
                <label class="wo-dropzone" id="wo-file-zone" for="wo-file">
                    <span class="material-symbols-outlined">upload_file</span>
                    <strong>Pilih berkas WO</strong>
                    <span>Format PDF, JPG, PNG, atau Word (maks. 20 MB)</span>
                    <input id="wo-file" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.webp,.zip">
                </label>
                <div id="wo-link-zone" hidden>
                    <input id="wo-file-url" type="url" placeholder="https://drive.google.com/...">
                    <small>Masukkan tautan Google Drive atau URL dokumen yang dapat diakses.</small>
                </div>
            </div>
            <div class="wo-field">
                <label for="wo-notes">Catatan</label>
                <textarea id="wo-notes" rows="3" placeholder="Catatan tambahan (opsional)"></textarea>
            </div>
            <div class="wo-alert"><span class="material-symbols-outlined">info</span><span>Isi salah satu: unggah file atau cantumkan tautan.
                        Work Order dibuat dengan status "Siap Diteruskan", lalu diteruskan ke Tim Produksi.</span></div>
            <div class="wo-drawer-actions">
                <button type="button" class="wo-btn wo-btn-light" id="wo-cancel-upload">Tutup</button>
                <button type="submit" class="wo-btn wo-btn-primary">Simpan WO</button>
            </div>
        </form>
    </aside>

    <div class="wo-modal-backdrop" id="wo-modal" hidden>
        <section class="wo-modal-card" role="dialog" aria-modal="true" aria-labelledby="wo-modal-title">
            <div class="wo-drawer-head">
                <div><span class="wo-eyebrow">DETAIL WORK ORDER</span>
                    <h2 id="wo-modal-title">Detail Work Order</h2>
                </div>
                <button type="button" class="wo-icon-btn" id="wo-modal-close" aria-label="Tutup"><span
                        class="material-symbols-outlined">close</span></button>
            </div>
            <div id="wo-modal-content"></div>
            <div class="wo-modal-actions">
                <button type="button" class="wo-btn wo-btn-light" id="wo-modal-cancel">Tutup</button>
                <button type="button" class="wo-btn wo-btn-primary" id="wo-modal-forward">Teruskan ke Produksi</button>
            </div>
        </section>
    </div>
@endsection
