document.addEventListener('DOMContentLoaded',()=>{
 // Skrip ini dimuat di semua halaman Produksi; hanya jalan di halaman Pembelian.
 if(!document.getElementById('purchase-rows'))return;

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
 const popup=(ok,judul,teks)=>window.produksiPopup?window.produksiPopup(ok,judul,teks):alert(`${judul}\n${teks}`);
 const STATUS={DIAJUKAN:['Diajukan',''],DISETUJUI:['Disetujui','blue'],DITOLAK:['Ditolak','red'],DITERIMA:['Diterima','blue']};
 const KATEGORI={PERSIAPAN:'Persiapan Bahan',CUTTING:'Cutting',JAHIT:'Jahit',BORDIR:'Bordir',SABLON:'Sablon',FINISHING:'Finishing',QC:'QC',PACKING:'Packing',UMUM:'Umum / Persediaan'};
 const SEMUA=['UMUM','PERSIAPAN']; // kategori yang menampilkan semua bahan
 const UNIT=['meter','pcs','cone','roll'];
 let rows=[],bahan=[],wos=[];

 const pesan=(teks,ok)=>{const el=$('purchase-feedback');el.textContent=teks;el.style.color=ok?'#27633b':'#b42318';};

 const namaBahan=b=>[b.nama,b.warna].filter(Boolean).join(' ');
 const labelBahan=b=>`${namaBahan(b)} (${b.satuan})`;
 // Saran bahan menyesuaikan kategori; bahan yang belum dipetakan tampil di semua kategori.
 const tersedia=()=>{const kat=$('purchase-category').value;return bahan.filter(b=>SEMUA.includes(kat)||!(b.kategori||[]).length||b.kategori.includes(kat));};
 // Pencocokan memakai SEMUA bahan agar bahan yang sudah ada tidak terdaftar ganda.
 const cari=()=>{
  const t=$('purchase-item-input').value.trim().toLowerCase();
  if(!t)return null;
  const persis=bahan.find(b=>labelBahan(b).toLowerCase()===t);
  if(persis)return persis;
  const sama=bahan.filter(b=>namaBahan(b).toLowerCase()===t);
  return sama.length===1?sama[0]:null;
 };

 const isiPilihan=(supplier)=>{
  $('purchase-item-list').innerHTML=tersedia().map(b=>`<option value="${esc(labelBahan(b))}"></option>`).join('');
  if(supplier)$('supplier-list').innerHTML=supplier.map(s=>`<option value="${esc(s.nama)}"></option>`).join('');
  const w=$('purchase-wo'),oldW=w.value;
  w.innerHTML='<option value="">Restock persediaan umum</option>'+wos.map(o=>`<option value="${o.pesanan_id}">WO-${esc(o.pesanan_id)} · ${esc(o.kode_order)} · ${esc(o.produk)} (${fmt(o.jumlah)} pcs)</option>`).join('');
  w.value=oldW;
 };

 // Nama bahan diketik: cocok dengan bahan terdaftar -> pakai bahan itu; tidak cocok -> bahan baru.
 const aturItem=()=>{
  const teks=$('purchase-item-input').value.trim(),b=cari(),unit=$('purchase-unit'),hint=$('purchase-item-hint');
  const baru=!!teks&&!b;
  $('purchase-item').value=b?String(b.id):(baru?'__baru':'');
  const sekarang=unit.value,opsi=[...UNIT];
  if(b&&!opsi.includes(b.satuan))opsi.push(b.satuan);
  unit.innerHTML=opsi.map(u=>`<option>${esc(u)}</option>`).join('');
  unit.disabled=!baru;
  if(b)unit.value=b.satuan;else if(opsi.includes(sekarang))unit.value=sekarang;
  hint.textContent=b?`Bahan terdaftar · stok ${fmt(b.stok_tersedia)} ${b.satuan}.`:baru?`"${teks}" belum terdaftar dan akan dibuat sebagai bahan baru. Pilih satuannya.`:'Ketik untuk mencari bahan, atau tulis nama bahan baru.';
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
   const kategoriCell=p.item.map(i=>esc(KATEGORI[i.kategori_penggunaan]||'-')).join('<br>');
   const jumlahCell=p.item.map(i=>`${fmt(i.jumlah)} ${esc(i.satuan)}${i.jumlah_diterima!==null&&Number(i.jumlah_diterima)!==Number(i.jumlah)?` <small>(diterima ${fmt(i.jumlah_diterima)})</small>`:''}`).join('<br>');
   const wo=p.pesanan_id?`WO-${esc(p.pesanan_id)}${p.kode_order?' · '+esc(p.kode_order):''}`:(esc(p.keterangan)||'Restock umum');
   const aksi=p.status==='DISETUJUI'
    ?`<div data-terima-box="${p.id}">${p.item.map(i=>`<input type="number" min="0" step="any" value="${esc(i.jumlah)}" data-item="${i.id}" style="width:84px" title="Jumlah diterima: ${esc(i.bahan)}">`).join(' ')} <button type="button" class="produksi-btn-primary" data-terima="${p.id}">Terima Barang</button></div>`
    :'-';
   return `<tr><td>${tgl(p.tanggal)}</td><td>${bahanCell}</td><td>${kategoriCell}</td><td>${jumlahCell}</td><td>${esc(p.supplier||'-')}</td><td>${rupiah(p.total_pembelian)}</td><td>${wo}</td><td><span class="produksi-status ${kelas}">${label}</span></td><td>${aksi}</td></tr>`;
  }).join('')||'<tr><td colspan="9" class="produksi-empty">Belum ada pembelian tercatat.</td></tr>';
 };

 const muat=async()=>{
  const [p,o]=await Promise.all([api('/api/pembelian'),api('/api/pembelian/opsi')]);
  rows=p.data||[];bahan=o.bahan||[];
  isiPilihan(o.supplier||[]);aturItem();render();
 };
 const muatWo=async()=>{try{wos=(await api('/api/antrian-produksi')).data||[];}catch(e){wos=[];}isiPilihan();};

 $('purchase-item-input').addEventListener('input',aturItem);
 $('purchase-item-input').addEventListener('change',aturItem);
 $('purchase-category').addEventListener('change',()=>{isiPilihan();aturItem();});

 $('purchase-form').addEventListener('submit',async e=>{
  e.preventDefault();
  const form=e.currentTarget,btn=form.querySelector('button[type=submit]');
  const d=Object.fromEntries(new FormData(form));
  const teks=$('purchase-item-input').value.trim(),b=cari();
  pesan('',true);
  if(!teks){pesan('Ketik atau pilih nama bahan.',false);return;}
  const dasar={jumlah:Number(d.qty),harga_total:Number(d.price),kategori_penggunaan:d.category};
  const item=b?{bahan_id:b.id,...dasar}:{bahan_nama:teks,satuan:$('purchase-unit').value,...dasar};
  btn.disabled=true;
  try{
   await api('/api/pembelian',{method:'POST',body:JSON.stringify({tanggal:d.date,supplier_nama:(d.supplier||'').trim(),pesanan_id:d.wo?Number(d.wo):null,keterangan:d.note||null,item:[item]})});
   await muat();
   form.reset();form.elements.date.value=today();aturItem();
   popup(true,'Pengajuan pembelian tersimpan',`${b?namaBahan(b):teks} (${fmt(d.qty)} ${b?b.satuan:item.satuan}) menunggu persetujuan Owner.${b?'':'\nBahan baru sudah didaftarkan dan bisa langsung dipilih lagi.'}`);
  }catch(err){popup(false,'Pengajuan belum tersimpan',err.message);}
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
   popup(true,'Penerimaan tercatat','Stok bahan sudah bertambah.');
  }catch(err){popup(false,'Penerimaan belum tersimpan',err.message);b.disabled=false;}
 });

 $('purchase-form').elements.date.value=today();
 muat().catch(err=>{$('purchase-rows').innerHTML=`<tr><td colspan="9" class="produksi-empty">Gagal memuat data pembelian: ${esc(err.message)}</td></tr>`;});
 muatWo();
});
