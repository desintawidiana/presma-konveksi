document.addEventListener('DOMContentLoaded',()=>{
     if (!document.getElementById('stock-rows')) return;
 const csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';
 const api=async(url,opt={})=>{
  const r=await fetch(url,{credentials:'same-origin',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},...opt});
  const j=await r.json().catch(()=>({}));
  if(!r.ok){const first=j.errors?Object.values(j.errors)[0]?.[0]:null;throw new Error(first||j.message||`Permintaan gagal (${r.status})`);}
  return j;
 };
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const fmt=n=>Number(n).toLocaleString('id-ID',{maximumFractionDigits:2});
 const $=id=>document.getElementById(id);
 let stock=[],logs=[],wos=[];

 const toItem=r=>({id:r.id,code:'BHN-'+String(r.id).padStart(3,'0'),name:[r.nama,r.warna].filter(Boolean).join(' '),category:r.jenis_bahan||'-',qty:Number(r.stok_tersedia),min:Number(r.stok_minimum),unit:r.satuan,location:r.lokasi||'-',important:Number(r.penting)===1});
 const status=x=>x.qty<=0?'empty':x.qty<=x.min?'low':'safe';
 const needsBuy=x=>x.important&&status(x)!=='safe';
 const statusText=x=>({empty:'Habis',low:'Menipis',safe:'Aman'}[status(x)]);
 const jenisText={MASUK:'Pemasukan',PEMAKAIAN_WO:'Pemakaian',KELUAR:'Pengeluaran',OPNAME:'Stok Opname',PENYESUAIAN:'Penyesuaian'};
 const kategoriText={CUTTING:'Cutting',JAHIT:'Jahit',BORDIR:'Bordir',SABLON:'Sablon',FINISHING:'Finishing',PACKING:'Packing',UMUM:'Umum / Persediaan'};
 const waktu=t=>{const d=new Date(String(t).replace(' ','T'));return isNaN(d)?esc(t):d.toLocaleString('id-ID');};

 const refreshSelects=()=>{
  ['usage-material','adjust-material'].forEach(id=>{
   const el=$(id),old=el.value;
   el.innerHTML='<option value="">Pilih bahan</option>'+stock.map(x=>`<option value="${x.id}">${esc(x.name)} · stok ${fmt(x.qty)} ${esc(x.unit)}</option>`).join('');
   el.value=old;
  });
  const w=$('usage-wo'),oldW=w.value;
  w.innerHTML='<option value="">Pilih Work Order</option>'+wos.map(o=>`<option value="${o.work_order_id}">WO-${esc(o.pesanan_id)} · ${esc(o.kode_order)} · ${esc(o.produk)}</option>`).join('');
  w.value=oldW;
 };

 const render=()=>{
  const q=$('stock-search').value.toLowerCase(),f=document.querySelector('#stock-filters button.active')?.dataset.filter||'all';
  const rows=stock.filter(x=>{
   const state=status(x);
   const ok=f==='all'||(f==='low'&&needsBuy(x)&&state==='low')||(f==='empty'&&needsBuy(x)&&state==='empty')||(f==='safe'&&(!needsBuy(x)||state==='safe'));
   return ok&&`${x.code} ${x.name} ${x.category}`.toLowerCase().includes(q);
  });
  $('stock-rows').innerHTML=rows.map(x=>`<tr><td><b>${esc(x.name)}</b><span class="subtext">${esc(x.code)}</span></td><td>${esc(x.category)}</td><td class="qty">${fmt(x.qty)}</td><td>${fmt(x.min)}</td><td>${esc(x.unit)}</td><td>${esc(x.location)}</td><td><span class="produksi-status ${x.important?'red':'neutral'}">${x.important?'Penting':'Tidak prioritas'}</span></td><td><span class="produksi-status ${status(x)==='empty'?'red':status(x)==='safe'?'blue':''}">${statusText(x)}</span></td></tr>`).join('')||'<tr><td colspan="8" class="produksi-empty">Bahan tidak ditemukan.</td></tr>';
  $('stock-total').textContent=stock.length;
  $('stock-safe').textContent=stock.filter(x=>!needsBuy(x)||status(x)==='safe').length;
  $('stock-low').textContent=stock.filter(x=>needsBuy(x)&&status(x)==='low').length;
  $('stock-empty').textContent=stock.filter(x=>needsBuy(x)&&status(x)==='empty').length;
  $('stock-count').textContent=`Menampilkan ${rows.length} dari ${stock.length} bahan`;
  $('stock-history').innerHTML=logs.length?logs.map(t=>`<tr><td>${waktu(t.tanggal)}</td><td><span class="produksi-status ${t.jenis==='PEMAKAIAN_WO'||t.jenis==='KELUAR'?'red':'blue'}">${esc(jenisText[t.jenis]||t.jenis)}</span></td><td><b>${esc(t.bahan)}</b></td><td>${esc(kategoriText[t.kategori_penggunaan]||'-')}</td><td>${Number(t.jumlah)>0?'+':''}${fmt(t.jumlah)} ${esc(t.satuan)}</td><td>${esc(t.nomor_wo||'-')}</td><td>${esc(t.keterangan||'-')}</td></tr>`).join(''):'<tr><td colspan="7" class="produksi-empty">Belum ada aktivitas stok.</td></tr>';
  refreshSelects();
 };

 const muat=async()=>{
  const [s,h]=await Promise.all([api('/api/stok'),api('/api/stok/riwayat?limit=100')]);
  stock=(s.data||[]).map(toItem);
  logs=h.data||[];
  render();
 };
 const muatWo=async()=>{try{wos=(await api('/api/antrian-produksi')).data||[];}catch(e){wos=[];}refreshSelects();};

 const tampilGalat=e=>{$('stock-rows').innerHTML=`<tr><td colspan="8" class="produksi-empty">Gagal memuat data stok: ${esc(e.message)}</td></tr>`;};
 const pesan=(el,teks,ok)=>{el.textContent=teks;el.style.color=ok?'#27633b':'#b42318';};


 $('usage-material').addEventListener('change',e=>{const x=stock.find(x=>String(x.id)===e.target.value);$('usage-unit').value=x?x.unit:'Otomatis mengikuti bahan';});

 $('material-usage-form').addEventListener('submit',async e=>{
  e.preventDefault();
  const form=e.currentTarget,btn=form.querySelector('button[type=submit]'),msg=$('usage-feedback');
  const d=Object.fromEntries(new FormData(form)),x=stock.find(s=>String(s.id)===d.material),qty=Number(d.qty);
  if(!x){pesan(msg,'Pilih bahan yang akan digunakan.',false);return;}
  if(!(qty>0)||qty>x.qty){pesan(msg,`Jumlah tidak valid. Stok tersedia hanya ${fmt(x.qty)} ${x.unit}.`,false);return;}
  btn.disabled=true;
  try{
   await api('/api/stok/pemakaian',{method:'POST',body:JSON.stringify({work_order_id:Number(d.work_order_id),bahan_id:x.id,jumlah:qty,keterangan:[d.stage,d.note].filter(Boolean).join(' · ')||null})});
   await muat();
   const baru=stock.find(s=>s.id===x.id);
   pesan(msg,`Pemakaian tersimpan. Sisa ${x.name}: ${fmt(baru.qty)} ${baru.unit} (${statusText(baru)}).`,true);
   form.reset();$('usage-unit').value='Otomatis mengikuti bahan';
  }catch(err){pesan(msg,err.message,false);}
  finally{btn.disabled=false;}
 });

 $('stock-adjust-form').addEventListener('submit',async e=>{
  e.preventDefault();
  const form=e.currentTarget,btn=form.querySelector('button[type=submit]'),msg=$('adjust-feedback');
  const d=Object.fromEntries(new FormData(form)),x=stock.find(s=>String(s.id)===d.material),qty=Number(d.qty);
  if(!x||!(qty>=0)){pesan(msg,'Periksa bahan dan jumlah stok fisik.',false);return;}
  btn.disabled=true;
  try{
   await api('/api/stok/opname',{method:'POST',body:JSON.stringify({bahan_id:x.id,stok_fisik:qty,keterangan:d.reason})});
   await muat();
   pesan(msg,`Stok ${x.name} diperbarui menjadi ${fmt(qty)} ${x.unit}.`,true);
   form.reset();
  }catch(err){pesan(msg,err.message,false);}
  finally{btn.disabled=false;}
 });

 $('stock-search').addEventListener('input',render);
 $('stock-filters').addEventListener('click',e=>{const b=e.target.closest('button[data-filter]');if(!b)return;document.querySelectorAll('#stock-filters button').forEach(x=>x.classList.toggle('active',x===b));render();});
 document.querySelectorAll('[data-open-stock-modal]').forEach(btn=>btn.addEventListener('click',()=>{const modal=$(btn.dataset.openStockModal);modal?.classList.add('is-open');modal?.setAttribute('aria-hidden','false');document.body.classList.add('stock-modal-open');}));
 document.querySelectorAll('[data-close-stock-modal]').forEach(btn=>btn.addEventListener('click',()=>{const modal=btn.closest('.stock-modal');modal?.classList.remove('is-open');modal?.setAttribute('aria-hidden','true');document.body.classList.remove('stock-modal-open');}));
 document.addEventListener('keydown',e=>{if(e.key==='Escape'){document.querySelectorAll('.stock-modal.is-open').forEach(m=>{m.classList.remove('is-open');m.setAttribute('aria-hidden','true');});document.body.classList.remove('stock-modal-open');}});

 muat().catch(tampilGalat);
 muatWo();
});
