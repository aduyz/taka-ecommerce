/* =====================================================================
   js/account.js — halaman Akun Saya (akun.html)
   Masuk/Daftar (email & Google), Profil, Data Diri, Alamat, Pesanan Saya
   (Belum Bayar / Dikemas / Dikirim / Beri Nilai), lacak pesanan, ulasan.
   Bergantung pada js/app.js (apiCall, escapeHtml, CUSTOMER, dst) dan
   js/address.js. Dijalankan lewat hook onAppReady() dari initApp().
   ===================================================================== */

const ACC = {
  addresses: [],
  counts: {},
  ordersTab: 'semua',
  reviewStars: 0,
  addrEditing: null,
};

const ICON = {
  wallet:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2.5" y="6" width="19" height="14" rx="2"/><path d="M2.5 10h19"/><path d="M16 15h2.5"/><path d="M5 6l11-3 1 3"/></svg>',
  box:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/></svg>',
  truck:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M2 6h12v10H2z"/><path d="M14 9h4l3 3v4h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/></svg>',
  star:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg>',
  chevron:'<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg>',
  user:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>',
  id:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.7 1.7-2.5 3-2.5s2.5.8 3 2.5M14 10h4M14 13h3"/></svg>',
  pin:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>',
  lock:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>',
  google:'<svg viewBox="0 0 24 24" width="18" height="18"><path fill="#4285F4" d="M22.5 12.2c0-.8-.1-1.5-.2-2.2H12v4.2h5.9a5 5 0 0 1-2.2 3.3v2.7h3.6c2.1-1.9 3.2-4.8 3.2-8z"/><path fill="#34A853" d="M12 23c3 0 5.5-1 7.3-2.7l-3.6-2.7c-1 .7-2.3 1.1-3.7 1.1-2.9 0-5.3-1.9-6.2-4.5H2.1v2.8A11 11 0 0 0 12 23z"/><path fill="#FBBC05" d="M5.8 14.2a6.6 6.6 0 0 1 0-4.4V7H2.1a11 11 0 0 0 0 9.9z"/><path fill="#EA4335" d="M12 5.4c1.6 0 3.1.6 4.2 1.7l3.2-3.2A11 11 0 0 0 2.1 7l3.7 2.8C6.7 7.3 9.1 5.4 12 5.4z"/></svg>',
};

/* ------------------------------------------------------------------ util */
function $(id){ return document.getElementById(id); }
function fmtDate(s){
  if(!s) return '-';
  const d = new Date(String(s).replace(' ', 'T'));
  if(isNaN(d)) return s;
  return d.toLocaleDateString('id-ID', {day:'numeric', month:'short', year:'numeric'}) + ' · ' +
         d.toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit'}).replace('.', ':');
}
function safeNext(n){
  // hanya halaman internal .html (cegah open redirect)
  return (typeof n === 'string' && /^[A-Za-z0-9_\-]+\.html(\?[A-Za-z0-9_=&\-%.]*)?$/.test(n)) ? n : '';
}
function mapsLink(lat, lng){ return `https://www.google.com/maps?q=${lat},${lng}`; }
function stars(n){
  let h = '<span class="stars" aria-label="' + n + ' dari 5 bintang">';
  for(let i=1;i<=5;i++) h += `<span class="${i<=n?'on':''}">★</span>`;
  return h + '</span>';
}

/* ------------------------------------------------------------ modal umum */
function openAccModal(title, html){
  $('accModalTitle').textContent = title;
  $('accModalBody').innerHTML = html;
  $('overlay').classList.add('show');
  $('accModal').classList.add('show');
}
function closeAccModal(){
  AddressForm.destroy('ac');
  $('accModal').classList.remove('show');
  $('overlay').classList.remove('show');
  $('accModalBody').innerHTML = '';
}

/* ------------------------------------------------------- masuk / daftar */
let authMode = 'login';

function renderAuth(){
  const qs = new URLSearchParams(location.search);
  authMode = qs.get('mode') === 'register' ? 'register' : 'login';
  const v = $('authView');
  v.innerHTML = `
    <div class="auth-wrap">
      <div class="auth-card">
        <div class="auth-tabs" role="tablist">
          <button type="button" role="tab" id="tabLogin" onclick="setAuthMode('login')">Masuk</button>
          <button type="button" role="tab" id="tabRegister" onclick="setAuthMode('register')">Daftar</button>
        </div>
        <h2 id="authTitle"></h2>
        <p class="auth-sub" id="authSub"></p>
        <div id="authError" class="form-error" role="alert" style="display:none;"></div>
        <form id="authForm" novalidate>
          <div class="field reg-only"><label for="auName">NAMA LENGKAP</label><input type="text" id="auName" autocomplete="name"></div>
          <div class="field"><label for="auEmail">EMAIL</label><input type="email" id="auEmail" autocomplete="email" inputmode="email"></div>
          <div class="field reg-only"><label for="auPhone">NO. WHATSAPP <span class="addr-opt">(opsional)</span></label><input type="tel" id="auPhone" autocomplete="tel" inputmode="tel" placeholder="0856-0750-8549"></div>
          <div class="field"><label for="auPass">PASSWORD</label>
            <div class="pass-wrap"><input type="password" id="auPass" autocomplete="current-password"><button type="button" class="pass-toggle" id="passToggle" aria-label="Tampilkan password">Lihat</button></div>
            <small class="helper reg-only">Minimal 8 karakter.</small>
          </div>
          <button class="btn gold full" type="submit" id="authSubmit"></button>
        </form>
        <div class="auth-or"><span>atau</span></div>
        <div id="googleBtnHost"></div>
      </div>
      <aside class="auth-side">
        <h3>Kenapa punya akun?</h3>
        <ul>
          <li>Simpan beberapa alamat &amp; titik lokasi pengiriman</li>
          <li>Pilih jasa kirim favorit Anda</li>
          <li>Pantau pesanan: Belum Bayar → Dikemas → Dikirim</li>
          <li>Beri nilai setelah pesanan sampai</li>
        </ul>
        <p class="ck-hint">Pembayaran tetap dilakukan lewat WhatsApp bersama tim kami.</p>
      </aside>
    </div>`;
  $('authForm').addEventListener('submit', submitAuth);
  $('passToggle').addEventListener('click', () => {
    const p = $('auPass'); const show = p.type === 'password';
    p.type = show ? 'text' : 'password';
    $('passToggle').textContent = show ? 'Sembunyi' : 'Lihat';
  });
  setAuthMode(authMode);
  renderGoogleButton();
}

function setAuthMode(m){
  authMode = m;
  const reg = m === 'register';
  $('tabLogin').classList.toggle('on', !reg);
  $('tabRegister').classList.toggle('on', reg);
  $('tabLogin').setAttribute('aria-selected', String(!reg));
  $('tabRegister').setAttribute('aria-selected', String(reg));
  document.querySelectorAll('#authForm .reg-only, #authView .reg-only').forEach(el => el.style.display = reg ? '' : 'none');
  $('authTitle').textContent = reg ? 'Buat Akun Baru' : 'Masuk ke Akun Anda';
  $('authSub').textContent = reg ? 'Daftar gratis untuk memesan dan melacak pesanan.' : 'Masuk untuk melanjutkan pemesanan.';
  $('authSubmit').textContent = reg ? 'Daftar' : 'Masuk';
  $('auPass').autocomplete = reg ? 'new-password' : 'current-password';
  setAuthError('');
}
function setAuthError(msg){
  const e = $('authError');
  if(!e) return;
  e.textContent = msg || '';
  e.style.display = msg ? 'block' : 'none';
}

async function submitAuth(ev){
  ev.preventDefault();
  setAuthError('');
  const email = $('auEmail').value.trim();
  const pass = $('auPass').value;
  const reg = authMode === 'register';
  const name = $('auName').value.trim();
  if(reg && name.length < 2){ setAuthError('Nama lengkap minimal 2 karakter.'); return; }
  if(!/^\S+@\S+\.\S+$/.test(email)){ setAuthError('Format email tidak valid.'); return; }
  if(reg && pass.length < 8){ setAuthError('Password minimal 8 karakter.'); return; }
  if(!reg && !pass){ setAuthError('Masukkan password Anda.'); return; }
  const btn = $('authSubmit'); const label = btn.textContent;
  btn.disabled = true; btn.textContent = 'Memproses…';
  const body = reg
    ? {action:'register', full_name:name, email, password:pass, phone:$('auPhone').value.trim()}
    : {action:'login', email, password:pass};
  const r = await apiCall('auth.php', body);
  btn.disabled = false; btn.textContent = label;
  if(!r.ok){ setAuthError(r.error || 'Gagal. Coba lagi.'); return; }
  onAuthSuccess(r.customer, reg ? 'Akun berhasil dibuat. Selamat datang!' : 'Berhasil masuk.');
}

function onAuthSuccess(customer, msg){
  CUSTOMER = customer;
  renderAcctMenu();
  showToast(msg);
  const next = safeNext(new URLSearchParams(location.search).get('next'));
  if(next){ setTimeout(() => { location.href = next; }, 500); return; }
  history.replaceState(null, '', 'akun.html' + (location.hash || '#profil'));
  showDashboard();
}

/* ---------------------------------------------------------------- Google */
function renderGoogleButton(){
  const host = $('googleBtnHost');
  if(!host) return;
  if(GOOGLE_CLIENT_ID){
    host.innerHTML = '<div id="gsiBtn" class="gsi-host"></div>';
    const init = () => {
      google.accounts.id.initialize({client_id: GOOGLE_CLIENT_ID, callback: async resp => {
        const r = await apiCall('auth.php', {action:'google', credential: resp.credential});
        if(!r.ok){ setAuthError(r.error || 'Login Google gagal.'); return; }
        onAuthSuccess(r.customer, 'Berhasil masuk dengan Google.');
      }});
      google.accounts.id.renderButton($('gsiBtn'), {theme:'outline', size:'large', text:'continue_with', width: Math.min(340, host.clientWidth || 340)});
    };
    if(window.google && google.accounts) init();
    else {
      const s = document.createElement('script');
      s.src = 'https://accounts.google.com/gsi/client'; s.async = true; s.onload = init;
      s.onerror = () => { host.innerHTML = '<p class="ck-hint">Google tidak dapat dimuat. Gunakan email &amp; password.</p>'; };
      document.head.appendChild(s);
    }
    return;
  }
  // Mode simulasi (localhost / demo)
  host.innerHTML = `<button type="button" class="btn outline full google-btn" id="googleSimBtn">${ICON.google}<span>Lanjutkan dengan Google</span></button>
    <p class="ck-hint" style="text-align:center;margin-top:8px;">Mode simulasi demo — tanpa koneksi ke Google.</p>`;
  $('googleSimBtn').addEventListener('click', openGoogleSim);
}

function openGoogleSim(){
  openAccModal('Lanjutkan dengan Google', `
    <div class="sim-note"><b>Simulasi.</b> Ini hanya tampilan demo untuk menguji alur "Masuk dengan Google" di localhost. Isi nama &amp; email bebas; akun akan dibuat/ditautkan seperti akun Google sungguhan. Untuk Google asli, isi <code>GOOGLE_CLIENT_ID</code> di <code>config/app.php</code>.</div>
    <div id="gsError" class="form-error" role="alert" style="display:none;"></div>
    <div class="field"><label for="gsName">NAMA AKUN GOOGLE</label><input type="text" id="gsName" autocomplete="off" placeholder="Nama Anda"></div>
    <div class="field"><label for="gsEmail">EMAIL GOOGLE</label><input type="email" id="gsEmail" autocomplete="off" placeholder="nama@gmail.com"></div>
    <button class="btn gold full" id="gsGo">Lanjutkan</button>`);
  $('gsGo').addEventListener('click', async () => {
    const name = $('gsName').value.trim(), email = $('gsEmail').value.trim();
    const err = $('gsError');
    err.style.display = 'none';
    if(name.length < 2 || !/^\S+@\S+\.\S+$/.test(email)){ err.textContent = 'Isi nama dan email dengan benar.'; err.style.display = 'block'; return; }
    const b = $('gsGo'); b.disabled = true; b.textContent = 'Memproses…';
    const r = await apiCall('auth.php', {action:'google', simulate:true, full_name:name, email});
    b.disabled = false; b.textContent = 'Lanjutkan';
    if(!r.ok){ err.textContent = r.error || 'Gagal.'; err.style.display = 'block'; return; }
    closeAccModal();
    onAuthSuccess(r.customer, 'Berhasil masuk dengan Google.');
  });
  setTimeout(() => { const n = $('gsName'); if(n) n.focus(); }, 80);
}

/* ------------------------------------------------------------- dashboard */
function showDashboard(){
  $('accLoading').style.display = 'none';
  $('authView').style.display = 'none';
  $('dashView').style.display = '';
  renderSide();
  route();
}

function renderSide(){
  const c = CUSTOMER;
  const cur = (location.hash.replace(/^#/, '').split('/')[0]) || 'profil';
  const item = (key, ico, label) =>
    `<a href="#${key}" class="acc-nav-item${cur===key?' on':''}">${ico}<span>${label}</span></a>`;
  $('accSide').innerHTML = `
    <div class="acc-profile-mini">${avatarHtml(c, 'lg')}<div><b>${escapeHtml(c.full_name)}</b><span>${escapeHtml(c.email)}</span></div></div>
    <nav class="acc-nav" aria-label="Menu akun">
      ${item('profil', ICON.user, 'Profil Saya')}
      ${item('data', ICON.id, 'Data Diri')}
      ${item('alamat', ICON.pin, 'Alamat')}
      ${item('pesanan', ICON.box, 'Pesanan Saya')}
      ${item('keamanan', ICON.lock, 'Keamanan')}
      <button type="button" class="acc-nav-item logout" onclick="logoutCustomer()">${ACCT_ICONS.out}<span>Keluar</span></button>
    </nav>`;
}

async function refreshAccount(){
  const r = await apiCall('account.php');
  if(r.ok){
    CUSTOMER = r.customer; ACC.addresses = r.addresses; ACC.counts = r.counts;
    renderSide();
  }
  return r;
}

async function route(){
  if(!CUSTOMER) return;
  const parts = decodeURIComponent(location.hash.replace(/^#/, '')).split('/');
  const page = parts[0] || 'profil';
  renderSide();
  const main = $('accMain');
  main.innerHTML = '<div class="acc-loading">Memuat…</div>';
  const r = await refreshAccount();
  if(!r.ok){
    if(r.code === 'auth'){ showAuthView(); return; }
    main.innerHTML = `<div class="acc-card"><p>${escapeHtml(r.error || 'Gagal memuat data.')}</p></div>`;
    return;
  }
  window.scrollTo({top: 0});
  if(page === 'data') return renderDataDiri();
  if(page === 'alamat') return renderAlamat();
  if(page === 'keamanan') return renderKeamanan();
  if(page === 'pesanan'){
    if(parts[1] && /^TAKA-/i.test(parts[1])) return renderOrderDetail(parts[1].toUpperCase());
    ACC.ordersTab = parts[1] || 'semua';
    return renderOrders();
  }
  return renderOverview();
}
window.addEventListener('hashchange', () => { if(CUSTOMER && $('dashView').style.display !== 'none') route(); });

function showAuthView(){
  $('accLoading').style.display = 'none';
  $('dashView').style.display = 'none';
  $('authView').style.display = '';
  renderAuth();
}

/* ---------------------------------------------------------- ringkasan */
function profileCompleteness(){
  const c = CUSTOMER;
  const checks = [!!c.full_name, !!c.email, !!c.phone, !!c.birth_date, !!c.gender, ACC.addresses.length > 0];
  return Math.round(checks.filter(Boolean).length / checks.length * 100);
}

function renderOverview(){
  const c = CUSTOMER, n = ACC.counts, pct = profileCompleteness();
  const tile = (tab, ico, label, count) => `
    <a href="#pesanan/${tab}" class="order-tile">
      <span class="ot-ico">${ico}${count>0 ? `<em class="ot-badge">${count>99?'99+':count}</em>` : ''}</span>
      <span class="ot-label">${label}</span>
    </a>`;
  $('accMain').innerHTML = `
    <div class="acc-card">
      <div class="acc-card-head"><h3>Profil Saya</h3><a class="link-btn" href="#data">Ubah</a></div>
      <div class="profile-card">
        ${avatarHtml(c, 'xl')}
        <div class="pc-info">
          <b>${escapeHtml(c.full_name)}</b>
          <span>${escapeHtml(c.email)}</span>
          <span>${c.phone ? 'WhatsApp: +' + escapeHtml(c.phone) : '<a href="#data">Tambahkan nomor WhatsApp</a>'}</span>
          <span class="tag-provider">${c.auth_provider === 'google' ? 'Akun Google' : 'Akun Email'}</span>
        </div>
      </div>
      <div class="meter"><div class="meter-top"><span>Kelengkapan profil</span><b>${pct}%</b></div><div class="meter-bar"><i style="width:${pct}%"></i></div>
        ${pct<100 ? '<small>Lengkapi data diri &amp; alamat agar pesanan lebih cepat diproses.</small>' : '<small>Profil Anda sudah lengkap.</small>'}</div>
    </div>

    <div class="acc-card">
      <div class="acc-card-head">
        <h3>Pesanan Saya</h3>
        <a class="link-btn view-all" href="#pesanan">Lihat Riwayat Pesanan Saya ${ICON.chevron}</a>
      </div>
      <div class="order-tiles">
        ${tile('belum_bayar', ICON.wallet, 'Belum Bayar', n.belum_bayar||0)}
        ${tile('dikemas', ICON.box, 'Dikemas', n.dikemas||0)}
        ${tile('dikirim', ICON.truck, 'Dikirim', n.dikirim||0)}
        ${tile('beri_nilai', ICON.star, 'Beri Nilai', n.beri_nilai||0)}
      </div>
    </div>

    <div class="acc-card">
      <div class="acc-card-head"><h3>Alamat Utama</h3><a class="link-btn" href="#alamat">Kelola</a></div>
      ${(() => { const a = ACC.addresses.find(x => x.is_default) || ACC.addresses[0];
        return a ? `<p class="addr-line"><b>${escapeHtml(a.label)} · ${escapeHtml(a.recipient_name)}</b><br>${escapeHtml(addrLine(a))}</p>`
                 : '<p class="ck-hint">Belum ada alamat tersimpan. <a href="#alamat" class="link-btn">Tambah alamat</a></p>'; })()}
    </div>`;
}

/* ------------------------------------------------------------ data diri */
function renderDataDiri(){
  const c = CUSTOMER;
  $('accMain').innerHTML = `
    <div class="acc-card">
      <div class="acc-card-head"><h3>Data Diri</h3></div>
      <p class="ck-hint">Data ini tersimpan di database perusahaan dan dapat dilihat admin untuk keperluan pemesanan &amp; layanan.</p>
      <div id="dataMsg" class="form-error" role="alert" style="display:none;"></div>
      <form id="dataForm" novalidate>
        <div class="form-row">
          <div class="field"><label for="dtName">NAMA LENGKAP *</label><input type="text" id="dtName" value="${escapeHtml(c.full_name)}" autocomplete="name"></div>
          <div class="field"><label for="dtEmail">EMAIL</label><input type="email" id="dtEmail" value="${escapeHtml(c.email)}" disabled></div>
        </div>
        <div class="form-row">
          <div class="field"><label for="dtPhone">NO. WHATSAPP</label><input type="tel" inputmode="tel" id="dtPhone" value="${escapeHtml(c.phone ? '0' + String(c.phone).replace(/^62/, '') : '')}" placeholder="0856-0750-8549"></div>
          <div class="field"><label for="dtCompany">NAMA PERUSAHAAN / PROYEK <span class="addr-opt">(opsional)</span></label><input type="text" id="dtCompany" value="${escapeHtml(c.company_name||'')}"></div>
        </div>
        <div class="form-row">
          <div class="field"><label for="dtGender">JENIS KELAMIN</label>
            <select id="dtGender"><option value="">Tidak disebutkan</option><option value="L"${c.gender==='L'?' selected':''}>Laki-laki</option><option value="P"${c.gender==='P'?' selected':''}>Perempuan</option></select></div>
          <div class="field"><label for="dtBirth">TANGGAL LAHIR</label><input type="date" id="dtBirth" value="${escapeHtml(c.birth_date||'')}" max="${new Date().toISOString().slice(0,10)}"></div>
        </div>
        <button class="btn gold" type="submit" id="dtSave">Simpan Perubahan</button>
      </form>
    </div>`;
  $('dataForm').addEventListener('submit', async ev => {
    ev.preventDefault();
    const msg = $('dataMsg'); msg.style.display = 'none';
    const btn = $('dtSave'); btn.disabled = true; btn.textContent = 'Menyimpan…';
    const r = await apiCall('account.php', {
      action:'update_profile', full_name:$('dtName').value.trim(), phone:$('dtPhone').value.trim(),
      gender:$('dtGender').value, birth_date:$('dtBirth').value, company_name:$('dtCompany').value.trim(),
    });
    btn.disabled = false; btn.textContent = 'Simpan Perubahan';
    if(!r.ok){ msg.textContent = r.error || 'Gagal menyimpan.'; msg.style.display = 'block'; return; }
    CUSTOMER = r.customer; renderAcctMenu(); renderSide();
    showToast('Data diri berhasil disimpan.');
  });
}

/* --------------------------------------------------------------- alamat */
function renderAlamat(){
  const list = ACC.addresses.map(a => `
    <div class="addr-item${a.is_default?' is-default':''}">
      <div class="addr-item-main">
        <div class="addr-item-top"><b>${escapeHtml(a.label)}</b>${a.is_default ? '<em class="tag-default">Utama</em>' : ''}</div>
        <div>${escapeHtml(a.recipient_name)} · ${escapeHtml(a.phone)}</div>
        <div class="addr-line">${escapeHtml(addrLine(a))}</div>
        ${a.notes ? `<div class="addr-note">Patokan: ${escapeHtml(a.notes)}</div>` : ''}
        ${a.latitude !== null ? `<a class="link-btn" target="_blank" rel="noopener noreferrer" href="${mapsLink(a.latitude, a.longitude)}">📍 Lihat titik di peta</a>` : ''}
      </div>
      <div class="addr-item-actions">
        <button class="btn outline sm" onclick="editAddress(${a.id})">Ubah</button>
        ${a.is_default ? '' : `<button class="btn outline sm" onclick="setDefaultAddress(${a.id})">Jadikan Utama</button>`}
        <button class="btn outline sm danger-text" onclick="deleteAddress(${a.id})">Hapus</button>
      </div>
    </div>`).join('');
  $('accMain').innerHTML = `
    <div class="acc-card">
      <div class="acc-card-head"><h3>Alamat Saya</h3><button class="btn gold sm" onclick="editAddress(0)">＋ Tambah Alamat</button></div>
      ${list || '<p class="ck-hint">Belum ada alamat tersimpan. Tambahkan alamat lengkap beserta titik lokasi di peta agar pengiriman lebih akurat.</p>'}
    </div>`;
}

function editAddress(id){
  const a = id ? ACC.addresses.find(x => x.id === id) : {recipient_name: CUSTOMER.full_name, phone: CUSTOMER.phone || ''};
  ACC.addrEditing = id;
  openAccModal(id ? 'Ubah Alamat' : 'Tambah Alamat', `
    <div id="acErr" class="form-error" role="alert" style="display:none;"></div>
    ${AddressForm.html('ac', a)}
    <div class="checkbox-line"><input type="checkbox" id="acDefault" ${(a.is_default || (!id && ACC.addresses.length===0)) ? 'checked' : ''}><label for="acDefault">Jadikan alamat utama</label></div>
    <button class="btn gold full" id="acSave">Simpan Alamat</button>`);
  AddressForm.init('ac');
  $('acSave').addEventListener('click', async () => {
    const data = AddressForm.read('ac');
    const err = AddressForm.validate(data);
    const eb = $('acErr');
    if(err){ eb.textContent = err; eb.style.display = 'block'; eb.scrollIntoView({block:'nearest'}); return; }
    eb.style.display = 'none';
    const b = $('acSave'); b.disabled = true; b.textContent = 'Menyimpan…';
    const r = await apiCall('account.php', Object.assign({action:'address_save', id: ACC.addrEditing || 0, is_default: $('acDefault').checked}, data));
    b.disabled = false; b.textContent = 'Simpan Alamat';
    if(!r.ok){ eb.textContent = r.error || 'Gagal menyimpan.'; eb.style.display = 'block'; eb.scrollIntoView({block:'nearest'}); return; }
    ACC.addresses = r.addresses;
    closeAccModal(); renderAlamat(); showToast('Alamat tersimpan.');
  });
}
async function setDefaultAddress(id){
  const r = await apiCall('account.php', {action:'address_default', id});
  if(r.ok){ ACC.addresses = r.addresses; renderAlamat(); showToast('Alamat utama diperbarui.'); } else showToast(r.error || 'Gagal.');
}
async function deleteAddress(id){
  if(!confirm('Hapus alamat ini?')) return;
  const r = await apiCall('account.php', {action:'address_delete', id});
  if(r.ok){ ACC.addresses = r.addresses; renderAlamat(); showToast('Alamat dihapus.'); } else showToast(r.error || 'Gagal.');
}

/* ------------------------------------------------------------- keamanan */
function renderKeamanan(){
  const hasPw = CUSTOMER.has_password;
  $('accMain').innerHTML = `
    <div class="acc-card">
      <div class="acc-card-head"><h3>${hasPw ? 'Ganti Password' : 'Buat Password'}</h3></div>
      ${hasPw ? '' : '<p class="ck-hint">Akun Anda masuk lewat Google. Anda bisa menambahkan password agar juga bisa masuk dengan email.</p>'}
      <div id="pwMsg" class="form-error" role="alert" style="display:none;"></div>
      <form id="pwForm" novalidate style="max-width:420px;">
        ${hasPw ? '<div class="field"><label for="pwOld">PASSWORD LAMA</label><input type="password" id="pwOld" autocomplete="current-password"></div>' : ''}
        <div class="field"><label for="pwNew">PASSWORD BARU</label><input type="password" id="pwNew" autocomplete="new-password"><small class="helper">Minimal 8 karakter.</small></div>
        <button class="btn gold" type="submit" id="pwSave">Simpan Password</button>
      </form>
    </div>`;
  $('pwForm').addEventListener('submit', async ev => {
    ev.preventDefault();
    const msg = $('pwMsg'); msg.style.display = 'none'; msg.classList.remove('ok');
    const btn = $('pwSave'); btn.disabled = true;
    const r = await apiCall('account.php', {action:'change_password', old_password: hasPw ? $('pwOld').value : '', new_password: $('pwNew').value});
    btn.disabled = false;
    if(!r.ok){ msg.textContent = r.error || 'Gagal.'; msg.style.display = 'block'; return; }
    showToast('Password berhasil disimpan.');
    CUSTOMER.has_password = true;
    renderKeamanan();
  });
}

/* ---------------------------------------------------------------- pesanan */
const ORDER_TABS = [
  ['semua','Semua'], ['belum_bayar','Belum Bayar'], ['dikemas','Dikemas'], ['dikirim','Dikirim'],
  ['beri_nilai','Beri Nilai'], ['selesai','Selesai'], ['batal','Dibatalkan'],
];
const STATUS_CLASS = {belum_bayar:'st-wait', dikemas:'st-pack', dikirim:'st-ship', selesai:'st-done', batal:'st-cancel'};

function orderToWa(o){
  return {
    code:o.code, items:o.items, courier:[o.courier_name, o.courier_service].filter(Boolean).join(' - '), courier_eta:o.courier_eta,
    shipping_cost:o.shipping_cost, total:o.total, recipient:o.ship_recipient, phone:o.ship_phone,
    address:o.ship_address, notes:o.ship_notes, lat:o.ship_lat, lng:o.ship_lng,
  };
}

function statusBadge(o){
  return `<span class="status-pill ${STATUS_CLASS[o.status]||''}">${escapeHtml(o.status_label)}</span>`;
}

function orderActions(o, inDetail){
  const a = [];
  const wa = waLink(buildOrderWaMessage(orderToWa(o)));
  if(o.status === 'belum_bayar'){
    a.push(`<a class="btn gold sm" target="_blank" rel="noopener noreferrer" href="${wa}">Bayar via WhatsApp</a>`);
    a.push(`<button class="btn outline sm" onclick="cancelOrder('${o.code}')">Batalkan</button>`);
  } else if(o.status === 'dikemas'){
    a.push(`<a class="btn outline sm" target="_blank" rel="noopener noreferrer" href="${waLink('Halo TAKA, saya ingin menanyakan pesanan ' + o.code)}">Tanya via WhatsApp</a>`);
  } else if(o.status === 'dikirim'){
    if(!inDetail) a.push(`<a class="btn outline sm" href="#pesanan/${o.code}">Lacak Pesanan</a>`);
    a.push(`<button class="btn gold sm" onclick="confirmReceived('${o.code}')">Pesanan Diterima</button>`);
  } else if(o.status === 'selesai'){
    if(o.review) a.push(`<span class="reviewed">Sudah dinilai ${stars(o.review.rating)}</span>`);
    else a.push(`<button class="btn gold sm" onclick="openReview('${o.code}')">Beri Nilai</button>`);
    a.push(`<button class="btn outline sm" onclick="reorder('${o.code}')">Beli Lagi</button>`);
  } else if(o.status === 'batal'){
    a.push(`<button class="btn outline sm" onclick="reorder('${o.code}')">Beli Lagi</button>`);
  }
  return a.join('');
}

function orderCard(o){
  const shown = o.items.slice(0, 2).map(it => `
    <div class="oc-item"><span>${escapeHtml(it.name)}${it.note ? `<small>📝 ${escapeHtml(it.note)}</small>` : ''}</span><span class="mono">x${it.qty}</span></div>`).join('');
  const more = o.items.length > 2 ? `<div class="oc-more">+${o.items.length - 2} produk lainnya</div>` : '';
  return `
    <article class="order-card">
      <div class="oc-head">
        <div><b class="mono">${escapeHtml(o.code)}</b><small>${fmtDate(o.created_at)}</small></div>
        ${statusBadge(o)}
      </div>
      <a class="oc-body" href="#pesanan/${encodeURIComponent(o.code)}" aria-label="Lihat detail pesanan ${escapeHtml(o.code)}">${shown}${more}</a>
      <div class="oc-foot">
        <div class="oc-total"><span>${o.items.length} produk · ${escapeHtml(o.courier_name||'')}</span><b>Total ${rupiah(o.total)}</b></div>
        <div class="oc-actions">${orderActions(o, false)}</div>
      </div>
    </article>`;
}

async function renderOrders(){
  const tab = ORDER_TABS.some(t => t[0] === ACC.ordersTab) ? ACC.ordersTab : 'semua';
  ACC.ordersTab = tab;
  const n = ACC.counts;
  const countOf = k => k === 'semua' ? 0 : (n[k] || 0);
  const tabs = ORDER_TABS.map(([k, label]) => {
    const c = (k === 'belum_bayar' || k === 'dikemas' || k === 'dikirim' || k === 'beri_nilai') ? countOf(k) : 0;
    return `<a href="#pesanan${k==='semua'?'':'/'+k}" class="otab${k===tab?' on':''}">${label}${c>0?` <em>${c}</em>`:''}</a>`;
  }).join('');
  $('accMain').innerHTML = `
    <div class="acc-card">
      <div class="acc-card-head"><h3>Riwayat Pesanan Saya</h3></div>
      <div class="otabs" role="tablist">${tabs}</div>
      <div id="ordersList"><div class="acc-loading">Memuat pesanan…</div></div>
    </div>`;
  const tabEl = document.querySelector('.otab.on'); if(tabEl && tabEl.scrollIntoView) tabEl.scrollIntoView({block:'nearest', inline:'center'});
  const r = await apiCall('my_orders.php?status=' + encodeURIComponent(tab));
  const host = $('ordersList');
  if(!host) return;
  if(!r.ok){ host.innerHTML = `<p>${escapeHtml(r.error || 'Gagal memuat pesanan.')}</p>`; return; }
  if(!r.orders.length){
    host.innerHTML = `<div class="empty-state">${ICON.box}<p>Belum ada pesanan di kategori ini.</p><a class="btn gold sm" href="katalog.html">Mulai Belanja</a></div>`;
    return;
  }
  host.innerHTML = r.orders.map(orderCard).join('');
}

async function renderOrderDetail(code){
  const main = $('accMain');
  const r = await apiCall('my_orders.php?code=' + encodeURIComponent(code));
  if(!r.ok){
    main.innerHTML = `<div class="acc-card"><a class="link-btn" href="#pesanan">← Kembali</a><p>${escapeHtml(r.error || 'Pesanan tidak ditemukan.')}</p></div>`;
    return;
  }
  const o = r.order;
  const steps = ['belum_bayar','dikemas','dikirim','selesai'];
  const idx = o.status === 'batal' ? -1 : steps.indexOf(o.status);
  const stepLabels = {belum_bayar:'Belum Bayar', dikemas:'Dikemas', dikirim:'Dikirim', selesai:'Selesai'};
  const stepper = o.status === 'batal'
    ? `<div class="cancel-banner">Pesanan dibatalkan${o.cancel_reason ? ': ' + escapeHtml(o.cancel_reason) : ''}.</div>`
    : `<ol class="stepper">${steps.map((s,i) => `<li class="${i<idx?'done':''}${i===idx?' current':''}"><span class="dot">${i<=idx?'✓':i+1}</span><span class="lbl">${stepLabels[s]}</span></li>`).join('')}</ol>`;
  const timeline = (o.tracking||[]).map((t,i) => `
    <li class="${i===0?'latest':''}"><div class="tl-title">${escapeHtml(t.title)}</div>${t.note ? `<div class="tl-note">${escapeHtml(t.note)}</div>` : ''}<div class="tl-time">${fmtDate(t.created_at)}</div></li>`).join('');
  const items = o.items.map(it => `
    <div class="summary-row"><span>${escapeHtml(it.name)} × ${it.qty}${it.note ? `<br><small style="color:var(--steel-700);">📝 ${escapeHtml(it.note)}</small>` : ''}</span><span>${rupiah(it.price*it.qty)}</span></div>`).join('');
  const pickup = o.shipping_method === 'pickup';
  main.innerHTML = `
    <div class="acc-card">
      <div class="acc-card-head"><a class="link-btn" href="#pesanan">← Riwayat Pesanan</a>${statusBadge(o)}</div>
      <h3 class="od-code mono">${escapeHtml(o.code)}</h3>
      <small class="od-date">Dipesan ${fmtDate(o.created_at)}</small>
      ${stepper}
      <div class="od-actions">${orderActions(o, true)}</div>
    </div>

    <div class="acc-card">
      <div class="acc-card-head"><h3>Pelacakan</h3></div>
      ${o.tracking_number ? `<div class="resi-box"><span>No. Resi ${escapeHtml(o.courier_name||'')}</span><b class="mono" id="resiNo">${escapeHtml(o.tracking_number)}</b><button class="link-btn" onclick="copyResi()">Salin</button></div>` : ''}
      <ul class="timeline">${timeline || '<li><div class="tl-title">Belum ada riwayat.</div></li>'}</ul>
    </div>

    <div class="acc-card">
      <div class="acc-card-head"><h3>Info Pengiriman</h3></div>
      <div class="info-grid">
        <div><span>Jasa kirim</span><b>${escapeHtml([o.courier_name, o.courier_service].filter(Boolean).join(' - ') || '-')}</b>${o.courier_eta ? `<small>Estimasi ${escapeHtml(o.courier_eta)}</small>` : ''}</div>
        <div><span>${pickup ? 'Pengambilan' : 'Alamat tujuan'}</span>
          ${pickup ? `<b>Ambil di Workshop</b><small>${escapeHtml(SETTINGS.company_address||'')}</small><small>WhatsApp: +${escapeHtml(o.ship_phone||'')}</small>`
            : `<b>${escapeHtml(o.ship_recipient||'')} · +${escapeHtml(o.ship_phone||'')}</b><small>${escapeHtml(o.ship_address||'')}</small>${o.ship_notes ? `<small>Patokan: ${escapeHtml(o.ship_notes)}</small>` : ''}
               ${o.ship_lat !== null ? `<a class="link-btn" target="_blank" rel="noopener noreferrer" href="${mapsLink(o.ship_lat, o.ship_lng)}">📍 Lihat titik di peta</a>` : ''}`}
        </div>
      </div>
    </div>

    <div class="acc-card">
      <div class="acc-card-head"><h3>Rincian Pesanan</h3></div>
      ${items}
      <div class="summary-row" style="margin-top:8px;"><span>Subtotal</span><span>${rupiah(o.subtotal)}</span></div>
      <div class="summary-row"><span>Ongkos Kirim</span><span>${o.shipping_cost>0 ? rupiah(o.shipping_cost) : 'Gratis'}</span></div>
      <div class="summary-row total"><span>Total</span><span>${rupiah(o.total)}</span></div>
      ${o.review ? `<div class="review-box"><b>Penilaian Anda</b> ${stars(o.review.rating)}${o.review.comment ? `<p>${escapeHtml(o.review.comment)}</p>` : ''}</div>` : ''}
    </div>`;
}

function copyResi(){
  const t = $('resiNo') ? $('resiNo').textContent : '';
  if(navigator.clipboard && t) navigator.clipboard.writeText(t).then(() => showToast('No. resi disalin.'), () => showToast(t));
  else showToast(t);
}

async function cancelOrder(code){
  if(!confirm('Batalkan pesanan ' + code + '?')) return;
  const r = await apiCall('my_orders.php', {action:'cancel', code});
  showToast(r.ok ? 'Pesanan dibatalkan.' : (r.error || 'Gagal membatalkan.'));
  if(r.ok) route();
}
async function confirmReceived(code){
  if(!confirm('Konfirmasi bahwa pesanan ' + code + ' sudah Anda terima dengan baik?')) return;
  const r = await apiCall('my_orders.php', {action:'confirm_received', code});
  showToast(r.ok ? 'Terima kasih! Pesanan selesai.' : (r.error || 'Gagal.'));
  if(r.ok){ await route(); setTimeout(() => openReview(code), 300); }
}

function openReview(code){
  ACC.reviewStars = 0;
  openAccModal('Beri Nilai Pesanan', `
    <p class="ck-hint">Pesanan <b class="mono">${escapeHtml(code)}</b> — bagaimana pengalaman Anda?</p>
    <div id="rvErr" class="form-error" role="alert" style="display:none;"></div>
    <div class="star-input" id="starInput" role="radiogroup" aria-label="Nilai bintang">
      ${[1,2,3,4,5].map(i => `<button type="button" class="star-btn" role="radio" aria-checked="false" aria-label="${i} bintang" data-v="${i}">★</button>`).join('')}
    </div>
    <div class="star-text" id="starText">Ketuk bintang untuk menilai</div>
    <div class="field"><label for="rvComment">ULASAN <span class="addr-opt">(opsional)</span></label><textarea id="rvComment" rows="4" maxlength="1000" placeholder="Ceritakan kualitas produk, ketepatan ukuran, pengiriman…"></textarea></div>
    <button class="btn gold full" id="rvSend">Kirim Penilaian</button>`);
  const texts = ['', 'Sangat buruk', 'Kurang baik', 'Cukup', 'Baik', 'Sangat baik'];
  $('starInput').addEventListener('click', e => {
    const b = e.target.closest('.star-btn'); if(!b) return;
    ACC.reviewStars = parseInt(b.dataset.v, 10);
    document.querySelectorAll('#starInput .star-btn').forEach(x => {
      const on = parseInt(x.dataset.v, 10) <= ACC.reviewStars;
      x.classList.toggle('on', on); x.setAttribute('aria-checked', String(parseInt(x.dataset.v,10) === ACC.reviewStars));
    });
    $('starText').textContent = texts[ACC.reviewStars];
  });
  $('rvSend').addEventListener('click', async () => {
    const eb = $('rvErr');
    if(ACC.reviewStars < 1){ eb.textContent = 'Pilih nilai bintang terlebih dahulu.'; eb.style.display = 'block'; return; }
    const b = $('rvSend'); b.disabled = true; b.textContent = 'Mengirim…';
    const r = await apiCall('my_orders.php', {action:'review', code, rating: ACC.reviewStars, comment: $('rvComment').value.trim()});
    b.disabled = false; b.textContent = 'Kirim Penilaian';
    if(!r.ok){ eb.textContent = r.error || 'Gagal mengirim.'; eb.style.display = 'block'; return; }
    closeAccModal(); showToast('Terima kasih atas penilaian Anda!'); route();
  });
}

async function reorder(code){
  const r = await apiCall('my_orders.php?code=' + encodeURIComponent(code));
  if(!r.ok){ showToast(r.error || 'Gagal.'); return; }
  let added = 0, skipped = 0;
  r.order.items.forEach(it => {
    if(it.product_code && PRODUCTS.find(p => p.id === it.product_code)){ addToCart(it.product_code, it.qty, it.note || ''); added++; }
    else skipped++;
  });
  if(added){ showToast(skipped ? `${added} produk masuk keranjang, ${skipped} sudah tidak tersedia.` : 'Produk dimasukkan ke keranjang.'); openCart(); }
  else showToast('Produk pada pesanan ini sudah tidak tersedia.');
}

/* ------------------------------------------------------------------ init */
function onAppReady(){
  // closeAllOverlays (klik di area gelap) milik app.js ikut menutup modal halaman akun
  const base = window.closeAllOverlays;
  window.closeAllOverlays = function(){ base(); closeAccModal(); };
  if(CUSTOMER) showDashboard(); else showAuthView();
}
