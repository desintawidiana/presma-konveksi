@extends('layout.owner')

@section('title', 'Laporan & Analitik | Owner')

@section('content')
<style>
.analytics {
    max-width: 1600px;
    margin: 0 auto;
    padding: 88px 24px 32px;
    box-sizing: border-box;
    font-family: inherit;
    font-size: 13px;
    color: #302b2b;
}

.analytics [hidden] {
    display: none !important;
}

.analytics h1 {
    font-size: 24px;
    font-weight: 700;
    margin: 0 0 12px;
}

.analytics h2 {
    font-size: 18px;
    font-weight: 600;
    margin: 0 0 10px;
}

.analytics h3 {
    font-size: 14px;
    font-weight: 600;
    margin: 0 0 12px;
}

.analytics .toolbar {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
    margin: 12px 0;
}

.analytics .main-tabs {
    border-bottom: 1px solid #e3dddd;
    padding-bottom: 10px;
    margin-top: 0;
}

.analytics button,
.analytics select,
.analytics input {
    font: inherit;
    font-size: 13px;
    border: 1px solid #ddd5d5;
    border-radius: 7px;
    padding: 8px 12px;
    background: #fff;
    color: #443737;
    box-sizing: border-box;
}

.analytics button {
    color: #870e12;
    font-weight: 600;
    cursor: pointer;
}

.analytics button:hover,
.analytics .main-tabs button.active {
    background: #870e12;
    color: #fff;
}

.analytics .metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin: 16px 0;
}

.analytics .panel,
.analytics .metric {
    background: #fff;
    border: 1px solid #dedada;
    border-radius: 12px;
    padding: 16px;
    box-shadow: 0 2px 6px #3b151508;
    box-sizing: border-box;
    min-width: 0;
}

.analytics .metric {
    border-top: 3px solid #8b1013;
}

.analytics .metric strong {
    display: block;
    font-size: 22px;
    line-height: 1.25;
    margin: 8px 0;
    color: #282323;
    overflow-wrap: anywhere;
}

.analytics .muted {
    color: #776d6d;
    font-size: 12px;
}

.analytics .charts {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 12px;
}

.analytics .panel {
    margin-top: 12px;
}

.analytics .track {
    height: 6px;
    background: #f3e5e5;
    border-radius: 8px;
    overflow: hidden;
}

.analytics .bar {
    height: 100%;
    background: #870e12;
    border-radius: 8px;
}

.analytics .pcs-chart {
    display: flex;
    align-items: flex-end;
    gap: 12px;
    height: 180px;
    border-bottom: 1px solid #e4dada;
    padding: 8px 6px 0;
}

.analytics .pcs-col {
    flex: 1;
    min-width: 0;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    align-items: center;
    gap: 5px;
    font-size: 11px;
    color: #665858;
}

.analytics .pcs-col i {
    display: block;
    width: 65%;
    background: #870e12;
    border-radius: 5px 5px 0 0;
    min-height: 4px;
}

.analytics .pcs-col b {
    color: #870e12;
}

.analytics .pcs-col small {
    padding-bottom: 6px;
}

/* Tabel Laporan Kegiatan */
#activityReport {
    width: 100%;
    min-width: 0;
}

#activityReport .report-table-scroll {
    display: block;
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    margin-top: 12px;
    -webkit-overflow-scrolling: touch;
}

#activityReport table {
    width: 100%;
    min-width: 1200px;
    border-collapse: collapse;
    table-layout: auto;
    font-size: 13px;
}

#activityReport th,
#activityReport td {
    padding: 12px 16px;
    text-align: left;
    vertical-align: middle;
    border-bottom: 1px solid #eee6e6;
}

#activityReport th {
    background: #f8f5f5;
    color: #694e4e;
    font-weight: 600;
    white-space: nowrap;
}

#activityReport th:nth-child(1),
#activityReport td:nth-child(1),
#activityReport th:nth-child(6),
#activityReport td:nth-child(6),
#activityReport th:nth-child(7),
#activityReport td:nth-child(7),
#activityReport th:nth-child(8),
#activityReport td:nth-child(8) {
    white-space: nowrap;
}

#activityReport th:nth-child(5),
#activityReport td:nth-child(5) {
    min-width: 180px;
}

#activityReport tbody tr:hover {
    background: #fcf8f8;
}

@media (max-width: 900px) {
    .analytics .metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .analytics .charts {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 520px) {
    .analytics {
        padding: 80px 12px 20px;
    }

    .analytics .metrics {
        grid-template-columns: 1fr;
    }
}
</style>

<main class="analytics">

    <div class="toolbar main-tabs">
        <button id="tabOverview" onclick="switchView(false)">
            Dashboard Analitik
        </button>
        <button id="tabActivity" onclick="switchView(true)">
            Laporan Kegiatan
        </button>
    </div>

    <div id="overview">
        <h1>Laporan & Analitik</h1>

        <div class="toolbar">
            <label for="month">Periode</label>
            <input type="month" id="month">
            <button id="save">Unduh CSV</button>
        </div>

        <div class="metrics" id="metrics"></div>

        <div class="charts">
            <section class="panel">
                <h3>Penjualan per CS</h3>
                <div id="bars"></div>
            </section>

            <section class="panel">
                <h3>Ringkasan operasional</h3>
                <div id="activity"></div>
            </section>
        </div>

        <section class="panel">
            <h3>Perbandingan Penjualan Bulanan (PCS)</h3>
            <div id="pcsChart" class="pcs-chart"></div>
        </section>
    </div>

    <section id="activityReport" class="panel" hidden>
        <h2>Laporan Seluruh Kegiatan</h2>
        <p class="muted">Rekap lintas operasional · dari database. Penjualan mencatat nilai order; uang masuk ada pada baris Keuangan.</p>

        <div class="toolbar">
            <input type="month" id="activityMonth">

            <select id="activityType">
                <option value="all">Semua kegiatan</option>
                <option value="Penjualan">Penjualan</option>
                <option value="Pembelian">Pembelian</option>
                <option value="Stok">Stok</option>
                <option value="Produksi">Produksi</option>
                <option value="Keuangan">Keuangan</option>
            </select>

            <button id="downloadActivity">Unduh Laporan CSV</button>
        </div>

        <div class="report-table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kegiatan</th>
                        <th>Petugas</th>
                        <th>Asal / Mitra</th>
                        <th>Nama kegiatan / barang</th>
                        <th>Jumlah</th>
                        <th>Nilai</th>
                        <th>Arus kas</th>
                    </tr>
                </thead>
                <tbody id="activityRows"></tbody>
            </table>
        </div>
    </section>

</main>

<script>
const $=id=>document.getElementById(id);
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const money=n=>'Rp '+Number(n||0).toLocaleString('id-ID',{maximumFractionDigits:0});
const cache={};
const ambil=async bulan=>{
    if(cache[bulan])return cache[bulan];
    const r=await fetch('/api/owner/laporan?bulan='+bulan,{credentials:'same-origin',headers:{'Accept':'application/json'}});
    const j=await r.json().catch(()=>({}));
    if(!r.ok)throw new Error(j.message||('Permintaan gagal ('+r.status+')'));
    return cache[bulan]=j;
};

function switchView(showActivity){
    $('overview').hidden=showActivity;
    $('activityReport').hidden=!showActivity;
    $('tabOverview').classList.toggle('active',!showActivity);
    $('tabActivity').classList.toggle('active',showActivity);
}

async function render(){
    const m=$('month').value;
    if(!m)return;
    try{
        const d=await ambil(m);
        const maks=Math.max(...d.pcs_bulanan.map(x=>x.pcs),1);
        $('pcsChart').innerHTML=d.pcs_bulanan.map(x=>{
            const label=new Date(x.bulan+'-01T12:00:00').toLocaleDateString('id-ID',{month:'short',year:'2-digit'});
            return `<div class="pcs-col"><b>${x.pcs} pcs</b><i style="height:${Math.max(x.pcs/maks*145,4)}px"></i><small>${label}</small></div>`;
        }).join('');

        $('metrics').innerHTML=[
            ['Penjualan (nilai order)',money(d.metrik.penjualan)],
            ['Pesanan',d.metrik.pesanan],
            ['Pembelian',money(d.metrik.pembelian)],
            ['Produksi selesai',d.metrik.produksi_selesai]
        ].map(r=>`<div class="metric"><span class="muted">${r[0]}</span><strong>${r[1]}</strong><span class="muted">Periode terpilih</span></div>`).join('');

        const terbesar=Math.max(...d.per_cs.map(c=>c.nilai),1);
        $('bars').innerHTML=d.per_cs.map(c=>`<div style="display:flex;justify-content:space-between;margin:16px 0 8px"><b>${esc(c.nama)}</b><strong>${money(c.nilai)}</strong></div><div class="track"><div class="bar" style="width:${c.nilai/terbesar*100}%"></div></div><span class="muted">${c.order} order · ${c.pcs} pcs</span>`).join('')
            ||'<p class="muted">Belum ada order yang dikonfirmasi pada periode ini.</p>';

        $('activity').innerHTML=[
            ['Pembelian diterima',d.ringkasan_kegiatan.pembelian],
            ['Aktivitas stok bahan',d.ringkasan_kegiatan.stok],
            ['Produksi selesai',d.ringkasan_kegiatan.produksi_selesai]
        ].map(r=>`<div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid #eee6e6"><span>${r[0]}</span><strong style="background:#f8e9e9;color:#870e12;border-radius:20px;padding:5px 12px">${r[1]}</strong></div>`).join('');
    }catch(e){
        $('bars').innerHTML='<p class="muted">Gagal memuat laporan: '+esc(e.message)+'</p>';
    }
}

async function aktivitas(){
    const type=$('activityType').value,month=$('activityMonth').value;
    if(!month)return[];
    const d=await ambil(month);
    return d.kegiatan.filter(r=>type==='all'||r.kegiatan===type);
}

async function renderActivity(){
    try{
        const rows=await aktivitas();
        $('activityRows').innerHTML=rows.map(r=>{
            const tanda=r.arus==='Pemasukan'?'+ ':r.arus==='Pengeluaran'?'− ':'';
            return `<tr><td>${esc(r.tanggal)}</td><td>${esc(r.kegiatan)}</td><td>${esc(r.petugas)}</td><td>${esc(r.mitra)}</td><td>${esc(r.nama)}</td><td>${esc(r.jumlah)}</td><td>${tanda}${money(r.nilai)}</td><td>${esc(r.arus)}</td></tr>`;
        }).join('')||'<tr><td colspan="8">Tidak ada kegiatan pada periode ini.</td></tr>';
    }catch(e){
        $('activityRows').innerHTML='<tr><td colspan="8">Gagal memuat laporan: '+esc(e.message)+'</td></tr>';
    }
}

function downloadCSV(filename,csv){
    const blob=new Blob(['\ufeff'+csv],{type:'text/csv;charset=utf-8'});
    const url=URL.createObjectURL(blob);
    const a=document.createElement('a');
    a.href=url;a.download=filename;a.click();
    URL.revokeObjectURL(url);
}
const kutip=v=>'"'+String(v).replaceAll('"','""')+'"';

$('activityType').onchange=renderActivity;
$('activityMonth').onchange=renderActivity;
$('month').onchange=render;

$('downloadActivity').onclick=async()=>{
    const rows=(await aktivitas()).map(r=>[r.tanggal,r.kegiatan,r.petugas,r.mitra,r.nama,r.jumlah,r.arus==='Pengeluaran'?-r.nilai:r.nilai,r.arus].map(kutip).join(','));
    downloadCSV('laporan-kegiatan-'+$('activityMonth').value+'.csv','Tanggal,Kegiatan,Petugas,Asal/Mitra,Nama kegiatan/barang,Jumlah,Nilai,Arus kas\n'+rows.join('\n'));
};

$('save').onclick=async()=>{
    const d=await ambil($('month').value);
    const csv='Periode,PCS\n'+d.pcs_bulanan.map(x=>x.bulan+','+x.pcs).join('\n')
        +'\n\nCS,Order,PCS,Nilai\n'+d.per_cs.map(c=>[c.nama,c.order,c.pcs,c.nilai].map(kutip).join(',')).join('\n');
    downloadCSV('laporan-penjualan-'+$('month').value+'.csv',csv);
};

const bulanIni=new Date().toLocaleDateString('en-CA').slice(0,7);
$('month').value=bulanIni;
$('activityMonth').value=bulanIni;
switchView(false);
render();
renderActivity();
</script>
@endsection
