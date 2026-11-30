@extends('layout.owner')
@section('title','Notifikasi | Owner')
@section('content')
<main class="owner-main">
 <div class="owner-page-heading"><div><h1>Notifikasi</h1><p>Informasi penting terkait pesanan, produksi, pembelian bahan, dan keuangan.</p></div><button class="owner-btn-light" id="notif-mark-all" type="button"><span class="material-symbols-outlined">done_all</span>Tandai Semua Dibaca</button></div>
 <section class="owner-card"><div class="owner-panel-heading" style="padding:16px 17px 0"><div><h2>Aktivitas Terbaru</h2><p>Notifikasi untuk Owner</p></div><span class="owner-badge red" id="owner-unread-count">0 belum dibaca</span></div>
  <div id="owner-notification-list"><p style="padding:16px 17px">Memuat notifikasi...</p></div>
 </section>
</main>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const $=id=>document.getElementById(id);
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const META={
  ORDER_BARU:['shopping_bag','Pesanan baru masuk'],
  PERLU_DILENGKAPI:['edit_note','Order perlu dilengkapi'],
  DEADLINE_DEKAT:['event_busy','Deadline pesanan mendekat'],
  PEMBAYARAN:['payments','Pembayaran belum lunas'],
  REVISI_QC:['verified','Revisi hasil QC'],
  ORDER_SELESAI:['task_alt','Pesanan selesai'],
  STOK_MENIPIS:['inventory_2','Stok bahan menipis'],
  PEMBELIAN_MENUNGGU:['inventory_2','Pengajuan pembelian bahan']
 };
 // Status "sudah dibaca" belum ada di database, jadi disimpan di browser ini.
 const KEY='presma-owner-notif-read-v2';
 let read=new Set();try{read=new Set(JSON.parse(localStorage.getItem(KEY)||'[]'));}catch(e){}
 const simpan=()=>{try{localStorage.setItem(KEY,JSON.stringify([...read]));}catch(e){}};
 let data=[];
 const render=()=>{
  const belum=data.filter(n=>!read.has(n.key)).length;
  $('owner-unread-count').textContent=`${belum} belum dibaca`;
  $('owner-notification-list').innerHTML=data.map(n=>{
   const [ikon,judul]=META[n.jenis]||['notifications',n.jenis];
   const sudah=read.has(n.key);
   return `<article class="owner-notification ${sudah?'':'unread'}" data-notif="${esc(n.key)}"><span class="material-symbols-outlined">${ikon}</span><div><b>${esc(judul)}</b><p>${esc(n.pesan)}</p></div>${sudah?'<span class="owner-badge">Dibaca</span>':`<button type="button" data-read="${esc(n.key)}">Tandai dibaca</button>`}</article>`;
  }).join('')||'<p style="padding:16px 17px">Tidak ada notifikasi saat ini.</p>';
 };
 $('owner-notification-list').addEventListener('click',e=>{const b=e.target.closest('button[data-read]');if(!b)return;read.add(b.dataset.read);simpan();render();});
 $('notif-mark-all').addEventListener('click',()=>{data.forEach(n=>read.add(n.key));simpan();render();});
 (async()=>{
  try{
   const r=await fetch('/api/notifikasi',{credentials:'same-origin',headers:{'Accept':'application/json'}});
   const j=await r.json().catch(()=>({}));
   if(!r.ok)throw new Error(j.message||`Permintaan gagal (${r.status})`);
   data=(j.data||[]).map(n=>({...n,key:`${n.jenis}:${n.pesanan_id}`}));
   render();
  }catch(err){$('owner-notification-list').innerHTML=`<p style="padding:16px 17px">Gagal memuat notifikasi: ${esc(err.message)}</p>`;}
 })();
});
</script>
@endsection
