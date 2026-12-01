/* =====================================================================
   js/address.js — formulir alamat + peta lokasi (dipakai di checkout
   dan halaman akun). Peta memakai Leaflet (disimpan lokal di
   assets/vendor/leaflet) + OpenStreetMap. Pencarian tempat & isi-alamat-
   otomatis memakai Nominatim (butuh internet; kalau gagal, pelanggan tetap
   bisa menggeser pin / mengisi alamat manual).
   ===================================================================== */
const AddressForm = (function(){

  const PROVINCES = [
    'Aceh','Sumatera Utara','Sumatera Barat','Riau','Kepulauan Riau','Jambi','Sumatera Selatan',
    'Kepulauan Bangka Belitung','Bengkulu','Lampung','DKI Jakarta','Jawa Barat','Banten','Jawa Tengah',
    'DI Yogyakarta','Jawa Timur','Bali','Nusa Tenggara Barat','Nusa Tenggara Timur','Kalimantan Barat',
    'Kalimantan Tengah','Kalimantan Selatan','Kalimantan Timur','Kalimantan Utara','Sulawesi Utara',
    'Gorontalo','Sulawesi Tengah','Sulawesi Barat','Sulawesi Selatan','Sulawesi Tenggara','Maluku',
    'Maluku Utara','Papua','Papua Barat','Papua Barat Daya','Papua Selatan','Papua Tengah','Papua Pegunungan'
  ];
  // Titik awal peta: workshop TAKA, Kabupaten Bekasi
  const DEFAULT_CENTER = [-6.2615, 107.1529];
  const LEAFLET_BASE = 'assets/vendor/leaflet/';
  const maps = {}; // prefix -> {map, marker}
  let leafletPromise = null;

  function esc(s){
    return String(s === null || s === undefined ? '' : s)
      .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
  }

  function loadLeaflet(){
    if(window.L && window.L.map) return Promise.resolve();
    if(leafletPromise) return leafletPromise;
    leafletPromise = new Promise((resolve, reject) => {
      const css = document.createElement('link');
      css.rel = 'stylesheet'; css.href = LEAFLET_BASE + 'leaflet.css';
      document.head.appendChild(css);
      const s = document.createElement('script');
      s.src = LEAFLET_BASE + 'leaflet.js';
      s.onload = () => {
        L.Icon.Default.prototype.options.imagePath = LEAFLET_BASE + 'images/';
        resolve();
      };
      s.onerror = () => { leafletPromise = null; reject(new Error('Leaflet gagal dimuat')); };
      document.head.appendChild(s);
    });
    return leafletPromise;
  }

  /** HTML formulir. prefix = awalan id unik; d = data awal (objek alamat). */
  function html(prefix, d){
    d = d || {};
    const id = k => prefix + '_' + k;
    const provOpts = ['<option value="">Pilih provinsi…</option>']
      .concat(PROVINCES.map(p => `<option value="${esc(p)}"${d.province===p?' selected':''}>${esc(p)}</option>`)).join('');
    const labels = ['Rumah','Kantor','Proyek','Gudang'];
    const labelChips = labels.map(l =>
      `<button type="button" class="addr-chip${(d.label||'Rumah')===l?' on':''}" data-label="${l}">${l}</button>`).join('');
    return `
    <div class="addr-form" id="${id('form')}">
      <div class="field"><label>LABEL ALAMAT</label>
        <div class="addr-chips" id="${id('chips')}">${labelChips}</div>
        <input type="hidden" id="${id('label')}" value="${esc(d.label||'Rumah')}">
      </div>
      <div class="form-row">
        <div class="field"><label for="${id('recipient')}">NAMA PENERIMA *</label><input type="text" id="${id('recipient')}" autocomplete="name" value="${esc(d.recipient_name)}"></div>
        <div class="field"><label for="${id('phone')}">NO. WHATSAPP PENERIMA *</label><input type="tel" inputmode="tel" id="${id('phone')}" autocomplete="tel" placeholder="0856-0750-8549" value="${esc(d.phone)}"></div>
      </div>
      <div class="form-row">
        <div class="field"><label for="${id('province')}">PROVINSI *</label><select id="${id('province')}">${provOpts}</select></div>
        <div class="field"><label for="${id('city')}">KOTA / KABUPATEN *</label><input type="text" id="${id('city')}" placeholder="Contoh: Kabupaten Bekasi" value="${esc(d.city)}"></div>
      </div>
      <div class="form-row">
        <div class="field"><label for="${id('district')}">KECAMATAN *</label><input type="text" id="${id('district')}" value="${esc(d.district)}"></div>
        <div class="field"><label for="${id('village')}">KELURAHAN / DESA</label><input type="text" id="${id('village')}" value="${esc(d.village)}"></div>
      </div>
      <div class="form-row">
        <div class="field"><label for="${id('postal')}">KODE POS</label><input type="text" inputmode="numeric" maxlength="5" id="${id('postal')}" value="${esc(d.postal_code)}"></div>
        <div class="field"><label for="${id('notes')}">PATOKAN / CATATAN KURIR</label><input type="text" id="${id('notes')}" placeholder="Pagar hitam, sebelah toko…" value="${esc(d.notes)}"></div>
      </div>
      <div class="field"><label for="${id('street')}">ALAMAT LENGKAP * (jalan, nomor, RT/RW, gedung)</label><textarea id="${id('street')}" rows="2">${esc(d.street)}</textarea></div>

      <div class="field">
        <label>TITIK LOKASI DI PETA <span class="addr-opt">(opsional, membantu kurir)</span></label>
        <div class="map-tools">
          <input type="text" id="${id('mapq')}" placeholder="Cari lokasi / nama tempat…" aria-label="Cari lokasi">
          <button type="button" class="btn outline sm" id="${id('mapsearch')}">Cari</button>
          <button type="button" class="btn outline sm" id="${id('mygps')}">Lokasi Saya</button>
        </div>
        <div class="map-box" id="${id('map')}"><div class="map-placeholder">Memuat peta…</div></div>
        <div class="map-meta">
          <span id="${id('coords')}" class="mono">Belum ada titik dipilih. Ketuk peta atau geser pin.</span>
          <span>
            <button type="button" class="link-btn" id="${id('revgeo')}">Isi alamat dari titik peta</button>
            <button type="button" class="link-btn" id="${id('clearpin')}">Hapus titik</button>
          </span>
        </div>
        <input type="hidden" id="${id('lat')}" value="${d.latitude ?? ''}">
        <input type="hidden" id="${id('lng')}" value="${d.longitude ?? ''}">
      </div>
    </div>`;
  }

  function setCoords(prefix, lat, lng){
    const g = k => document.getElementById(prefix + '_' + k);
    if(lat === null){
      g('lat').value = ''; g('lng').value = '';
      g('coords').textContent = 'Belum ada titik dipilih. Ketuk peta atau geser pin.';
      return;
    }
    g('lat').value = lat.toFixed(7); g('lng').value = lng.toFixed(7);
    g('coords').textContent = `Titik: ${lat.toFixed(5)}, ${lng.toFixed(5)}`;
  }

  function placeMarker(prefix, lat, lng, zoom){
    const m = maps[prefix]; if(!m) return;
    if(!m.marker){
      m.marker = L.marker([lat, lng], {draggable:true}).addTo(m.map);
      m.marker.on('dragend', () => { const p = m.marker.getLatLng(); setCoords(prefix, p.lat, p.lng); });
    } else {
      m.marker.setLatLng([lat, lng]);
    }
    setCoords(prefix, lat, lng);
    m.map.setView([lat, lng], zoom || Math.max(m.map.getZoom(), 16));
  }

  async function initMap(prefix){
    const box = document.getElementById(prefix + '_map');
    if(!box) return;
    try{
      await loadLeaflet();
    }catch(e){
      box.innerHTML = '<div class="map-placeholder">Peta tidak dapat dimuat. Anda tetap bisa mengisi alamat secara manual.</div>';
      return;
    }
    if(!document.body.contains(box)) return; // formulir sudah ditutup saat Leaflet dimuat
    box.innerHTML = '';
    const lat0 = parseFloat(document.getElementById(prefix + '_lat').value);
    const lng0 = parseFloat(document.getElementById(prefix + '_lng').value);
    const has = !isNaN(lat0) && !isNaN(lng0);
    const map = L.map(box, {scrollWheelZoom:false, tap:true}).setView(has ? [lat0, lng0] : DEFAULT_CENTER, has ? 16 : 11);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19, attribution: '&copy; OpenStreetMap'
    }).addTo(map);
    maps[prefix] = {map, marker:null};
    if(has) placeMarker(prefix, lat0, lng0, 16);
    map.on('click', e => placeMarker(prefix, e.latlng.lat, e.latlng.lng));
    // Kontainer bisa berubah ukuran (modal baru terbuka) - paksa hitung ulang
    const refresh = () => {
      const m = maps[prefix];
      if(m && m.map === map && document.body.contains(box)){ try{ map.invalidateSize(); }catch(e){} }
    };
    setTimeout(refresh, 150);
    setTimeout(refresh, 600);
  }

  async function geocode(q){
    const url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&countrycodes=id&accept-language=id&q=' + encodeURIComponent(q);
    const res = await fetch(url, {headers:{'Accept':'application/json'}});
    if(!res.ok) throw new Error('geocode');
    const arr = await res.json();
    return arr[0] ? {lat:parseFloat(arr[0].lat), lng:parseFloat(arr[0].lon)} : null;
  }

  async function reverse(lat, lng){
    const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&zoom=18&accept-language=id&lat=${lat}&lon=${lng}`;
    const res = await fetch(url, {headers:{'Accept':'application/json'}});
    if(!res.ok) throw new Error('reverse');
    return res.json();
  }

  function toast(msg){ if(typeof showToast === 'function') showToast(msg); else alert(msg); }

  /** Pasang semua event pada formulir yang sudah dirender. */
  function init(prefix){
    const g = k => document.getElementById(prefix + '_' + k);
    g('chips').addEventListener('click', e => {
      const b = e.target.closest('.addr-chip'); if(!b) return;
      g('chips').querySelectorAll('.addr-chip').forEach(x => x.classList.remove('on'));
      b.classList.add('on'); g('label').value = b.dataset.label;
    });
    const doSearch = async () => {
      const q = g('mapq').value.trim(); if(!q) return;
      if(!maps[prefix]){ toast('Peta belum siap.'); return; }
      try{
        const r = await geocode(q);
        if(!r){ toast('Lokasi tidak ditemukan. Coba kata kunci lain.'); return; }
        placeMarker(prefix, r.lat, r.lng, 17);
      }catch(e){ toast('Pencarian lokasi gagal. Periksa koneksi internet.'); }
    };
    g('mapsearch').addEventListener('click', doSearch);
    g('mapq').addEventListener('keydown', e => { if(e.key === 'Enter'){ e.preventDefault(); doSearch(); } });
    g('mygps').addEventListener('click', () => {
      if(!maps[prefix]){ toast('Peta belum siap.'); return; }
      if(!navigator.geolocation){ toast('Perangkat tidak mendukung lokasi.'); return; }
      navigator.geolocation.getCurrentPosition(
        pos => placeMarker(prefix, pos.coords.latitude, pos.coords.longitude, 17),
        () => toast('Izin lokasi ditolak / lokasi tidak tersedia. Geser pin secara manual.'),
        {enableHighAccuracy:true, timeout:10000}
      );
    });
    g('clearpin').addEventListener('click', () => {
      const m = maps[prefix];
      if(m && m.marker){ m.map.removeLayer(m.marker); m.marker = null; }
      setCoords(prefix, null);
    });
    g('revgeo').addEventListener('click', async () => {
      const lat = parseFloat(g('lat').value), lng = parseFloat(g('lng').value);
      if(isNaN(lat) || isNaN(lng)){ toast('Pilih titik di peta terlebih dahulu.'); return; }
      try{
        const r = await reverse(lat, lng);
        const a = r.address || {};
        const prov = PROVINCES.find(p => p.toLowerCase() === String(a.state||'').toLowerCase());
        if(prov) g('province').value = prov;
        const city = a.city || a.county || a.regency || a.town || '';
        if(city) g('city').value = city;
        const dist = a.city_district || a.municipality || a.suburb || '';
        if(dist) g('district').value = dist;
        const vil = a.village || a.neighbourhood || a.quarter || '';
        if(vil) g('village').value = vil;
        if(a.postcode) g('postal').value = String(a.postcode).slice(0,5);
        const road = [a.road, a.house_number].filter(Boolean).join(' ');
        if(road && !g('street').value.trim()) g('street').value = road;
        toast('Alamat diisi dari peta. Mohon periksa kembali kebenarannya.');
      }catch(e){ toast('Gagal mengambil alamat dari peta. Isi manual saja.'); }
    });
    initMap(prefix);
  }

  /** Ambil nilai formulir sebagai objek siap kirim ke api/account.php. */
  function read(prefix){
    const v = k => (document.getElementById(prefix + '_' + k) || {value:''}).value.trim();
    return {
      label: v('label') || 'Rumah', recipient_name: v('recipient'), phone: v('phone'),
      province: v('province'), city: v('city'), district: v('district'), village: v('village'),
      postal_code: v('postal'), street: v('street'), notes: v('notes'),
      latitude: v('lat') === '' ? null : parseFloat(v('lat')),
      longitude: v('lng') === '' ? null : parseFloat(v('lng')),
    };
  }

  /** Validasi sisi klien (server tetap memvalidasi ulang). Mengembalikan pesan error atau null. */
  function validate(a){
    if(!a.recipient_name) return 'Nama penerima wajib diisi.';
    const digits = a.phone.replace(/[^0-9]/g,'');
    if(digits.length < 9 || digits.length > 15) return 'Nomor WhatsApp penerima tidak valid.';
    if(!a.province) return 'Pilih provinsi.';
    if(!a.city) return 'Kota/Kabupaten wajib diisi.';
    if(!a.district) return 'Kecamatan wajib diisi.';
    if(!a.street) return 'Alamat lengkap wajib diisi.';
    if(a.postal_code && !/^[0-9]{5}$/.test(a.postal_code)) return 'Kode pos harus 5 digit angka.';
    return null;
  }

  /** Bersihkan peta saat formulir dibuang dari DOM. */
  function destroy(prefix){
    const m = maps[prefix];
    if(m){ delete maps[prefix]; try{ m.map.off(); m.map.remove(); }catch(e){} }
  }

  return {html, init, read, validate, destroy, PROVINCES};
})();
