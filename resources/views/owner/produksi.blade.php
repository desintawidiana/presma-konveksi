@extends('layout.owner')
@section('title','Monitoring Produksi | Owner')
@section('content')
@vite('resources/css/owner/produksi.css')

<main class="owner-main" data-owner-table-page>
 <div class="owner-page-heading"><div><h1>Monitoring Produksi</h1><p>Pantau tahapan pekerjaan, PIC setiap proses, dan ketepatan deadline.</p></div><a href="{{ route('owner.tracking') }}" class="owner-btn-light"><span class="material-symbols-outlined">near_me</span>Lihat Tracking</a></div>
 <section class="owner-grid owner-metrics">
  <article class="owner-card owner-metric"><div class="om-top"><span>Work Order Aktif</span><span class="om-icon"><span class="material-symbols-outlined">precision_manufacturing</span></span></div><div class="om-value"><strong id="p-aktif">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span>Sudah diteruskan dan dikerjakan</div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Tahap Jahit</span><span class="om-icon"><span class="material-symbols-outlined">precision_manufacturing</span></span></div><div class="om-value"><strong id="p-jahit">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span>Pesanan sedang dijahit</div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Menunggu QC</span><span class="om-icon"><span class="material-symbols-outlined">precision_manufacturing</span></span></div><div class="om-value"><strong id="p-qc">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span>Perlu pemeriksaan kualitas</div></article>
  <article class="owner-card owner-metric"><div class="om-top"><span>Mendekati Deadline</span><span class="om-icon"><span class="material-symbols-outlined">precision_manufacturing</span></span></div><div class="om-value"><strong id="p-dekat">-</strong></div><div class="om-foot"><span class="material-symbols-outlined">info</span>Deadline dalam 3 hari atau terlewat</div></article>
 </section>
 <section class="owner-card"><div class="owner-toolbar"><label class="owner-search"><span class="material-symbols-outlined">search</span><input id="owner-search" placeholder="Cari order, produk, atau PIC..."></label><div class="owner-filters" data-filters><button class="owner-filter active" data-filter="all">Semua</button><button class="owner-filter" data-filter="berjalan">Berjalan</button><button class="owner-filter" data-filter="qc">Menunggu QC</button><button class="owner-filter" data-filter="packing">Packing</button></div></div>
 <div class="owner-table-wrap"><table class="owner-table" id="owner-data-table"><thead><tr><th>Pesanan / WO</th><th>Produk</th><th>Tahap Saat Ini</th><th>PIC Tahap</th><th>Progres</th><th>Deadline</th><th>Status</th></tr></thead><tbody id="p-rows"><tr><td colspan="7">Memuat data...</td></tr></tbody></table></div><div class="owner-table-footer"><span id="p-footer">&nbsp;</span><span>PIC berdasarkan penanggung jawab yang dicatat Produksi</span></div></section>
</main>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const $=id=>document.getElementById(id);
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const fmt=n=>Number(n).toLocaleString('id-ID',{maximumFractionDigits:2});
 const tgl=d=>{if(!d)return 'Belum ditentukan';const x=new Date(String(d).slice(0,10)+'T00:00:00');return isNaN(x)?esc(d):x.toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'});};
 const kls={berjalan:'blue',qc:'orange',packing:'green'};
 (async()=>{
  try{
   const r=await fetch('/api/owner/produksi',{credentials:'same-origin',headers:{'Accept':'application/json'}});
   const j=await r.json().catch(()=>({}));
   if(!r.ok)throw new Error(j.message||`Permintaan gagal (${r.status})`);
   const s=j.ringkasan;
   $('p-aktif').textContent=s.wo_aktif;$('p-jahit').textContent=s.tahap_jahit;$('p-qc').textContent=s.menunggu_qc;$('p-dekat').textContent=s.mendekati_deadline;
   $('p-rows').innerHTML=j.data.map(o=>`<tr data-state="${esc(o.state)}"><td class="owner-code">${esc(o.kode_order)}<span class="owner-subtext">${esc(o.nomor_wo||'WO-'+o.pesanan_id)}</span></td><td><strong>${esc(o.produk)}</strong><span class="owner-subtext">${fmt(o.jumlah)} pcs · ${esc(o.customer)}${o.instansi?' · '+esc(o.instansi):''}</span></td><td>${esc(o.tahap_saat_ini)}</td><td>${esc(o.pic||'-')}</td><td><div class="owner-progress"><span style="width:${o.progres}%"></span></div><span class="owner-subtext">${o.progres}%</span></td><td>${tgl(o.deadline)}${o.terlambat?'<span class="owner-subtext" style="color:#b42318">Terlambat</span>':''}</td><td><span class="owner-badge ${kls[o.state]||'blue'}">${esc(o.status)}</span></td></tr>`).join('')||'<tr><td colspan="7">Belum ada Work Order yang diteruskan ke Produksi.</td></tr>';
   $('p-footer').textContent=`Menampilkan ${j.data.length} dari ${j.data.length} pesanan`;
  }catch(err){$('p-rows').innerHTML=`<tr><td colspan="7">Gagal memuat data: ${esc(err.message)}</td></tr>`;}
 })();
});
</script>
@endsection
