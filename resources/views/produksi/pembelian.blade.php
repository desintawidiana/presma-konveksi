@extends('layout.produksi')
@section('title','Pembelian Bahan | Presma Operations')
@section('breadcrumb','Pembelian Bahan')
@section('content')
<main class="produksi-main" data-purchase-page><div class="produksi-page-heading"><div><h1>Pembelian Bahan</h1><p>Catat kebutuhan bahan tambahan berdasarkan stok minimum dan kebutuhan Work Order.</p></div><span class="produksi-chip">Akses: Tim Produksi / Runner</span></div>
<div class="produksi-metrics"><article class="produksi-metric"><div>Pengajuan Bulan Ini <span class="material-symbols-outlined">receipt_long</span></div><strong id="purchase-total">0</strong><p>Pengajuan tercatat</p></article><article class="produksi-metric"><div>Menunggu Penerimaan <span class="material-symbols-outlined">local_shipping</span></div><strong id="purchase-wait">0</strong><p>Disetujui, barang belum diterima</p></article><article class="produksi-metric"><div>Sudah Diterima <span class="material-symbols-outlined">task_alt</span></div><strong id="purchase-done">0</strong><p>Siap digunakan produksi</p></article><article class="produksi-metric"><div>Estimasi Pengeluaran <span class="material-symbols-outlined">payments</span></div><strong id="purchase-spend" style="font-size:23px">Rp 0</strong><p>Total pembelian yang tidak ditolak</p></article></div>
<div class="produksi-detail-grid"><section class="produksi-panel"><div class="produksi-panel-heading"><div><h2>Form Pencatatan Pembelian</h2><p>Runner mengisi data setelah pembelian dilakukan / diajukan</p></div></div><form id="purchase-form" class="produksi-form"><div class="produksi-form-grid"><label>Nama bahan<select name="item" id="purchase-item" required><option value="">Pilih bahan</option></select></label><label id="new-material-box" hidden>Nama bahan baru<input name="new_name" id="purchase-new-name" placeholder="Contoh: Benang Jahit Hitam"></label><label>Jumlah<input name="qty" type="number" min="1" required placeholder="Contoh: 25"></label><label>Satuan<select name="unit" id="purchase-unit" disabled><option>meter</option><option>pcs</option><option>cone</option><option>roll</option></select></label><label>Harga total (Rp)<input name="price" type="number" min="1" required placeholder="Contoh: 450000"></label><label>Supplier / Toko<input name="supplier" list="supplier-list" required placeholder="Nama supplier atau toko"><datalist id="supplier-list"></datalist></label><label>Tanggal pembelian<input name="date" type="date" required></label><label class="full">Kebutuhan untuk Work Order<select name="wo" id="purchase-wo"><option value="">Restock persediaan umum</option></select></label><label class="full">Catatan<textarea name="note" rows="2" placeholder="Alasan pembelian / detail bahan"></textarea></label></div><div class="produksi-form-actions"><span class="text-xs text-[#766d6d]">Pengajuan menunggu persetujuan Owner.</span><button class="produksi-btn-primary" type="submit"><span class="material-symbols-outlined">save</span>Simpan Pembelian</button></div><p id="purchase-feedback" class="text-xs mt-3" aria-live="polite"></p></form></section>
<section class="produksi-panel"><div class="produksi-panel-heading"><div><h2>Alur Pembelian Bahan</h2><p>Urutan kerja sesuai peran Tim Produksi</p></div></div><ol class="purchase-steps"><li><b>1</b><div><strong>Identifikasi kebutuhan</strong><small>Runner memeriksa stok minimum dan kebutuhan WO yang sudah ACC.</small></div></li><li><b>2</b><div><strong>Pengajuan pembelian</strong><small>Runner mencatat bahan, jumlah, harga, dan supplier. Status awal: Diajukan.</small></div></li><li><b>3</b><div><strong>Persetujuan Owner</strong><small>Owner menyetujui atau menolak pengajuan pembelian.</small></div></li><li><b>4</b><div><strong>Penerimaan & pembaruan stok</strong><small>Tim Produksi memeriksa barang dan mencatat jumlah diterima. Stok bertambah otomatis.</small></div></li></ol><div class="produksi-note">Pencatatan di halaman ini tersimpan ke database. Stok baru bertambah setelah pembelian berstatus Diterima.</div></section></div>
<section class="produksi-panel mt-5"><div class="produksi-panel-heading"><div><h2>Riwayat Pembelian</h2><p>Pengajuan dan penerimaan pembelian bahan</p></div></div><div class="produksi-table-wrap"><table class="produksi-table"><thead><tr><th>Tanggal</th><th>Bahan</th><th>Jumlah</th><th>Supplier</th><th>Total</th><th>Work Order / Kebutuhan</th><th>Status</th><th>Aksi</th></tr></thead><tbody id="purchase-rows"><tr><td colspan="8" class="produksi-empty">Memuat data pembelian...</td></tr></tbody></table></div></section></main>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';
 const api=async(url,opt={})=>{
  const r=await fetch(url,{credentials:'same-origin',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},...opt});
  const j=await r.json().catch(()=>({}));
  if(!r.ok){const first=j.errors?Object.values(j.errors)[0]?.[0]:null;throw new Error(first||j.message||`Permintaan gagal (${r.status})`);}
  return j;
 };
 const $=id=>document.getElementById(id);
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const fmt=n=>Number(n).toLocaleString('id-ID',{maximumFractionDigits:2});
 const rupiah=n=>'Rp '+Number(n||0).toLocaleString('id-ID',{maximumFractionDigits:0});
 const today=()=>new Date().toLocaleDateString('en-CA');
 const tgl=d=>{const x=new Date(String(d).slice(0,10)+'T00:00:00');return isNaN(x)?esc(d):x.toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'});};
 const kodePb=p=>`PB-${String(p.tanggal).slice(0,4)}-${String(p.id).padStart(3,'0')}`;
 const STATUS={DIAJUKAN:['Diajukan',''],DISETUJUI:['Disetujui','blue'],DITOLAK:['Ditolak','red'],DITERIMA:['Diterima','blue']};
 const UNIT=['meter','pcs','cone','roll'];
 let rows=[],bahan=[],wos=[];

 const pesan=(teks,ok)=>{const el=$('purchase-feedback');el.textContent=teks;el.style.color=ok?'#27633b':'#b42318';};

 const isiPilihan=(supplier)=>{
  const sel=$('purchase-item'),old=sel.value;
  sel.innerHTML='<option value="">Pilih bahan</option>'+bahan.map(b=>`<option value="${b.id}">${esc([b.nama,b.warna].filter(Boolean).join(' '))} (${esc(b.satuan)})</option>`).join('')+'<option value="__baru">Bahan lainnya (tambah bahan baru)</option>';
  sel.value=old;
  if(supplier)$('supplier-list').innerHTML=supplier.map(s=>`<option value="${esc(s.nama)}"></option>`).join('');
  const w=$('purchase-wo'),oldW=w.value;
  w.innerHTML='<option value="">Restock persediaan umum</option>'+wos.map(o=>`<option value="${o.pesanan_id}">WO-${esc(o.pesanan_id)} · ${esc(o.kode_order)} · ${esc(o.produk)} (${fmt(o.jumlah)} pcs)</option>`).join('');
  w.value=oldW;
 };

 const aturSatuan=()=>{
  const v=$('purchase-item').value,unit=$('purchase-unit'),box=$('new-material-box'),nm=$('purchase-new-name');
  const baru=v==='__baru';
  box.hidden=!baru;nm.required=baru;
  const b=bahan.find(x=>String(x.id)===v);
  const opsi=[...UNIT];if(b&&!opsi.includes(b.satuan))opsi.push(b.satuan);
  unit.innerHTML=opsi.map(u=>`<option>${esc(u)}</option>`).join('');
  unit.disabled=!baru;
  if(b)unit.value=b.satuan;
 };

 const render=()=>{
  const bulan=today().slice(0,7);
  $('purchase-total').textContent=rows.filter(p=>String(p.tanggal).slice(0,7)===bulan).length;
  $('purchase-wait').textContent=rows.filter(p=>p.status==='DISETUJUI').length;
  $('purchase-done').textContent=rows.filter(p=>p.status==='DITERIMA').length;
  $('purchase-spend').textContent=rupiah(rows.filter(p=>p.status!=='DITOLAK').reduce((a,p)=>a+Number(p.total_pembelian||0),0));
  $('purchase-rows').innerHTML=rows.map(p=>{
   const [label,kelas]=STATUS[p.status]||[p.status,''];
   const bahanCell=p.item.map(i=>`<b>${esc([i.bahan,i.warna].filter(Boolean).join(' '))}</b>`).join('<br>')+`<span class="subtext">${esc(kodePb(p))}</span>`;
   const jumlahCell=p.item.map(i=>`${fmt(i.jumlah)} ${esc(i.satuan)}${i.jumlah_diterima!==null&&Number(i.jumlah_diterima)!==Number(i.jumlah)?` <small>(diterima ${fmt(i.jumlah_diterima)})</small>`:''}`).join('<br>');
   const wo=p.pesanan_id?`WO-${esc(p.pesanan_id)}${p.kode_order?' · '+esc(p.kode_order):''}`:(esc(p.keterangan)||'Restock umum');
   const aksi=p.status==='DISETUJUI'
    ?`<div data-terima-box="${p.id}">${p.item.map(i=>`<input type="number" min="0" step="any" value="${esc(i.jumlah)}" data-item="${i.id}" style="width:84px" title="Jumlah diterima: ${esc(i.bahan)}">`).join(' ')} <button type="button" class="produksi-btn-primary" data-terima="${p.id}">Terima Barang</button></div>`
    :'-';
   return `<tr><td>${tgl(p.tanggal)}</td><td>${bahanCell}</td><td>${jumlahCell}</td><td>${esc(p.supplier||'-')}</td><td>${rupiah(p.total_pembelian)}</td><td>${wo}</td><td><span class="produksi-status ${kelas}">${label}</span></td><td>${aksi}</td></tr>`;
  }).join('')||'<tr><td colspan="8" class="produksi-empty">Belum ada pembelian tercatat.</td></tr>';
 };

 const muat=async()=>{
  const [p,o]=await Promise.all([api('/api/pembelian'),api('/api/pembelian/opsi')]);
  rows=p.data||[];bahan=o.bahan||[];
  isiPilihan(o.supplier||[]);aturSatuan();render();
 };
 const muatWo=async()=>{try{wos=(await api('/api/antrian-produksi')).data||[];}catch(e){wos=[];}isiPilihan();};

 $('purchase-item').addEventListener('change',aturSatuan);

 $('purchase-form').addEventListener('submit',async e=>{
  e.preventDefault();
  const form=e.currentTarget,btn=form.querySelector('button[type=submit]');
  const d=Object.fromEntries(new FormData(form));
  const baru=d.item==='__baru';
  const item=baru
   ?{bahan_nama:(d.new_name||'').trim(),satuan:$('purchase-unit').value,jumlah:Number(d.qty),harga_total:Number(d.price)}
   :{bahan_id:Number(d.item),jumlah:Number(d.qty),harga_total:Number(d.price)};
  btn.disabled=true;
  try{
   await api('/api/pembelian',{method:'POST',body:JSON.stringify({tanggal:d.date,supplier_nama:(d.supplier||'').trim(),pesanan_id:d.wo?Number(d.wo):null,keterangan:d.note||null,item:[item]})});
   await muat();
   pesan('Pengajuan pembelian tersimpan dan menunggu persetujuan Owner.',true);
   form.reset();form.elements.date.value=today();aturSatuan();
  }catch(err){pesan(err.message,false);}
  finally{btn.disabled=false;}
 });

 $('purchase-rows').addEventListener('click',async e=>{
  const b=e.target.closest('button[data-terima]');if(!b)return;
  const id=b.dataset.terima,box=b.closest('[data-terima-box]');
  const item=[...box.querySelectorAll('input[data-item]')].map(i=>({id:Number(i.dataset.item),jumlah_diterima:Number(i.value)}));
  b.disabled=true;
  try{
   await api(`/api/pembelian/${id}/terima`,{method:'POST',body:JSON.stringify({item})});
   await muat();
   pesan('Penerimaan tercatat. Stok bahan sudah bertambah.',true);
  }catch(err){pesan(err.message,false);b.disabled=false;}
 });

 $('purchase-form').elements.date.value=today();
 muat().catch(err=>{$('purchase-rows').innerHTML=`<tr><td colspan="8" class="produksi-empty">Gagal memuat data pembelian: ${esc(err.message)}</td></tr>`;});
 muatWo();
});
</script>
@endsection
