@extends('layout.owner')

@section('title', 'Manajemen Karyawan | Owner')

@section('content')


<style>
    .employee-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .employee-action-icon {
        width: 32px;
        height: 32px;
        min-width: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e0dada;
        border-radius: 8px;
        background: #fff;
        color: #665858;
        cursor: pointer;
    }

    .employee-action-icon svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }

    .employee-action-icon:hover {
        background: #f8f5f5;
        border-color: #870e12;
        color: #870e12;
    }

    .employee-action-icon.employee-delete {
        color: #a31515;
    }

    .employee-action-icon.employee-delete:hover {
        background: #fff0f0;
        border-color: #a31515;
    }

    .employee-action-icon:focus-visible {
        outline: 2px solid #870e12;
        outline-offset: 2px;
    }
</style>

<main class="owner-main">

    <div class="owner-page-heading">
        <div>
            <h1>Manajemen Karyawan</h1>
            <p>
                Kelola akun Owner, CS, dan Produksi. Data dibaca langsung dari database.
            </p>
        </div>

        <button
            class="owner-btn"
            type="button"
            onclick="document.getElementById('employee-create').scrollIntoView({behavior:'smooth'})">
            + Tambah Karyawan
        </button>
    </div>

    <section class="owner-grid owner-metrics">
        <article class="owner-card owner-metric">
            <div class="owner-metric-top">Total Akun</div>
            <strong id="e-total">-</strong>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">Customer Service</div>
            <strong id="e-cs">-</strong>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">Produksi</div>
            <strong id="e-produksi">-</strong>
        </article>

        <article class="owner-card owner-metric">
            <div class="owner-metric-top">Nonaktif</div>
            <strong id="e-nonaktif">-</strong>
        </article>
    </section>

    <section
        class="owner-card owner-panel"
        id="employee-create"
        style="margin-bottom:16px">

        <div class="owner-panel-heading">
            <div>
                <h2>Buat Akun Karyawan</h2>
                <p>
                    Akun baru langsung tersimpan di database dan bisa dipakai untuk login.
                </p>
            </div>
        </div>

        <form class="owner-form-grid" id="employee-form">
            <div class="owner-field">
                <label>Nama Lengkap</label>
                <input name="nama" required maxlength="100">
            </div>

            <div class="owner-field">
                <label>Username</label>
                <input name="username" required maxlength="50">
            </div>

            <div class="owner-field">
                <label>No. Telepon (opsional)</label>
                <input name="no_telepon" maxlength="30" placeholder="08xxxxxxxxxx">
            </div>

            <div class="owner-field">
                <label>Peran</label>
                <select name="peran" required>
                    <option value="CS">Customer Service (CS)</option>
                    <option value="PRODUKSI">Produksi</option>
                </select>
            </div>

            <div class="owner-field">
                <label>Password Awal</label>
                <div class="owner-password-input">
                    <input
                        type="password"
                        id="new-employee-password"
                        name="password"
                        minlength="8"
                        required>

                    <button
                        type="button"
                        data-toggle-password="new-employee-password"
                        aria-label="Tampilkan password">
                        ◉
                    </button>
                </div>
                <small>Minimal 8 karakter.</small>
            </div>

            <div class="owner-field">
                <label>Konfirmasi Password</label>
                <input
                    type="password"
                    name="password_confirmation"
                    minlength="8"
                    required>
            </div>

            <div class="owner-modal-actions full">
                <button class="owner-btn" type="submit">
                    Buat Akun
                </button>
            </div>
        </form>

        <p class="owner-muted" id="employee-msg" style="margin-top:10px" aria-live="polite">
            Akun baru bisa langsung dipakai login sesuai perannya.
        </p>
    </section>

    <section class="owner-card owner-panel">
        <div class="owner-panel-heading">
            <div>
                <h2>Daftar Semua Akun</h2>
                <p>Termasuk Owner, CS, dan Produksi.</p>
            </div>
        </div>

        <div class="owner-table-wrap">
            <table class="owner-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Peran</th>
                        <th>Dibuat</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody id="e-rows"><tr><td colspan="6">Memuat data...</td></tr></tbody>
            </table>
        </div>

        <div class="owner-table-footer">
            <span id="e-count">&nbsp;</span>
            <span>Data dari database</span>
        </div>
    </section>


    <div class="owner-modal" id="reset-modal">
        <div class="owner-modal-backdrop" data-close-modal></div>
        <section class="owner-modal-content">
            <button class="owner-modal-close" type="button" data-close-modal><span class="material-symbols-outlined">close</span></button>
            <h2 style="font-size:16px;font-weight:700" id="reset-title">Reset Password</h2>
            <form class="owner-form-grid" id="reset-form">
                <div class="owner-field full"><label>Password Baru</label><input type="password" name="password" minlength="8" required autocomplete="new-password"></div>
                <div class="owner-field full"><label>Konfirmasi Password</label><input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></div>
                <p class="full" id="reset-msg" style="font-size:12px;margin:0"></p>
                <div class="owner-modal-actions full"><button type="button" class="owner-btn-light" data-close-modal>Batal</button><button class="owner-btn" type="submit">Simpan Password</button></div>
            </form>
        </section>
    </div>

</main>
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
 const tgl=d=>{const x=new Date(String(d).slice(0,10)+'T00:00:00');return isNaN(x)?esc(d):x.toLocaleDateString('id-ID',{day:'2-digit',month:'2-digit',year:'numeric'});};
 const msg=(t,ok)=>{const el=$('employee-msg');el.textContent=t;el.style.color=ok?'#27633b':'#b42318';};
 const svg=p=>`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${p}</svg>`;
 const IKON={
  status:svg('<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><circle cx="18" cy="12" r="4"/><path d="M16 12h4"/>'),
  reset:svg('<circle cx="7.5" cy="15.5" r="4.5"/><path d="M10.7 12.3 21 2"/><path d="M17 6l3 3"/>'),
  hapus:svg('<path d="M3 6h18M9 6V4h6v2"/><path d="M5 6l1 14h12l1-14"/><path d="M10 10v6m4-6v6"/>')
 };
 let akun=[];

 const render=j=>{
  akun=j.data;
  $('e-total').textContent=j.ringkasan.total;$('e-cs').textContent=j.ringkasan.cs;
  $('e-produksi').textContent=j.ringkasan.produksi;$('e-nonaktif').textContent=j.ringkasan.nonaktif;
  $('e-count').textContent=`Menampilkan ${akun.length} akun`;
  $('e-rows').innerHTML=akun.map(a=>{
   const owner=String(a.peran).split(',').includes('OWNER'),aktif=Number(a.aktif)===1;
   const aksi=owner?'<span class="owner-muted">Akun utama</span>':`<button type="button" class="owner-btn-light employee-action-icon" data-aksi="status" data-id="${a.id}" title="${aktif?'Nonaktifkan':'Aktifkan'} akun" aria-label="${aktif?'Nonaktifkan':'Aktifkan'} akun ${esc(a.nama)}">${IKON.status}</button><button type="button" class="owner-btn-light employee-action-icon" data-aksi="reset" data-id="${a.id}" title="Reset password" aria-label="Reset password ${esc(a.nama)}">${IKON.reset}</button><button type="button" class="owner-btn-light employee-action-icon employee-delete" data-aksi="hapus" data-id="${a.id}" title="Hapus akun" aria-label="Hapus akun ${esc(a.nama)}">${IKON.hapus}</button>`;
   return `<tr><td><strong>${esc(a.nama)}</strong>${a.no_telepon?`<span class="owner-subtext">${esc(a.no_telepon)}</span>`:''}</td><td>${esc(a.username)}</td><td>${esc(a.peran)}</td><td>${tgl(a.dibuat_pada)}</td><td><span class="owner-badge ${aktif?'green':'red'}">${aktif?'Aktif':'Nonaktif'}</span></td><td><div class="employee-actions">${aksi}</div></td></tr>`;
  }).join('');
 };
 const muat=async()=>render(await api('/api/owner/karyawan'));

 $('employee-form').addEventListener('submit',async e=>{
  e.preventDefault();
  const form=e.currentTarget,btn=form.querySelector('button[type=submit]'),d=Object.fromEntries(new FormData(form));
  btn.disabled=true;
  try{
   await api('/api/owner/karyawan',{method:'POST',body:JSON.stringify({nama:d.nama.trim(),username:d.username.trim(),no_telepon:d.no_telepon||null,peran:d.peran,password:d.password,password_confirmation:d.password_confirmation})});
   form.reset();await muat();msg('Akun berhasil dibuat dan bisa langsung dipakai login.',true);
  }catch(err){msg(err.message,false);}
  finally{btn.disabled=false;}
 });

 let targetReset=null;
 $('e-rows').addEventListener('click',async e=>{
  const b=e.target.closest('button[data-aksi]');if(!b)return;
  const a=akun.find(x=>String(x.id)===b.dataset.id);if(!a)return;
  const aksi=b.dataset.aksi;
  try{
   if(aksi==='status'){
    const aktif=Number(a.aktif)===1;
    if(aktif&&!confirm(`Nonaktifkan akun ${a.nama}? Pengguna tidak akan bisa login sampai diaktifkan lagi.`))return;
    await api(`/api/owner/karyawan/${a.id}/status`,{method:'PATCH',body:JSON.stringify({aktif:!aktif})});
    await muat();msg(aktif?'Akun dinonaktifkan.':'Akun diaktifkan.',true);
   }else if(aksi==='reset'){
    targetReset=a;$('reset-title').textContent=`Reset Password · ${a.nama}`;$('reset-msg').textContent='';$('reset-form').reset();
    $('reset-modal').classList.add('open');
   }else if(aksi==='hapus'){
    if(!confirm(`Hapus akun ${a.nama} secara permanen? Akun yang sudah punya riwayat aktivitas tidak bisa dihapus.`))return;
    await api(`/api/owner/karyawan/${a.id}`,{method:'DELETE'});
    await muat();msg('Akun dihapus.',true);
   }
  }catch(err){msg(err.message,false);}
 });

 $('reset-form').addEventListener('submit',async e=>{
  e.preventDefault();
  const form=e.currentTarget,d=Object.fromEntries(new FormData(form)),btn=form.querySelector('button[type=submit]');
  if(!targetReset)return;
  btn.disabled=true;
  try{
   await api(`/api/owner/karyawan/${targetReset.id}/kata-sandi`,{method:'PUT',body:JSON.stringify({password:d.password,password_confirmation:d.password_confirmation})});
   $('reset-modal').classList.remove('open');form.reset();msg(`Password ${targetReset.nama} berhasil direset.`,true);
  }catch(err){const m=$('reset-msg');m.textContent=err.message;m.style.color='#b42318';}
  finally{btn.disabled=false;}
 });

 muat().catch(err=>{$('e-rows').innerHTML=`<tr><td colspan="6">Gagal memuat data: ${esc(err.message)}</td></tr>`;});
});
</script>
@endsection