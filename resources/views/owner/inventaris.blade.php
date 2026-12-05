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

    <p id="inv-msg" style="font-size:12px;margin:0 0 10px" aria-live="polite"></p>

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
            <div class="om-foot"><span class="material-symbols-outlined">info</span>Stok × harga pembelian terakhir</div>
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
                <input id="owner-search" placeholder="Cari nama, kode, atau kategori...">
            </label>

            <div class="owner-filters" data-filters>
                <button type="button" class="owner-filter active" data-filter="all">Semua</button>
                <button type="button" class="owner-filter" data-filter="bahan">Bahan Baku</button>
                <button type="button" class="owner-filter" data-filter="aset">Aset Tetap</button>
                <button type="button" class="owner-filter" data-filter="low">Perlu Perhatian</button>
            </div>

            <div class="owner-stage-filter">
                <label for="stage-filter">Kategori penggunaan</label>
                <select id="stage-filter" aria-describedby="stage-hint">
                    <option value="all">Semua tahap</option>
                </select>
            </div>
        </div>
        <p class="owner-stage-hint" id="stage-hint" hidden></p>

        <div class="owner-table-wrap">
            <table class="owner-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Inventaris</th>
                        <th>Jenis Bahan</th>
                        <th>Penggunaan</th>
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
                        <th>Penggunaan</th>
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
                    <p>Perubahan stok, penambahan, perubahan data, dan penonaktifan.</p>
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
        Data dari database. Jumlah stok tidak diubah langsung: perubahan dicatat sebagai stok opname lengkap dengan alasannya.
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
                    <label for="f-tipe">Jenis</label>
                    <select name="tipe" id="f-tipe" required>
                        <option value="bahan">Bahan / Persediaan</option>
                        <option value="aset">Aset Tetap (mesin, alat)</option>
                    </select>
                </div>

                <div class="owner-field">
                    <label for="f-nama">Nama</label>
                    <input name="nama" id="f-nama" required maxlength="150" placeholder="Nama bahan / aset">
                </div>

                <div class="owner-field" data-for="bahan">
                    <label for="f-warna">Warna</label>
                    <input name="warna" id="f-warna" maxlength="50" placeholder="Contoh: Navy (boleh kosong)">
                </div>

                <div class="owner-field" data-for="bahan">
                    <label for="f-kategori-penggunaan">Kategori penggunaan</label>
                    <select name="kategori_penggunaan" id="f-kategori-penggunaan" required>
                        <option value="UMUM">Umum / Persediaan</option>
                        <option value="CUTTING">Cutting</option><option value="JAHIT">Jahit</option>
                        <option value="BORDIR">Bordir</option><option value="SABLON">Sablon</option>
                        <option value="FINISHING">Finishing</option><option value="PACKING">Packing</option>
                    </select>
                </div>

                <div class="owner-field" data-for="bahan">
                    <label for="f-jenis">Kategori</label>
                    <input name="jenis_bahan" id="f-jenis" list="f-jenis-list" maxlength="50" placeholder="Kain, Aksesori, Packing...">
                    <datalist id="f-jenis-list">
                        <option value="Kain"></option>
                        <option value="Aksesori"></option>
                        <option value="Packing"></option>
                        <option value="Benang"></option>
                        <option value="Plastik"></option>
                        <option value="Lainnya"></option>
                    </datalist>
                </div>

                <div class="owner-field">
                    <label for="f-satuan">Satuan</label>
                    <select name="satuan" id="f-satuan" required>
                        <option value="meter">Meter</option>
                        <option value="pcs">Pcs</option>
                        <option value="unit">Unit</option>
                        <option value="roll">Roll</option>
                        <option value="kg">Kg</option>
                        <option value="box">Box</option>
                    </select>
                </div>

                <div class="owner-field">
                    <label for="f-jumlah" id="lbl-jumlah">Jumlah</label>
                    <input name="jumlah" id="f-jumlah" type="number" min="0" step="any" required>
                </div>

                <div class="owner-field" data-for="bahan">
                    <label for="f-minimum">Stok Minimum</label>
                    <input name="stok_minimum" id="f-minimum" type="number" min="0" step="any" value="0" required>
                </div>

                <div class="owner-field" data-for="bahan">
                    <label for="f-penting">Prioritas pembelian</label>
                    <select name="penting" id="f-penting">
                        <option value="0">Tidak prioritas</option>
                        <option value="1">Penting</option>
                    </select>
                </div>

                <div class="owner-field" data-for="aset">
                    <label for="f-kondisi">Kondisi</label>
                    <select name="kondisi" id="f-kondisi">
                        <option value="BAIK">Baik</option>
                        <option value="PERLU_SERVIS">Perlu servis</option>
                        <option value="RUSAK">Rusak</option>
                    </select>
                </div>

                <div class="owner-field">
                    <label for="f-lokasi">Lokasi</label>
                    <input name="lokasi" id="f-lokasi" maxlength="50" placeholder="Rak A1 / Workshop">
                </div>

                <div class="owner-field full">
                    <label for="f-alasan" id="lbl-alasan">Alasan</label>
                    <textarea name="alasan" id="f-alasan" rows="2" required maxlength="255"
                        placeholder="Contoh: stok awal, hasil hitung fisik, atau perbaikan data"></textarea>
                </div>

                <p class="full" id="inv-error" role="alert" hidden style="font-size:12px;margin:0;color:#b42318"></p>

                <div class="owner-modal-actions full">
                    <button type="button" class="owner-btn-light" data-close-modal>Batal</button>
                    <button type="submit" class="owner-btn" id="inv-submit">Simpan</button>
                </div>
            </form>
        </section>
    </div>

</main>

@vite('resources/js/owner/inventaris.js')

@endsection