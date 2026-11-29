@extends('layout.owner')

@section('title', 'Inventaris & Aset | Owner')

@section('content')

@vite('resources/css/owner/inventaris.css')

<main class="owner-main">

    <div class="owner-page-heading">
        <div>
            <h1>Inventaris & Aset</h1>
            <p>Pantau persediaan bahan baku dan aset operasional Presma.</p>
        </div>

        <div class="owner-actions">
            <button class="owner-btn" type="button" id="add-inventory">
                <span class="material-symbols-outlined">add</span>
                Tambah Inventaris
            </button>
        </div>
    </div>

    <section class="owner-grid owner-metrics">
        <article class="owner-card owner-metric">
            <div class="om-top">
                <span>Jenis Bahan Aktif</span>
                <span class="om-icon"><span class="material-symbols-outlined">inventory_2</span></span>
            </div>
            <div class="om-value"><strong id="metric-material">0</strong></div>
            <div class="om-foot"><span class="material-symbols-outlined">info</span>Item persediaan tercatat</div>
        </article>

        <article class="owner-card owner-metric">
            <div class="om-top">
                <span>Nilai Persediaan</span>
                <span class="om-icon"><span class="material-symbols-outlined">inventory_2</span></span>
            </div>
            <div class="om-value"><strong id="metric-value">Rp 0</strong></div>
            <div class="om-foot"><span class="material-symbols-outlined">info</span>Estimasi nilai stok</div>
        </article>

        <article class="owner-card owner-metric">
            <div class="om-top">
                <span>Stok Menipis</span>
                <span class="om-icon"><span class="material-symbols-outlined">inventory_2</span></span>
            </div>
            <div class="om-value"><strong id="metric-low">0</strong></div>
            <div class="om-foot"><span class="material-symbols-outlined">info</span>Bahan prioritas pembelian</div>
        </article>

        <article class="owner-card owner-metric">
            <div class="om-top">
                <span>Aset Tetap</span>
                <span class="om-icon"><span class="material-symbols-outlined">inventory_2</span></span>
            </div>
            <div class="om-value"><strong id="metric-assets">0</strong></div>
            <div class="om-foot"><span class="material-symbols-outlined">info</span>Aset tetap tercatat</div>
        </article>
    </section>

    {{-- TABEL INVENTARIS --}}
    <section class="owner-card">
        <div class="owner-toolbar">
            <label class="owner-search">
                <span class="material-symbols-outlined">search</span>
                <input id="owner-search" placeholder="Cari nama atau kode inventaris...">
            </label>

            <div class="owner-filters" data-filters>
                <button type="button" class="owner-filter active" data-filter="all">Semua</button>
                <button type="button" class="owner-filter" data-filter="bahan">Bahan Baku</button>
                <button type="button" class="owner-filter" data-filter="aset">Aset Tetap</button>
                <button type="button" class="owner-filter" data-filter="low">Perlu Perhatian</button>
            </div>
        </div>

        <div class="owner-table-wrap">
            <table class="owner-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Inventaris</th>
                        <th>Kategori</th>
                        <th>Jumlah</th>
                        <th>Minimum</th>
                        <th>Lokasi</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody id="inventory-body"></tbody>
            </table>
        </div>

        <div class="owner-table-footer" id="inventory-pagination"></div>
    </section>

    {{-- PENGAJUAN PEMBELIAN --}}
    <section class="owner-card" style="margin-top:15px">
        <div class="owner-panel" style="padding-bottom:8px">
            <div class="owner-panel-heading">
                <div>
                    <h2>Pengajuan Pembelian Bahan</h2>
                    <p>Pengajuan Produksi yang memerlukan keputusan Owner.</p>
                </div>
                <span class="owner-badge orange" id="purchase-count"></span>
            </div>
        </div>

        <div class="owner-table-wrap">
            <table class="owner-table">
                <thead>
                    <tr>
                        <th>No. Pengajuan</th>
                        <th>Bahan</th>
                        <th>Jumlah</th>
                        <th>Supplier</th>
                        <th>Pengaju</th>
                        <th>Alasan</th>
                        <th>Status</th>
                        <th>Aksi Owner</th>
                    </tr>
                </thead>
                <tbody id="purchase-body"></tbody>
            </table>
        </div>

        <div class="owner-table-footer" id="purchase-pagination"></div>
    </section>

    {{-- RIWAYAT --}}
    <section class="owner-card" style="margin-top:15px">
        <div class="owner-panel" style="padding-bottom:8px">
            <div class="owner-panel-heading">
                <div>
                    <h2>Riwayat Perubahan Inventaris</h2>
                    <p>Catatan penambahan, penyesuaian, dan penghapusan.</p>
                </div>

                <button
                    type="button"
                    class="owner-btn-light"
                    id="toggle-history"
                    aria-expanded="false"
                    aria-controls="history-content">
                    Tampilkan Riwayat
                </button>
            </div>
        </div>

        <div id="history-content" hidden>
            <div class="owner-table-wrap">
                <table class="owner-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Inventaris</th>
                            <th>Aktivitas</th>
                            <th>Sebelum</th>
                            <th>Sesudah</th>
                            <th>Alasan</th>
                            <th>Pengguna</th>
                        </tr>
                    </thead>
                    <tbody id="history-body"></tbody>
                </table>
            </div>

            <div class="owner-table-footer" id="history-pagination"></div>
        </div>
    </section>

    <p class="owner-muted" style="margin-top:12px">
        Mode demo: perubahan tersimpan di browser, bukan database.
    </p>

    {{-- POPUP TAMBAH / PENYESUAIAN --}}
    <div class="owner-modal" id="inventory-modal">
        <div class="owner-modal-backdrop" data-close-modal></div>

        <section class="owner-modal-content">
            <button type="button" class="owner-modal-close" data-close-modal>
                <span class="material-symbols-outlined">close</span>
            </button>

            <h2 id="modal-title" style="font-size:16px;font-weight:700">
                Tambah Inventaris
            </h2>

            <form class="owner-form-grid" id="inventory-form">
                <div class="owner-field">
                    <label>Kode Inventaris</label>
                    <input name="code" required placeholder="BHN-009">
                </div>

                <div class="owner-field">
                    <label>Nama Inventaris</label>
                    <input name="name" required placeholder="Nama bahan / aset">
                </div>

                <div class="owner-field">
                    <label>Kategori</label>
                    <select name="category" required>
                        <option value="Bahan Baku">Bahan Baku</option>
                        <option value="Aksesori">Aksesori</option>
                        <option value="Packing">Packing</option>
                        <option value="Aset Tetap">Aset Tetap</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <div class="owner-field">
                    <label>Satuan</label>
                    <select name="unit" required>
                        <option value="meter">Meter</option>
                        <option value="pcs">Pcs</option>
                        <option value="unit">Unit</option>
                        <option value="roll">Roll</option>
                        <option value="kg">Kg</option>
                        <option value="box">Box</option>
                    </select>
                </div>

                <div class="owner-field">
                    <label>Jumlah</label>
                    <input name="qty" type="number" min="0" step="any" required>
                </div>

                <div class="owner-field">
                    <label>Minimum</label>
                    <input name="minimum" type="number" min="0" step="any" value="0" required>
                </div>

                <div class="owner-field">
                    <label>Harga Satuan</label>
                    <input name="price" type="number" min="0" value="0" required>
                </div>

                <div class="owner-field">
                    <label>Lokasi</label>
                    <input name="location" required placeholder="Rak / Workshop">
                </div>

                <div class="owner-field full">
                    <label>Alasan Penyesuaian</label>
                    <textarea
                        name="reason"
                        rows="2"
                        required
                        placeholder="Contoh: stok masuk, pemakaian, atau perbaikan"></textarea>
                </div>

                <div class="owner-modal-actions full">
                    <button type="button" class="owner-btn-light" data-close-modal>Batal</button>
                    <button type="submit" class="owner-btn">Simpan Demo</button>
                </div>
            </form>
        </section>
    </div>

</main>

@vite('resources/js/owner/inventaris.js')

@endsection