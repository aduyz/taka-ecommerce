/* ===================== DATA (STEP 3: dari database, bukan hardcode) =====================
   CATS, PRODUCTS, PORTFOLIO_DATA, BANNERS_DATA, SETTINGS, dan SOCIAL sekarang
   diisi lewat fetch ke api/bootstrap.php (lihat loadSiteData() di bagian INIT
   paling bawah file ini). Bentuk datanya SENGAJA dibuat identik dengan
   struktur array/objek lama supaya seluruh fungsi render di bawah ini
   (renderProducts, renderShopList, cart, checkout, dst) tidak perlu diubah -
   hanya sumber datanya yang berubah dari hardcode menjadi database.

   Kalau owner mengubah harga/menambah produk lewat Admin CMS, cukup
   refresh halaman untuk melihat perubahannya di sini.
===================================================================== */
let CATS = {};
let PRODUCTS = [];
let PORTFOLIO_DATA = [];
let BANNERS_DATA = [];
let PACKAGES_DATA = [];
let SETTINGS = {};
let SOCIAL = {};

const API_BASE = 'api/';

// Ilustrasi dekoratif bawaan untuk kartu portofolio yang belum diupload
// fotonya (persis 6 SVG yang dulu hardcode di index.html, kini dipakai
// bergantian sebagai fallback berdasarkan urutan portofolio).
const PORTFOLIO_FALLBACK_SVG = [
  `<svg viewBox="0 0 300 220"><rect width="300" height="220" fill="#2c2d30"/><g stroke="#c09a5c" stroke-width="3" fill="none"><line x1="20" y1="180" x2="20" y2="40"/><line x1="60" y1="180" x2="60" y2="40"/><line x1="100" y1="180" x2="100" y2="40"/><line x1="140" y1="180" x2="140" y2="40"/><line x1="180" y1="180" x2="180" y2="40"/><line x1="220" y1="180" x2="220" y2="40"/><line x1="260" y1="180" x2="260" y2="40"/><line x1="10" y1="60" x2="270" y2="60"/><line x1="10" y1="160" x2="270" y2="160"/></g></svg>`,
  `<svg viewBox="0 0 300 220"><rect width="300" height="220" fill="#c2c3c6"/><text x="150" y="120" font-family="Barlow Condensed" font-size="46" font-weight="800" fill="#131315" text-anchor="middle">TAKA</text></svg>`,
  `<svg viewBox="0 0 300 220"><rect width="300" height="220" fill="#94969a"/><g stroke="#131315" stroke-width="4" fill="none"><path d="M40 180 L260 60"/><path d="M40 150 L230 45"/><path d="M40 120 L200 32"/></g></svg>`,
  `<svg viewBox="0 0 300 220"><rect width="300" height="220" fill="#c09a5c" opacity="0.85"/><g fill="#131315" opacity="0.8"><circle cx="80" cy="70" r="18"/><circle cx="150" cy="110" r="24"/><circle cx="220" cy="70" r="18"/><circle cx="150" cy="170" r="14"/></g></svg>`,
  `<svg viewBox="0 0 300 220"><rect width="300" height="220" fill="#dfe0e1"/><g stroke="#45474b" stroke-width="3"><line x1="20" y1="200" x2="20" y2="30"/><line x1="280" y1="200" x2="280" y2="30"/><line x1="20" y1="30" x2="280" y2="30"/><line x1="20" y1="90" x2="280" y2="90"/><line x1="20" y1="150" x2="280" y2="150"/></g></svg>`,
  `<svg viewBox="0 0 300 220"><rect width="300" height="220" fill="#45474b"/><path d="M0 160 L100 90 L180 130 L300 60 L300 220 L0 220 Z" fill="#c09a5c" opacity="0.6"/></svg>`,
];

const TONE_COLORS = {
  ink:"#2c2d30", steel:"#94969a", light:"#c2c3c6", gold:"#c09a5c"
};

let cart = {}; // id -> qty
let cartNotes = {}; // id -> catatan opsional
let activeCat = "all";
let searchTerm = "";
let shopQty = {}; // id -> jumlah yang sedang diatur di section Belanja (sebelum ditambah)
let modalProductId = null;
let modalQty = 1;

/* ===================== CART PERSISTENCE =====================
   Karena Katalog/Belanja/Home sekarang halaman terpisah (bukan cuma
   scroll di satu halaman), keranjang disimpan di localStorage browser
   supaya isinya tidak hilang saat pindah halaman. */
function saveCart(){
  try{
    localStorage.setItem('taka_cart', JSON.stringify(cart));
    localStorage.setItem('taka_cart_notes', JSON.stringify(cartNotes));
  }catch(e){ /* browser tidak mendukung localStorage, keranjang tetap jalan untuk sesi ini saja */ }
}
function loadCart(){
  try{
    cart = JSON.parse(localStorage.getItem('taka_cart') || '{}');
    cartNotes = JSON.parse(localStorage.getItem('taka_cart_notes') || '{}');
  }catch(e){ cart = {}; cartNotes = {}; }
}

/* ===================== LOAD DATA DARI DATABASE ===================== */
async function loadSiteData(){
  try{
    const res = await fetch(API_BASE + 'bootstrap.php');
    const data = await res.json();
    if(!data || data.ok === false) throw new Error(data && data.error || 'Gagal memuat data');
    CATS = data.categories || {};
    PRODUCTS = data.products || [];
    SETTINGS = data.settings || {};
    SOCIAL = data.social || {};
    PORTFOLIO_DATA = data.portfolio || [];
    BANNERS_DATA = data.banners || [];
    PACKAGES_DATA = data.packages || [];
    COURIERS = data.couriers || [];
    GOOGLE_CLIENT_ID = data.google_client_id || '';
  }catch(e){
    console.error('Gagal memuat data situs dari database:', e);
    showToast('Gagal memuat data dari server. Coba refresh halaman.');
  }
}

// Nomor WhatsApp aktif toko, diambil dari Admin CMS (Social Media / Settings),
// bukan lagi hardcode di file ini. Kalau database belum bisa dihubungi,
// tetap pakai nomor cadangan supaya tombol WA tidak rusak total.
function getWaNumber(){
  const fromSocial = SOCIAL.whatsapp && SOCIAL.whatsapp.active && SOCIAL.whatsapp.url ? SOCIAL.whatsapp.url : '';
  const fromSettings = SETTINGS.company_whatsapp || '';
  const raw = fromSocial || fromSettings || '6285607508549';
  const digits = String(raw).replace(/[^0-9]/g, '');
  return digits || '6285607508549';
}

/* ===================== SECURITY: escape teks sebelum masuk innerHTML =====================
   Semua teks yang berasal dari database (nama produk, judul portofolio,
   judul banner, dst - yang diisi lewat Admin CMS) di-escape dulu sebelum
   disisipkan ke innerHTML, supaya kalau ada karakter HTML/script di
   dalamnya (sengaja atau tidak), browser menampilkannya sebagai teks
   biasa, bukan mengeksekusinya sebagai markup/JavaScript (mencegah
   stored-XSS lewat data yang tersimpan di database). */
function escapeHtml(str){
  if(str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}
// Escape untuk teks yang akan disisipkan ke DALAM string JS literal (mis. di
// dalam onclick="fungsi('...')"). Dipakai SEBELUM escapeHtml() di atas, supaya
// urutan lapisannya benar: JS-escape dulu, baru HTML-attribute-escape.
function jsStringEscape(str){
  return String(str).replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '\\"').replace(/\n/g, '\\n');
}

/* ===================== THEME (dari Theme Settings di Admin CMS) =====================
   Menerapkan warna & bentuk tombol yang diatur owner sebagai CSS custom
   properties di :root. Kalau owner belum pernah mengatur (nilai kosong),
   variabel TIDAK di-set sama sekali, sehingga situs otomatis tetap
   memakai tema TAKA default yang sudah didefinisikan di css/styles.css. */
function applyTheme(){
  const map = {
    theme_primary_color:    '--primary-color',
    theme_secondary_color:  '--secondary-color',
    theme_accent_color:     '--accent-color',
    theme_background_color: '--background-color',
    theme_text_color:       '--text-color',
    theme_button_radius:    '--button-radius',
  };
  const root = document.documentElement.style;
  Object.entries(map).forEach(([settingKey, cssVar]) => {
    const val = SETTINGS[settingKey];
    if(val) root.setProperty(cssVar, val);
  });

  // Favicon dinamis (kalau owner sudah upload lewat Theme Settings/Settings)
  if(SETTINGS.favicon_path){
    let link = document.querySelector('link[rel="icon"]');
    if(!link){
      link = document.createElement('link');
      link.rel = 'icon';
      document.head.appendChild(link);
    }
    link.href = SETTINGS.favicon_path;
  }
}


/* ===================== INFO BISNIS, KONTAK & SOSIAL MEDIA =====================
   Mengisi elemen-elemen di topbar/hero/footer dengan data dari Admin CMS.
   Semua pencarian elemen pakai null-check karena tidak semua halaman
   (index/katalog/belanja) punya elemen yang sama (misal hero cuma di index.html). */
function bindSiteInfo(){
  // Ticker & link WhatsApp yang ada di semua halaman (topbar, footer, mobile menu)
  const ticker = document.querySelector('.ticker');
  if(ticker && SETTINGS.ticker_text) ticker.textContent = SETTINGS.ticker_text;

  const waNum = getWaNumber();
  document.querySelectorAll('.js-wa-link').forEach(a => { a.href = 'https://wa.me/' + waNum; });

  // Logo (kalau owner sudah upload logo sendiri lewat Theme Settings/Settings)
  if(SETTINGS.logo_path){
    document.querySelectorAll('.js-logo').forEach(img => { img.src = SETTINGS.logo_path; });
  }
  // Nama bisnis di judul tab browser (berguna kalau template ini dipakai owner lain)
  if(SETTINGS.company_name){
    document.title = document.title.replace(/TAKA( Teknik Adikarya Abadi)?/i, SETTINGS.company_name);
  }

  // Hero (index.html)
  const heroEyebrow = document.getElementById('heroEyebrow');
  if(heroEyebrow && SETTINGS.company_address) heroEyebrow.textContent = SETTINGS.company_address;
  const heroLead = document.getElementById('heroLead');
  if(heroLead && SETTINGS.business_description) heroLead.textContent = SETTINGS.business_description;
  for(let i=1;i<=3;i++){
    const v = document.getElementById('hs'+i+'v');
    const l = document.getElementById('hs'+i+'l');
    if(v && SETTINGS['hero_stat_'+i+'_value']) v.textContent = SETTINGS['hero_stat_'+i+'_value'];
    if(l && SETTINGS['hero_stat_'+i+'_label']) l.textContent = SETTINGS['hero_stat_'+i+'_label'];
  }

  // Footer (semua halaman)
  const fbd = document.getElementById('footBrandDesc');
  if(fbd && SETTINGS.business_description) fbd.textContent = SETTINGS.business_description;
  const fa = document.getElementById('footAddress');
  if(fa && SETTINGS.company_address) fa.textContent = SETTINGS.company_address;
  const fh = document.getElementById('footHours');
  if(fh && SETTINGS.company_hours) fh.textContent = SETTINGS.company_hours;
  const fe = document.getElementById('footEmail');
  if(fe && SETTINGS.company_email) fe.textContent = SETTINGS.company_email;
  const fp = document.getElementById('footPhone');
  if(fp && SETTINGS.company_whatsapp) fp.textContent = '+' + String(SETTINGS.company_whatsapp).replace(/^\+/, '');
  const fc = document.getElementById('footCopyright');
  if(fc && SETTINGS.footer_copyright) fc.textContent = SETTINGS.footer_copyright;

  // Social media di footer (hanya tampil kalau owner sudah isi & aktifkan)
  const socialList = document.getElementById('footSocialList');
  if(socialList){
    const platforms = [
      {key:'instagram', label:'Instagram'},
      {key:'tiktok', label:'TikTok'},
      {key:'facebook', label:'Facebook'},
      {key:'youtube', label:'YouTube'},
      {key:'website', label:'Website'},
    ];
    socialList.innerHTML = '';
    platforms.forEach(pl => {
      const s = SOCIAL[pl.key];
      if(s && s.active && s.url){
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.href = s.url; a.target = '_blank'; a.rel = 'noopener noreferrer'; a.textContent = pl.label;
        li.appendChild(a);
        socialList.appendChild(li);
      }
    });
  }
}

/* ===================== PORTOFOLIO (dari database) ===================== */
function portfolioMedia(item, idx){
  if(item.image){
    return `<img src="${item.image}" alt="${escapeHtml(item.title)}" loading="lazy" onerror="handlePortfolioImgError(this, ${idx})">`;
  }
  return PORTFOLIO_FALLBACK_SVG[idx % PORTFOLIO_FALLBACK_SVG.length];
}
function handlePortfolioImgError(imgEl, idx){
  imgEl.onerror = null;
  imgEl.outerHTML = PORTFOLIO_FALLBACK_SVG[idx % PORTFOLIO_FALLBACK_SVG.length];
}
function renderPortfolio(){
  const track = document.getElementById('portfolioTrack');
  if(!track) return;
  if(PORTFOLIO_DATA.length === 0){
    track.innerHTML = `<div style="padding:40px 10px; color:var(--steel-700);">Belum ada portofolio yang ditampilkan.</div>`;
    return;
  }
  track.innerHTML = PORTFOLIO_DATA.map((item, idx) => `
    <div class="portfolio-card">
      ${portfolioMedia(item, idx)}
      <div class="portfolio-cap"><b>${escapeHtml(item.title)}</b><span>${escapeHtml(item.subtitle)}</span></div>
    </div>
  `).join('');
}

/* ===================== BANNER / IKLAN (dari database) ===================== */
// Tipe link yang WAJIB dibuka di tab baru & aman (bukan halaman situs sendiri)
const BANNER_EXTERNAL_TYPES = ['whatsapp','instagram','facebook','tiktok','youtube','marketplace','external'];

function renderBanners(){
  const section = document.getElementById('bannerSection');
  const track = document.getElementById('bannerTrack');
  if(!track) return;
  if(BANNERS_DATA.length === 0){
    if(section) section.style.display = 'none';
    return;
  }
  if(section) section.style.display = '';
  track.innerHTML = BANNERS_DATA.map((b, idx) => `
    <div class="banner-card${b.link_url ? ' clickable' : ''}" onclick="bannerClickByIndex(${idx})" role="${b.link_url ? 'button' : ''}" tabindex="${b.link_url ? '0' : '-1'}">
      ${b.image ? `<img src="${b.image}" alt="${escapeHtml(b.title)}" loading="lazy">` : ''}
      <div class="banner-cap">
        ${b.title ? `<h4>${escapeHtml(b.title)}</h4>` : ''}
        ${b.subtitle ? `<p>${escapeHtml(b.subtitle)}</p>` : ''}
        ${b.button_text ? `<span class="btn gold sm">${escapeHtml(b.button_text)}</span>` : ''}
      </div>
    </div>
  `).join('');
}
function bannerClickByIndex(idx){
  const b = BANNERS_DATA[idx];
  if(!b || !b.link_url) return;
  if(BANNER_EXTERNAL_TYPES.includes(b.link_type)){
    window.open(b.link_url, '_blank', 'noopener,noreferrer');
  } else {
    window.location.href = b.link_url;
  }
}

/* ===================== PAKET WEBSITE / LAYANAN (dari Admin CMS) ===================== */
function renderPackages(){
  const section = document.getElementById('packagesSection');
  const grid = document.getElementById('packagesGrid');
  if(!grid) return;
  if(PACKAGES_DATA.length === 0){
    if(section) section.style.display = 'none';
    return;
  }
  if(section) section.style.display = '';
  grid.innerHTML = PACKAGES_DATA.map(pkg => `
    <div class="package-card${pkg.is_highlighted ? ' highlighted' : ''}">
      ${pkg.is_highlighted ? '<div class="package-badge">Rekomendasi</div>' : ''}
      <h4>${escapeHtml(pkg.name)}</h4>
      <div class="package-price">Rp ${pkg.price.toLocaleString('id-ID')}</div>
      ${pkg.duration_estimate ? `<div class="package-duration">${escapeHtml(pkg.duration_estimate)}</div>` : ''}
      ${pkg.features.length ? `<ul class="package-features">${pkg.features.map(f => `<li>${escapeHtml(f)}</li>`).join('')}</ul>` : ''}
      <a href="https://wa.me/${getWaNumber()}?text=${encodeURIComponent('Halo, saya tertarik dengan paket '+pkg.name)}" class="btn full ${pkg.is_highlighted ? 'gold' : 'outline'}" target="_blank" rel="noopener noreferrer">Tanya Paket Ini</a>
    </div>
  `).join('');
}


function renderFilters(){
  const row = document.getElementById('filterRow');
  if(!row) return;
  const all = [{key:'all', label:'Semua'}, ...Object.entries(CATS).map(([k,v])=>({key:k,label:v.label}))];
  row.innerHTML = all.map(c => `<button class="filter-chip ${activeCat===c.key?'active':''}" onclick="filterCat('${escapeHtml(jsStringEscape(c.key))}')">${escapeHtml(c.label)}</button>`).join('');
}

function swatchSVG(tone){
  const color = TONE_COLORS[tone] || '#94969a';
  return `<svg class="p-swatch" viewBox="0 0 200 150" preserveAspectRatio="xMidYMid slice">
    <rect width="200" height="150" fill="${color}"/>
    <rect width="200" height="150" fill="url(#g)" opacity="0.15"/>
    <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff"/><stop offset="1" stop-color="#000"/></linearGradient></defs>
    <path d="M0 110 L60 60 L120 100 L200 40 L200 150 L0 150 Z" fill="#000" opacity="0.08"/>
  </svg>`;
}

// Pakai foto asli kalau produk punya field "image", kalau tidak ada
// otomatis balik ke ilustrasi warna (swatchSVG) supaya tidak pernah kosong.
function productMedia(p){
  if(p.image){
    return `<img class="p-swatch" src="${p.image}" alt="${escapeHtml(p.name)}" loading="lazy" data-tone="${escapeHtml(p.tone)}" onerror="handleImgError(this)">`;
  }
  return swatchSVG(p.tone);
}
function handleImgError(imgEl){
  imgEl.onerror = null;
  imgEl.outerHTML = swatchSVG(imgEl.dataset.tone);
}

function renderProducts(){
  const grid = document.getElementById('productGrid');
  if(!grid) return;
  let list = PRODUCTS.filter(p => activeCat==='all' || p.cat===activeCat);
  if(searchTerm.trim()){
    const t = searchTerm.toLowerCase();
    list = list.filter(p => p.name.toLowerCase().includes(t) || p.spec.toLowerCase().includes(t));
  }
  if(list.length===0){
    grid.innerHTML = `<div style="grid-column:1/-1; text-align:center; padding:60px 0; color:var(--steel-700);">Produk tidak ditemukan. Coba kata kunci lain.</div>`;
    return;
  }
  grid.innerHTML = list.map(p => `
    <div class="product-card kerf-corners" onclick="openProductModal('${escapeHtml(jsStringEscape(p.id))}')" role="button" tabindex="0" onkeydown="if(event.key==='Enter')openProductModal('${escapeHtml(jsStringEscape(p.id))}')">
      <span class="kc-bl"></span><span class="kc-br"></span>
      <div class="p-media">
        <span class="p-badge">${escapeHtml(p.id)}</span>
        ${productMedia(p)}
      </div>
      <div class="p-body">
        <div class="p-cat">${CATS[p.cat].label}</div>
        <div class="p-name">${escapeHtml(p.name)}</div>
        <div class="p-spec">${escapeHtml(p.spec)}</div>
        <div class="p-bottom">
          <div class="p-price">Rp ${p.price.toLocaleString('id-ID')}<span> /${p.unit}</span></div>
          <span class="detail-link">Lihat Detail →</span>
        </div>
      </div>
    </div>
  `).join('');
}

function filterCat(cat){
  activeCat = cat;
  renderFilters();
  renderProducts();
  const section = document.getElementById('katalog');
  if(section) section.scrollIntoView({behavior:'smooth'});
}
function searchProducts(v){ searchTerm = v; renderProducts(); }

/* ===================== PRODUCT DETAIL MODAL (Katalog) ===================== */
function openProductModal(id){
  const p = PRODUCTS.find(p=>p.id===id);
  if(!p) return;
  modalProductId = id;
  modalQty = 1;
  renderProductModal();
  document.getElementById('overlay').classList.add('show');
  document.getElementById('productModal').classList.add('show');
}
function closeProductModal(){
  document.getElementById('productModal').classList.remove('show');
  document.getElementById('overlay').classList.remove('show');
}
function renderProductModal(){
  const p = PRODUCTS.find(p=>p.id===modalProductId);
  if(!p) return;
  document.getElementById('pmTitle').textContent = p.name;
  document.getElementById('pmBody').innerHTML = `
    <div class="pm-media">${productMedia(p)}</div>
    <div class="pm-cat">${CATS[p.cat].label}</div>
    <div class="pm-price">Rp ${p.price.toLocaleString('id-ID')}<span> /${p.unit}</span></div>
    <div class="pm-spec">${escapeHtml(p.spec)}</div>
    <p class="pm-desc">${escapeHtml(p.desc) || 'Belum ada deskripsi untuk produk ini.'}</p>
    <div class="field">
      <label>JUMLAH</label>
      <div class="qty-stepper">
        <button onclick="modalChangeQty(-1)">–</button><span id="pmQty">${modalQty}</span><button onclick="modalChangeQty(1)">+</button>
      </div>
    </div>
    <div class="field">
      <label>CATATAN (OPSIONAL)</label>
      <textarea id="pmNote" placeholder="Contoh: warna hitam, potong ukuran 60x40cm, dll"></textarea>
    </div>
    <button class="btn full gold" onclick="modalAddToCart()">Tambah ke Keranjang</button>
  `;
}
function modalChangeQty(delta){
  modalQty = Math.max(1, modalQty + delta);
  document.getElementById('pmQty').textContent = modalQty;
}
function modalAddToCart(){
  const note = document.getElementById('pmNote').value;
  addToCart(modalProductId, modalQty, note);
  closeProductModal();
}

/* ===================== BELANJA (quick shop list) ===================== */
function renderShopList(){
  const wrap = document.getElementById('shopList');
  if(!wrap) return;
  wrap.innerHTML = Object.keys(CATS).map(catKey => {
    const items = PRODUCTS.filter(p => p.cat===catKey);
    if(items.length===0) return '';
    return `<div class="shop-group">
      <h4 class="shop-group-title">${CATS[catKey].label}</h4>
      ${items.map(p => {
        const q = shopQty[p.id] || 1;
        return `<div class="shop-row">
          <div class="shop-thumb">${productMedia(p)}</div>
          <div class="shop-info">
            <div class="shop-name">${escapeHtml(p.name)}</div>
            <div class="shop-spec">${escapeHtml(p.spec)}</div>
          </div>
          <div class="shop-price">Rp ${p.price.toLocaleString('id-ID')}<span>/${p.unit}</span></div>
          <div class="qty-stepper">
            <button onclick="adjustShopQty('${escapeHtml(jsStringEscape(p.id))}',-1)">–</button><span id="sq-${escapeHtml(p.id)}">${q}</span><button onclick="adjustShopQty('${escapeHtml(jsStringEscape(p.id))}',1)">+</button>
          </div>
          <button class="btn gold sm" onclick="addFromShop('${escapeHtml(jsStringEscape(p.id))}')">+ Keranjang</button>
        </div>`;
      }).join('')}
    </div>`;
  }).join('');
}
function adjustShopQty(id, delta){
  const next = Math.max(1, (shopQty[id]||1) + delta);
  shopQty[id] = next;
  const el = document.getElementById('sq-'+id);
  if(el) el.textContent = next;
}
function addFromShop(id){
  const qty = shopQty[id] || 1;
  addToCart(id, qty);
  shopQty[id] = 1;
  const el = document.getElementById('sq-'+id);
  if(el) el.textContent = 1;
}

/* ===================== CART ===================== */
function addToCart(id, qty, note){
  qty = qty || 1;
  cart[id] = (cart[id]||0) + qty;
  if(note && note.trim()) cartNotes[id] = note.trim();
  saveCart();
  updateCartUI();
  showToast('Ditambahkan ke keranjang');
}
function changeQty(id, delta){
  cart[id] = (cart[id]||0) + delta;
  if(cart[id] <= 0){ delete cart[id]; delete cartNotes[id]; }
  saveCart();
  updateCartUI();
}
function removeItem(id){ delete cart[id]; delete cartNotes[id]; saveCart(); updateCartUI(); }

function cartCount(){ return Object.values(cart).reduce((a,b)=>a+b,0); }
function cartTotal(){
  return Object.entries(cart).reduce((sum,[id,qty])=>{
    const p = PRODUCTS.find(p=>p.id===id);
    return sum + (p ? p.price*qty : 0);
  },0);
}

function updateCartUI(){
  const badge = document.getElementById('cartBadge');
  const count = cartCount();
  badge.style.display = count>0 ? 'flex' : 'none';
  badge.textContent = count;

  const body = document.getElementById('cartBody');
  const foot = document.getElementById('cartFoot');
  const entries = Object.entries(cart);
  if(entries.length===0){
    body.innerHTML = `<div class="drawer-empty">Keranjang masih kosong.<br>Yuk mulai belanja material.</div>`;
    foot.innerHTML = `<button class="btn full" disabled>Checkout</button>`;
    return;
  }
  body.innerHTML = entries.map(([id,qty])=>{
    const p = PRODUCTS.find(p=>p.id===id);
    if(!p) return '';
    const note = cartNotes[id];
    return `<div class="cart-line">
      <div class="cl-swatch">${productMedia(p)}</div>
      <div class="cl-info">
        <div class="cl-name">${escapeHtml(p.name)}</div>
        <div class="cl-spec">${escapeHtml(p.spec)}</div>
        ${note ? `<div class="cl-note">📝 ${note}</div>` : ''}
        <div class="qty-stepper">
          <button onclick="changeQty('${escapeHtml(jsStringEscape(id))}',-1)">–</button><span>${qty}</span><button onclick="changeQty('${escapeHtml(jsStringEscape(id))}',1)">+</button>
        </div>
        <button class="cl-remove" onclick="removeItem('${escapeHtml(jsStringEscape(id))}')">Hapus</button>
      </div>
      <div class="cl-price">Rp ${(p.price*qty).toLocaleString('id-ID')}</div>
    </div>`;
  }).join('');

  foot.innerHTML = `
    <div class="drawer-sub"><span>Subtotal</span><b>Rp ${cartTotal().toLocaleString('id-ID')}</b></div>
    <button class="btn full gold" onclick="openCheckout()">Checkout</button>
  `;
}

function openCart(){ document.getElementById('overlay').classList.add('show'); document.getElementById('cartDrawer').classList.add('show'); }
function closeCart(){ document.getElementById('cartDrawer').classList.remove('show'); document.getElementById('overlay').classList.remove('show'); }
function closeAllOverlays(){ closeCart(); closeCheckout(); closeProductModal(); }

/* ===================== AKUN PELANGGAN (sesi, menu profil) ===================== */
let CUSTOMER = null;     // data pelanggan yang sedang login (atau null)
let CSRF_TOKEN = '';
let COURIERS = [];
let GOOGLE_CLIENT_ID = '';

function rupiah(n){ return 'Rp ' + Number(n||0).toLocaleString('id-ID'); }

async function loadSession(){
  try{
    const res = await fetch(API_BASE + 'auth.php', {credentials:'same-origin'});
    const data = await res.json();
    if(data && data.ok){ CUSTOMER = data.customer; CSRF_TOKEN = data.csrf; }
  }catch(e){ console.error('Gagal memuat sesi akun:', e); }
}

/** Panggil API JSON dengan token CSRF. Selalu mengembalikan objek {ok,...}. */
async function apiCall(file, body, method){
  method = method || (body ? 'POST' : 'GET');
  const opts = {method, credentials:'same-origin', headers:{}};
  if(method === 'POST'){
    opts.headers['Content-Type'] = 'application/json';
    opts.headers['X-CSRF-Token'] = CSRF_TOKEN;
    opts.body = JSON.stringify(body || {});
  }
  try{
    const res = await fetch(API_BASE + file, opts);
    const data = await res.json();
    if(data && data.csrf) CSRF_TOKEN = data.csrf;
    if(data && data.code === 'auth'){ CUSTOMER = null; renderAcctMenu(); }
    return data;
  }catch(e){
    console.error('API error', file, e);
    return {ok:false, error:'Tidak bisa terhubung ke server. Periksa koneksi lalu coba lagi.'};
  }
}

function currentPage(){ return (location.pathname.split('/').pop() || 'index.html') + location.search; }
function loginUrl(next){ return 'akun.html?mode=login&next=' + encodeURIComponent(next || currentPage()); }

function initials(name){
  const p = String(name||'?').trim().split(/\s+/).slice(0,2);
  return p.map(w => w.charAt(0).toUpperCase()).join('') || '?';
}
function avatarHtml(c, cls){
  if(c && c.avatar_url) return `<span class="avatar ${cls||''}"><img src="${escapeHtml(c.avatar_url)}" alt="" referrerpolicy="no-referrer"></span>`;
  return `<span class="avatar ${cls||''}">${escapeHtml(initials(c && c.full_name))}</span>`;
}

const ACCT_ICONS = {
  user:'<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>',
  box:'<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/></svg>',
  pin:'<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>',
  out:'<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>',
  in:'<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>',
};

function renderAcctMenu(counts){
  const menu = document.getElementById('acctMenu');
  const dot = document.getElementById('acctDot');
  const mm = document.getElementById('mmAccount');
  if(mm){
    mm.href = CUSTOMER ? 'akun.html' : loginUrl();
    mm.textContent = CUSTOMER ? 'Akun Saya' : 'Masuk / Daftar';
  }
  if(dot) dot.style.display = CUSTOMER ? 'block' : 'none';
  if(!menu) return;
  if(!CUSTOMER){
    menu.innerHTML = `
      <div class="acct-guest">
        <b>Selamat datang</b>
        <p>Masuk untuk memesan, menyimpan alamat, dan melacak pesanan Anda.</p>
        <a class="btn gold full" href="${loginUrl()}">Masuk</a>
        <a class="btn outline full" href="akun.html?mode=register&next=${encodeURIComponent(currentPage())}">Daftar Akun Baru</a>
      </div>`;
    return;
  }
  const c = counts || {};
  const badge = n => n > 0 ? `<em class="acct-count">${n}</em>` : '';
  menu.innerHTML = `
    <div class="acct-head">${avatarHtml(CUSTOMER)}<div><b>${escapeHtml(CUSTOMER.full_name)}</b><span>${escapeHtml(CUSTOMER.email)}</span></div></div>
    <a href="akun.html#profil" role="menuitem">${ACCT_ICONS.user}<span>Profil Saya</span></a>
    <a href="akun.html#pesanan" role="menuitem">${ACCT_ICONS.box}<span>Pesanan Saya</span>${badge((c.belum_bayar||0)+(c.dikemas||0)+(c.dikirim||0)+(c.beri_nilai||0))}</a>
    <a href="akun.html#alamat" role="menuitem">${ACCT_ICONS.pin}<span>Alamat Saya</span></a>
    <button type="button" role="menuitem" onclick="logoutCustomer()">${ACCT_ICONS.out}<span>Keluar</span></button>`;
}

async function toggleAcctMenu(ev){
  if(ev) ev.stopPropagation();
  const wrap = document.getElementById('acctWrap');
  if(!wrap) return;
  const open = !wrap.classList.contains('open');
  wrap.classList.toggle('open', open);
  document.getElementById('acctBtn').setAttribute('aria-expanded', open ? 'true' : 'false');
  if(open){
    const nav = document.querySelector('.navbar');
    if(nav) document.getElementById('acctMenu').style.setProperty('--menu-top', (nav.getBoundingClientRect().bottom + 6) + 'px');
    if(CUSTOMER){
      const r = await apiCall('account.php');
      if(r && r.ok) renderAcctMenu(r.counts);
    }
  }
}
function closeAcctMenu(){
  const wrap = document.getElementById('acctWrap');
  if(wrap){ wrap.classList.remove('open'); const b = document.getElementById('acctBtn'); if(b) b.setAttribute('aria-expanded','false'); }
}
document.addEventListener('click', e => { if(!e.target.closest('#acctWrap')) closeAcctMenu(); });
document.addEventListener('keydown', e => { if(e.key === 'Escape') closeAcctMenu(); });

async function logoutCustomer(){
  await apiCall('auth.php', {action:'logout'});
  CUSTOMER = null;
  closeAcctMenu();
  renderAcctMenu();
  showToast('Anda sudah keluar.');
  if(/akun\.html/.test(location.pathname)) location.href = 'akun.html';
}

/* ===================== PESAN VIA WHATSAPP (format pesan dipakai checkout & "Bayar via WhatsApp") ===================== */
/** o = {code, items:[{name,price,qty,note}], courier, shipping_cost, total, recipient, phone, address, notes, lat, lng} */
function buildOrderWaMessage(o){
  let msg = `Halo TAKA, saya ingin memesan (Order ID: ${o.code}):\n\n`;
  (o.items||[]).forEach(it => {
    msg += `- ${it.name} x${it.qty} = ${rupiah(it.price*it.qty)}\n`;
    if(it.note) msg += `  Catatan: ${it.note}\n`;
  });
  msg += `\nPengiriman: ${o.courier}${o.courier_eta ? ' (est. '+o.courier_eta+')' : ''}`;
  msg += `\nOngkos Kirim: ${o.shipping_cost>0 ? rupiah(o.shipping_cost) : 'Gratis'}`;
  msg += `\nTotal: ${rupiah(o.total)}`;
  msg += `\n\nPenerima: ${o.recipient}`;
  msg += `\nNo. WhatsApp: ${o.phone}`;
  msg += o.address ? `\nAlamat: ${o.address}` : `\nAmbil di Workshop`;
  if(o.notes) msg += `\nPatokan: ${o.notes}`;
  if(o.lat !== null && o.lat !== undefined && o.lng !== null && o.lng !== undefined) msg += `\nTitik lokasi: https://www.google.com/maps?q=${o.lat},${o.lng}`;
  msg += `\n\nMohon info cara pembayarannya. Terima kasih.`;
  return msg;
}
function waLink(msg){ return `https://wa.me/${getWaNumber()}?text=${encodeURIComponent(msg)}`; }

/* ===================== CHECKOUT (login, alamat detail + peta, jasa kirim, simpan ke database, bayar via WhatsApp) ===================== */
let checkoutStep = 1;
let placingOrder = false;
let ck = null; // state checkout: {addresses, addressId, newMode, courierId, pickupPhone, placed}

function openCheckout(){
  if(cartCount()===0) return;
  closeCart();
  if(!CUSTOMER){
    showToast('Silakan masuk dulu untuk melanjutkan pesanan. Keranjang Anda tetap tersimpan.');
    setTimeout(() => { location.href = loginUrl(); }, 900);
    return;
  }
  checkoutStep = 1;
  ck = {addresses:[], addressId:0, newMode:false, courierId:0, pickupPhone:(CUSTOMER.phone||''), placed:null};
  document.getElementById('overlay').classList.add('show');
  document.getElementById('checkoutModal').classList.add('show');
  document.getElementById('checkoutBody').innerHTML = '<p style="color:var(--steel-700);">Memuat data pengiriman…</p>';
  loadCheckoutData();
}
function closeCheckout(){
  if(typeof AddressForm !== 'undefined') AddressForm.destroy('ck');
  document.getElementById('checkoutModal').classList.remove('show');
  document.getElementById('overlay').classList.remove('show');
}

async function loadCheckoutData(){
  const r = await apiCall('account.php');
  if(!r.ok){
    if(r.code === 'auth'){ closeCheckout(); location.href = loginUrl(); return; }
    document.getElementById('checkoutBody').innerHTML = `<p>${escapeHtml(r.error||'Gagal memuat data.')}</p>`;
    return;
  }
  CUSTOMER = r.customer;
  ck.addresses = r.addresses || [];
  const def = ck.addresses.find(a => a.is_default) || ck.addresses[0];
  ck.addressId = def ? def.id : 0;
  ck.newMode = ck.addresses.length === 0;
  const firstDelivery = COURIERS.find(c => c.method !== 'pickup') || COURIERS[0];
  ck.courierId = ck.courierId || (firstDelivery ? firstDelivery.id : 0);
  renderCheckout();
}

function selectedCourier(){ return COURIERS.find(c => c.id === ck.courierId) || null; }
function selectedAddress(){ return ck.addresses.find(a => a.id === ck.addressId) || null; }

function courierLabel(c){ return c ? (c.service ? `${c.name} - ${c.service}` : c.name) : '-'; }

function renderCheckout(){
  const body = document.getElementById('checkoutBody');
  const title = document.getElementById('checkoutTitle');
  const track = `<div class="steps-track">
    <div class="${checkoutStep>=1?'done':''}"></div><div class="${checkoutStep>=2?'done':''}"></div><div class="${checkoutStep>=3?'done':''}"></div>
  </div>`;

  if(checkoutStep===1){
    if(typeof AddressForm !== 'undefined') AddressForm.destroy('ck');
    title.textContent = 'Pengiriman & Alamat';
    if(!COURIERS.length){
      body.innerHTML = `${track}<p>Pilihan pengiriman belum tersedia. Hubungi kami via WhatsApp.</p>`;
      return;
    }
    const courierRows = COURIERS.map(c => `
      <label class="opt-card${c.id===ck.courierId?' on':''}">
        <input type="radio" name="ckCourier" value="${c.id}" ${c.id===ck.courierId?'checked':''}>
        <span class="opt-main"><b>${escapeHtml(c.name)}</b><small>${escapeHtml(c.service||'')}${c.eta ? ' · est. '+escapeHtml(c.eta) : ''}</small></span>
        <span class="opt-price">${c.cost>0 ? rupiah(c.cost) : 'Gratis'}</span>
      </label>`).join('');

    body.innerHTML = `${track}
      <div class="ck-section">
        <h4 class="ck-title">Jasa Pengiriman</h4>
        <div class="opt-list" id="ckCouriers">${courierRows}</div>
      </div>
      <div class="ck-section" id="ckPickupBox" style="display:none;">
        <h4 class="ck-title">Kontak Pengambilan</h4>
        <p class="ck-hint">Ambil pesanan di workshop kami. Alamat: ${escapeHtml(SETTINGS.company_address||'Kabupaten Bekasi, Jawa Barat')}.</p>
        <div class="field"><label for="ckPickupPhone">NO. WHATSAPP ANDA *</label><input type="tel" inputmode="tel" id="ckPickupPhone" value="${escapeHtml(ck.pickupPhone)}" placeholder="0856-0750-8549"></div>
      </div>
      <div class="ck-section" id="ckAddrBox">
        <h4 class="ck-title">Alamat Pengiriman</h4>
        <div id="ckSavedAddrs"></div>
        <div id="ckNewAddr"></div>
      </div>
      <button class="btn full gold" id="ckNextBtn">Tinjau Pesanan</button>`;

    document.getElementById('ckCouriers').addEventListener('change', e => {
      if(e.target.name !== 'ckCourier') return;
      ck.courierId = parseInt(e.target.value, 10);
      document.querySelectorAll('#ckCouriers .opt-card').forEach(l => l.classList.toggle('on', l.querySelector('input').checked));
      applyCourierVisibility();
    });
    document.getElementById('ckNextBtn').addEventListener('click', goStep2);
    renderSavedAddresses();
    applyCourierVisibility();
  } else if(checkoutStep===2){
    title.textContent = 'Konfirmasi & Kirim Pesanan';
    const c = selectedCourier();
    const a = selectedAddress();
    const items = Object.entries(cart).map(([id,qty])=>{
      const p = PRODUCTS.find(p=>p.id===id);
      if(!p) return '';
      const note = cartNotes[id];
      return `<div class="summary-row"><span>${escapeHtml(p.name)} × ${qty}${note ? `<br><small style="color:var(--steel-700);">📝 ${escapeHtml(note)}</small>` : ''}</span><span>${rupiah(p.price*qty)}</span></div>`;
    }).join('');
    const shipCost = c ? c.cost : 0;
    const total = cartTotal() + shipCost;
    const dest = c && c.method === 'pickup'
      ? `<b>Ambil di Workshop</b><br>${escapeHtml(SETTINGS.company_address||'')}<br>WhatsApp: ${escapeHtml(ck.pickupPhone)}`
      : (a ? `<b>${escapeHtml(a.recipient_name)}</b> · ${escapeHtml(a.phone)}<br>${escapeHtml(addrLine(a))}${a.notes ? '<br><small>Patokan: '+escapeHtml(a.notes)+'</small>' : ''}${a.latitude!==null ? '<br><small>📍 Titik peta tersimpan</small>' : ''}` : '-');
    body.innerHTML = `${track}
      <div class="ck-box"><div class="ck-box-title">Dikirim ke</div><div>${dest}</div></div>
      <div class="ck-box"><div class="ck-box-title">Jasa pengiriman</div><div>${escapeHtml(courierLabel(c))}${c && c.eta ? ' · est. '+escapeHtml(c.eta) : ''}</div></div>
      <div style="margin:14px 0;">${items}</div>
      <div class="summary-row"><span>Subtotal</span><span>${rupiah(cartTotal())}</span></div>
      <div class="summary-row"><span>Ongkos Kirim</span><span>${shipCost>0?rupiah(shipCost):'Gratis'}</span></div>
      <div class="summary-row total"><span>Total</span><span>${rupiah(total)}</span></div>
      <p class="ck-hint" style="margin:14px 0 0;">
        Klik tombol di bawah untuk menyimpan pesanan &amp; mengirim rinciannya ke WhatsApp kami. Pembayaran &amp; konfirmasi akhir dilakukan langsung lewat chat WhatsApp.
      </p>
      <div class="ck-actions">
        <button class="btn outline" onclick="backToStep1()">← Ubah</button>
        <button class="btn gold" id="placeOrderBtn" onclick="placeOrder()">Pesan via WhatsApp</button>
      </div>`;
  } else {
    // Langkah 3: pesanan tersimpan
    const o = ck.placed;
    title.textContent = 'Pesanan Tersimpan';
    body.innerHTML = `${track}
      <div class="ck-done">
        <div class="ck-done-icon">✓</div>
        <h3>Terima kasih!</h3>
        <p>Pesanan <b class="mono">${escapeHtml(o.code)}</b> sudah tersimpan dengan status <b>Belum Bayar</b>.<br>Lanjutkan pembayaran lewat WhatsApp. Jika WhatsApp tidak terbuka otomatis, tekan tombol di bawah.</p>
        <a class="btn gold full" href="${waLink(buildOrderWaMessage(o))}" target="_blank" rel="noopener noreferrer">Buka WhatsApp</a>
        <a class="btn outline full" href="akun.html#pesanan/${encodeURIComponent(o.code)}" style="margin-top:10px;">Lihat Pesanan Saya</a>
      </div>`;
  }
}

function addrLine(a){
  return [a.street, a.village ? 'Kel/Desa '+a.village : '', a.district ? 'Kec. '+a.district : '', a.city, a.province, a.postal_code]
    .filter(Boolean).join(', ');
}

function applyCourierVisibility(){
  const c = selectedCourier();
  const pickup = !!c && c.method === 'pickup';
  document.getElementById('ckPickupBox').style.display = pickup ? '' : 'none';
  document.getElementById('ckAddrBox').style.display = pickup ? 'none' : '';
  if(!pickup && ck.newMode) mountNewAddressForm();
}

function renderSavedAddresses(){
  const box = document.getElementById('ckSavedAddrs');
  if(!box) return;
  if(!ck.addresses.length){ box.innerHTML = ''; return; }
  const cards = ck.addresses.map(a => `
    <label class="opt-card addr-card${(!ck.newMode && a.id===ck.addressId)?' on':''}">
      <input type="radio" name="ckAddr" value="${a.id}" ${(!ck.newMode && a.id===ck.addressId)?'checked':''}>
      <span class="opt-main">
        <b>${escapeHtml(a.label)} · ${escapeHtml(a.recipient_name)}${a.is_default ? ' <em class="tag-default">Utama</em>' : ''}</b>
        <small>${escapeHtml(a.phone)}</small>
        <small>${escapeHtml(addrLine(a))}</small>
        ${a.latitude!==null ? '<small>📍 Ada titik peta</small>' : ''}
      </span>
    </label>`).join('');
  box.innerHTML = `<div class="opt-list">${cards}
    <button type="button" class="opt-card add-new${ck.newMode?' on':''}" id="ckAddNewBtn"><span class="opt-main"><b>＋ Tambah alamat baru</b></span></button></div>`;
  box.querySelectorAll('input[name=ckAddr]').forEach(inp => inp.addEventListener('change', () => {
    ck.addressId = parseInt(inp.value, 10); ck.newMode = false;
    if(typeof AddressForm !== 'undefined') AddressForm.destroy('ck');
    document.getElementById('ckNewAddr').innerHTML = '';
    renderSavedAddresses();
  }));
  document.getElementById('ckAddNewBtn').addEventListener('click', () => {
    ck.newMode = true; renderSavedAddresses(); mountNewAddressForm();
  });
}

function mountNewAddressForm(){
  const host = document.getElementById('ckNewAddr');
  if(!host || host.firstChild) return;
  host.innerHTML = AddressForm.html('ck', {recipient_name: CUSTOMER.full_name, phone: CUSTOMER.phone || ''})
    + `<p class="ck-hint">Alamat ini otomatis tersimpan di akun Anda untuk pesanan berikutnya.</p>`;
  AddressForm.init('ck');
}

function backToStep1(){ checkoutStep = 1; renderCheckout(); }

async function goStep2(){
  const c = selectedCourier();
  if(!c){ showToast('Pilih jasa pengiriman terlebih dahulu'); return; }
  const btn = document.getElementById('ckNextBtn');

  if(c.method === 'pickup'){
    const ph = document.getElementById('ckPickupPhone').value.trim();
    const digits = ph.replace(/[^0-9]/g,'');
    if(digits.length < 9 || digits.length > 15){ showToast('Isi nomor WhatsApp yang valid'); return; }
    ck.pickupPhone = ph;
    checkoutStep = 2; renderCheckout(); return;
  }

  if(ck.newMode){
    const a = AddressForm.read('ck');
    const err = AddressForm.validate(a);
    if(err){ showToast(err); return; }
    if(btn){ btn.disabled = true; btn.textContent = 'Menyimpan alamat…'; }
    const r = await apiCall('account.php', Object.assign({action:'address_save', is_default: ck.addresses.length === 0}, a));
    if(btn){ btn.disabled = false; btn.textContent = 'Tinjau Pesanan'; }
    if(!r.ok){ showToast(r.error || 'Gagal menyimpan alamat'); return; }
    ck.addresses = r.addresses; ck.addressId = r.address_id; ck.newMode = false;
  }
  if(!selectedAddress()){ showToast('Pilih atau isi alamat pengiriman'); return; }
  checkoutStep = 2; renderCheckout();
}

async function placeOrder(){
  if(placingOrder) return;
  const btn = document.getElementById('placeOrderBtn');
  const c = selectedCourier();
  if(!c) return;

  const payload = {
    courier_id: c.id,
    address_id: c.method === 'pickup' ? 0 : ck.addressId,
    customer_phone: c.method === 'pickup' ? ck.pickupPhone : '',
    items: Object.entries(cart).map(([id,qty]) => ({ id, qty, note: cartNotes[id] || '' })),
  };

  // Buka tab WhatsApp SEKARANG (masih dalam klik pengguna) supaya tidak diblokir popup-blocker
  // (terutama Safari iPhone/iPad); alamatnya diisi setelah pesanan tersimpan.
  let waWin = null;
  try{ waWin = window.open('', '_blank'); if(waWin) waWin.opener = null; }catch(e){ waWin = null; }

  placingOrder = true;
  if(btn){ btn.disabled = true; btn.textContent = 'Menyimpan pesanan…'; }
  const result = await apiCall('order_create.php', payload);
  placingOrder = false;
  if(btn){ btn.disabled = false; btn.textContent = 'Pesan via WhatsApp'; }

  if(!result || !result.ok){
    if(waWin) waWin.close();
    if(result && result.code === 'auth'){ closeCheckout(); location.href = loginUrl(); return; }
    showToast((result && result.error) || 'Gagal menyimpan pesanan. Coba lagi.');
    return;
  }

  const o = {
    code: result.order_code, items: result.items, courier: result.courier, courier_eta: result.courier_eta,
    shipping_cost: result.shipping_cost, total: result.total, recipient: result.recipient, phone: result.phone,
    address: result.address, notes: result.notes, lat: result.lat, lng: result.lng,
  };
  if(waWin){ waWin.location.href = waLink(buildOrderWaMessage(o)); }

  cart = {}; cartNotes = {};
  saveCart(); updateCartUI();
  ck.placed = o;
  checkoutStep = 3;
  renderCheckout();
}

/* ===================== PORTFOLIO GALLERY ===================== */
function scrollPortfolio(dir){
  const track = document.getElementById('portfolioTrack');
  if(track) track.scrollBy({left: dir * (track.clientWidth * 0.8), behavior: 'smooth'});
}

/* ===================== MISC UI ===================== */
function toggleSearch(){
  const wrap = document.getElementById('searchWrap');
  wrap.classList.toggle('open');
  if(wrap.classList.contains('open')) document.getElementById('searchInput').focus();
}
function toggleMobileMenu(state){ document.getElementById('mobileMenu').classList.toggle('show', state); }
function showToast(msg){
  const t = document.getElementById('toast');
  t.textContent = msg; t.classList.add('show');
  clearTimeout(window._toastTimer);
  window._toastTimer = setTimeout(()=>t.classList.remove('show'), 2400);
}
function submitCustom(){
  const name = document.getElementById('ccName').value;
  const phone = document.getElementById('ccPhone').value;
  if(!name || !phone){ showToast('Isi nama dan nomor WhatsApp terlebih dahulu'); return; }
  showToast('Permintaan estimasi terkirim. Tim kami akan menghubungi Anda.');
  document.getElementById('ccName').value='';
  document.getElementById('ccPhone').value='';
  document.getElementById('ccNote').value='';
}

/* ===================== INIT ===================== */
async function initApp(){
  loadCart();
  await Promise.all([loadSiteData(), loadSession()]);

  // Kalau datang dari link kategori di halaman lain, contoh: katalog.html?cat=plat
  const urlCat = new URLSearchParams(location.search).get('cat');
  if(urlCat && CATS[urlCat]) activeCat = urlCat;

  renderFilters();
  renderProducts();
  renderShopList();
  renderPortfolio();
  renderBanners();
  renderPackages();
  bindSiteInfo();
  applyTheme();
  updateCartUI();
  renderAcctMenu();
  if(typeof onAppReady === 'function') onAppReady();
}
initApp();
