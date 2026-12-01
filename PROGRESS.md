# PROGRESS.md — TAKA Teknik Adikarya Abadi

Dokumen ini merangkum status pengerjaan seluruh 4 tahap (Step 1–4). Untuk
detail cara pakai sehari-hari, lihat `README.md`. Untuk audit struktur
project sebelum migrasi ke database, lihat `PROJECT_AUDIT.md`.

**STATUS KESELURUHAN: STEP 1–5 SELESAI ✅**

---

## RINGKASAN PER TAHAP

| Step | Fokus | Status |
|---|---|---|
| 1 | Audit, database dasar, koneksi PHP, login & dashboard admin dasar | ✅ Selesai |
| 2 | Admin CMS penuh: CRUD Produk/Kategori/Portofolio/Banner, Social Media, Settings | ✅ Selesai |
| 3 | Frontend terhubung ke database, checkout tersimpan, WhatsApp dinamis, responsive mobile | ✅ Selesai |
| 4 | Theme Settings, Website Packages, Order Management, security & responsive final check | ✅ Selesai |

---

## STEP 1 — Fondasi Database & Backend Dasar

### Selesai
- Audit penuh project statis existing (`PROJECT_AUDIT.md`) sebelum ada perubahan kode.
- Database `taka_ecommerce` dibuat: `users`, `categories`, `products`, `portfolio`,
  `banners`, `social_links`, `site_settings`, `orders`, `order_items`.
- Seluruh data hardcode di `js/app.js`/HTML dimigrasikan: 16 produk, 4 kategori,
  6 portofolio, social link, site settings — **tanpa mengurangi satu pun data**.
- `config/database.php` — koneksi PDO terpusat, prepared statements.
- Login admin (session, `password_hash()`/`password_verify()`), logout, dan
  dashboard dasar (jumlah produk/kategori/portofolio/banner/pesanan).
- Frontend publik **tidak disentuh sama sekali** di tahap ini (diverifikasi
  byte-identical dengan file asli).

### File kunci yang dibuat
`config/database.php`, `includes/auth.php`, `admin/login.php`,
`admin/logout.php`, `admin/index.php`, `database/taka_ecommerce.sql`.

---

## STEP 2 — Admin CMS Lengkap

### Selesai
- **CRUD Produk** (`admin/products.php`, `product_form.php`) — termasuk upload
  foto dengan validasi ekstensi + MIME asli via `finfo`, nama file unik & aman.
- **CRUD Kategori** — hapus kategori yang masih dipakai produk ditolak dengan
  pesan ramah (foreign key `RESTRICT`), bukan error SQL mentah.
- **CRUD Portofolio** — judul, subjudul, deskripsi, tanggal, urutan, foto opsional.
- **CRUD Banner/Iklan** — judul, subtitle, teks tombol, tipe tujuan link
  (internal/WhatsApp/Instagram/Facebook/TikTok/YouTube/Marketplace/eksternal).
- **Social Media** — satu form untuk semua platform, satu sumber data
  (`social_links`), tidak ada hardcode URL berulang di banyak file.
- **Settings** — nama bisnis, deskripsi, alamat, WhatsApp, email, jam
  operasional, footer, logo, favicon.
- **Keamanan**: CSRF token di semua form POST, `requireAdminLogin()` di semua
  halaman & endpoint aksi, flash message sukses/gagal, konfirmasi sebelum hapus.

### Bug ditemukan & diperbaiki
Tabel `social_links` awalnya tidak punya `UNIQUE KEY` di kolom `platform`,
membuat fitur simpan Social Media diam-diam menduplikasi baris alih-alih
meng-update. Diperbaiki dengan menambah `UNIQUE KEY` di `step2_admin_cms.sql`;
diuji ulang (simpan 2× nilai berbeda → tetap jumlah baris sama, nilai benar).

### File kunci yang dibuat
`includes/csrf.php`, `includes/flash.php`, `includes/upload_helper.php`,
`includes/admin_layout_top.php`/`bottom.php`, seluruh `admin/*.php` &
`actions/*.php` untuk produk/kategori/portofolio/banner/social/settings,
`database/step2_admin_cms.sql`.

---

## STEP 3 — Integrasi Frontend ↔ Database

### Selesai
- **`api/bootstrap.php`** — endpoint publik yang mengembalikan kategori, produk,
  settings, social, portofolio, banner sebagai satu JSON. Bentuk data dibuat
  identik dengan struktur `PRODUCTS`/`CATS` lama, supaya seluruh fungsi
  render/cart/checkout existing di `js/app.js` **tidak perlu ditulis ulang** —
  hanya sumber datanya yang berubah dari array hardcode ke hasil fetch.
- **`api/order_create.php`** — checkout kini benar-benar menyimpan ke
  `orders`+`order_items`. Harga & ongkos kirim **dihitung ulang di server**
  dari database (bukan dipercaya dari browser) — mencegah manipulasi harga
  lewat console/devtools.
- **Homepage**: info bisnis (alamat/deskripsi/statistik hero), portofolio, dan
  kontak/footer semua dari database. Section **Banner** baru ditambahkan
  (otomatis tersembunyi kalau kosong).
- **WhatsApp**: nomor & pesan diambil dari database (Social Media/Settings),
  bukan konstanta hardcode; `order_code` asli dari server dipakai di pesan.
- **Responsive**: ditemukan 2 bug lama yang belum pernah di-stack ke mobile
  (`hero-grid`, `cutting-grid` selalu 2 kolom di semua ukuran layar) —
  diperbaiki. Ditambah ~140 baris CSS untuk navbar overflow di 360–375px,
  search dropdown mobile, product-grid 1 kolom di bawah 480px, dst — semua
  **murni tambahan**, tidak ada rule lama yang diubah/dihapus.

### Bug kritis ditemukan & diperbaiki
Import SQL lewat CLI polos (`mysql -u root < file.sql`) memakai charset
client default **latin1**, membuat karakter khusus (`·`, `–`, `©`, `±`)
ter-double-encode secara diam-diam. Dibuktikan lewat `SELECT HEX(...)`
sebelum/sesudah. Diperbaiki dengan `SET NAMES utf8mb4;` di baris awal semua
file SQL — aman diimpor lewat cara apa pun.

### File kunci yang dibuat
`api/bootstrap.php`, `api/order_create.php`. `js/app.js` ditulis ulang
bagian sumber data & checkout; `index.html`/`katalog.html`/`belanja.html`
ditambah `id`/`class` untuk binding data (bukan redesign).

---

## STEP 4 — Theme, Multi-Owner Ready, Packages, Order Management, Final QA

### 1. Theme Settings ✅
`admin/theme.php` + `actions/theme_actions.php` — owner bisa mengatur lewat
color-picker: **primary, secondary, accent, background, text color**, serta
**button style** (Kotak/Rounded/Pill). Disimpan sebagai CSS custom properties
(`--primary-color`, `--secondary-color`, `--accent-color`,
`--background-color`, `--text-color`, `--button-radius`) yang diterapkan lewat
`applyTheme()` di `js/app.js`. Tombol **"Reset ke Default TAKA"** mengembalikan
ke warna asli kapan saja. **TAKA tetap memakai tema default** — nilai awal di
database persis sama dengan warna existing, jadi tampilan tidak berubah
sampai owner benar-benar membuka menu ini.

### 2. Owner Configuration (template siap pakai untuk owner lain) ✅
Arsitektur Step 1–4 sudah menjadikan HAMPIR SELURUH konten diatur dari
database (bukan hardcode): produk, kategori, harga, portofolio, banner,
social media, kontak, DAN SEKARANG warna/logo/favicon (Theme Settings) —
tanpa perlu sistem multi-tenant yang kompleks. Untuk dipakai owner/bisnis
lain: cukup ganti data lewat Admin CMS (lihat README.md bagian 6). Logo di
navbar/mobile-menu/footer sekarang dinamis (`class="js-logo"`, diganti
otomatis kalau owner upload logo baru). Satu-satunya bagian yang perlu edit
kode manual (sekali saja): tagline H1 di hero (teks pemasaran spesifik TAKA).

### 3. Website Package Management ✅
Tabel `packages` baru + `admin/packages.php`, `package_form.php`,
`actions/package_actions.php`: nama paket, harga, estimasi waktu, fitur
(satu per baris), status aktif/nonaktif, tandai "direkomendasikan". **Tidak
ada harga hardcode** — sengaja tidak diisi data contoh (Basic/Business/Custom)
di seed SQL supaya tidak ada angka fiktif yang terlihat seperti data asli;
owner mengisi sendiri sesuai kebutuhan. Paket aktif otomatis muncul sebagai
section baru di homepage lengkap dengan tombol WhatsApp per paket.

### 4. Order Management ✅
`admin/orders.php` (daftar + filter status), `admin/order_detail.php`
(rincian item), `actions/order_actions.php` (update status). Admin bisa
melihat Order ID, nama customer, WhatsApp (langsung bisa diklik chat),
tanggal, total, dan mengubah status: **Baru (New) → Diproses (Processing) →
Dikirim (Shipped) → Selesai (Completed)**, atau **Batal (Cancelled)** — enum
5 status ini sudah dibuat sejak Step 1 dan mencakup penuh 4 status yang
diminta (dengan "Dikirim" sebagai tahap tambahan opsional di antaranya).

### 5. Final Security Check ✅
- **SQL Injection**: diuji dengan payload `admin' OR '1'='1` di login dan
  payload injection di `product_code` checkout — semua ditolak dengan benar
  karena PDO prepared statements dipakai di **seluruh** query tanpa kecuali
  (termasuk endpoint baru: `theme_actions.php`, `package_actions.php`,
  `order_actions.php`).
- **XSS (ditemukan & diperbaiki)**: audit ulang menemukan bahwa nama produk,
  judul portofolio/banner, dan kategori (semua admin-editable) disisipkan ke
  `innerHTML` di `js/app.js` **tanpa escaping** sejak Step 3. Ditambahkan
  fungsi `escapeHtml()` dan diterapkan ke **~20 titik render** (kartu produk,
  modal detail, shop-list, cart, checkout summary, portofolio, banner, filter
  kategori). Untuk data yang disisipkan ke dalam atribut `onclick` (kode
  produk/kategori), ditambahkan lapisan `jsStringEscape()` dengan urutan yang
  benar (escape JS-string dulu, baru escape HTML-attribute). **Diuji nyata**:
  inject `<script>alert(1)</script>` sebagai nama produk lewat Admin →
  dikonfirmasi TIDAK tereksekusi di browser (`alert()` tidak terpanggil,
  tersimpan sebagai teks ter-escape di DOM, 0 elemen `<script>` baru dibuat).
- **File upload**: percobaan upload file PHP yang di-rename `.jpg` lewat
  Theme Settings (favicon) — ditolak oleh validasi MIME asli (`finfo`),
  konsisten dengan validasi yang sama di semua titik upload lain.
- **Session & Authorization**: diuji ulang — **16 halaman admin** dan
  **9 endpoint aksi** semuanya menolak akses tanpa login (redirect 302 /
  tidak memproses perubahan data), termasuk 6 halaman & 3 endpoint baru
  di Step 4.
- **Password**: tetap `password_hash()`/`password_verify()`, tidak pernah plaintext.

### 6. Final Responsive QA ✅
Komponen baru (Paket Website, tabel Pesanan di admin, form Theme Settings)
memakai class yang sama dengan komponen Step 2/3 yang sudah responsive
(`.table-wrap{overflow-x:auto}`, `.form-grid` stack 1 kolom di bawah 900px,
`.packages-grid` stack 1 kolom di bawah 480px). Tidak ditemukan komponen baru
yang berpotensi overflow. **Catatan jujur**: sandbox pengembangan ini tidak
punya browser headless bergambar (Chromium hanya snap-wrapper kosong,
Playwright/Puppeteer diblokir jaringan sandbox), jadi verifikasi visual di
360–1440px dilakukan lewat perhitungan lebar elemen + audit CSS, bukan
screenshot asli — disarankan dicek sekali lagi di browser/device sungguhan
sebelum go-live.

### 7. Feature Regression Test ✅
Dijalankan lewat **eksekusi nyata `js/app.js` di DOM sungguhan** (jsdom) yang
fetch ke server PHP+MySQL yang benar-benar hidup, mencakup seluruh checklist:
Homepage, Navbar, Mobile menu, Hero, Portfolio, Katalog, Search, Filter,
Product detail, Cart, Quantity, Catatan, Checkout, Ongkir, Order ID,
WhatsApp, Toast, Admin Login, Dashboard, semua CRUD, Social Media, Settings,
Theme Settings, Order Management, Website Package Management, dan koneksi
MySQL — **semua berfungsi**, dibuktikan lewat pemeriksaan DOM hasil render
dan query balik ke database, bukan sekadar membaca kode.

Detail hasil test:
- Fresh install (drop DB → import 3 file SQL berurutan) → 16 produk, 4
  kategori, 6 portofolio, 0 banner/paket/pesanan (baseline bersih, tanpa data fiktif).
- Search "akrilik" → 1 hasil benar. Filter kategori → jumlah tepat per kategori.
- Tambah ke cart → total terhitung benar → checkout (isi form → step 2 →
  submit) → **order tersimpan di database** (diverifikasi lewat query
  langsung) → **admin bisa melihatnya** di `admin/orders.php` dan
  `order_detail.php` dengan data lengkap → pesan WhatsApp ter-generate benar
  dengan `order_code` asli, nomor WA dari database, rincian produk & ongkir tepat.
- **Admin → Edit Harga → Save → Refresh → Harga berubah**: diuji eksplisit, berhasil.
- **Admin → Tambah Produk → Save → muncul di Katalog**: diuji eksplisit, berhasil.
- **Admin → Tambah Paket → Save → muncul di Homepage**: diuji eksplisit, berhasil.
- **Admin → Ubah Theme → Save → Refresh → Warna berubah**: diuji eksplisit
  (CSS custom property `--primary-color` dikonfirmasi berubah nilai di DOM), berhasil.
- Tidak ada PHP fatal error (`php -l` bersih di seluruh file), tidak ada
  syntax error JS (`node --check` bersih), tidak ada HTML tag yang tidak
  seimbang (diverifikasi lewat parsing regex terhadap ketiga halaman publik).

### File kunci yang dibuat di Step 4
```
database/step4_final.sql          - theme_* settings + tabel packages
admin/theme.php, admin/packages.php, admin/package_form.php
admin/orders.php, admin/order_detail.php
actions/theme_actions.php, actions/package_actions.php, actions/order_actions.php
README.md                          - panduan setup lengkap dari nol
```

### File yang diubah di Step 4
- `api/bootstrap.php` — tambah array `packages` (dibungkus try/catch sendiri
  supaya kalau `step4_final.sql` belum diimpor, endpoint lain tetap jalan normal).
- `js/app.js` — tambah `escapeHtml()`, `jsStringEscape()`, `applyTheme()`,
  `renderPackages()`; ~20 titik render diberi escaping (perbaikan XSS).
- `css/styles.css` — tambah lapisan variabel tema (`:root` kedua, murni
  redefinisi variabel yang sudah ada seperti `--brass`/`--ink`/`--canvas`/
  `--radius` supaya mengikuti variabel tema baru) + style `.package-card`.
- `index.html` — tambah section Paket Website; `katalog.html`/`belanja.html`
  ikut mendapat `class="js-logo"` di logo untuk dukungan ganti-logo dinamis.
- `includes/admin_layout_top.php` — sidebar tambah menu Pesanan, Paket
  Website, Theme Settings.
- `admin/index.php` — dashboard tambah kartu jumlah Paket Website.

### Masalah yang masih tersisa (bukan bug, keterbatasan lingkungan/scope)
- Verifikasi responsive visual (screenshot asli di browser) tidak bisa
  dilakukan di sandbox pengembangan ini — lihat catatan di bagian 6 di atas.
- Belum ada halaman riwayat pesanan untuk customer (pelanggan) — order hanya
  bisa dilihat lewat Admin. Tidak diminta secara eksplisit di Step 1–4.
- Tagline H1 homepage masih perlu edit manual kalau dipakai owner lain
  (satu-satunya bagian non-database, lihat README.md bagian 6).

---

## DATABASE STRUCTURE (final, setelah 3 file SQL diimpor)

| Tabel | Fungsi |
|---|---|
| `users` | Akun admin (password ter-hash) |
| `categories` | Kategori produk |
| `products` | Produk katalog |
| `portfolio` | Kartu portofolio homepage |
| `banners` | Banner/iklan homepage |
| `social_links` | Instagram/TikTok/Facebook/YouTube/WhatsApp/Website |
| `site_settings` | Info bisnis + Theme Settings (key-value) |
| `packages` | Paket layanan/website (Basic/Business/Custom, dst) |
| `orders` | Pesanan dari checkout |
| `order_items` | Rincian produk per pesanan |

Urutan import: `taka_ecommerce.sql` → `step2_admin_cms.sql` → `step4_final.sql`
(lihat `README.md` bagian 2 untuk langkah lengkap).

---

## AKUN ADMIN DEVELOPMENT

```
URL   : /admin/login.php
User  : admin
Pass  : taka12345
```
⚠️ Wajib diganti sebelum dipakai di server produksi sungguhan.

---

## CARA MENGELOLA KONTEN (ringkas — detail lengkap di README.md §5)

| Ingin ubah... | Menu Admin |
|---|---|
| Produk, harga, foto | Produk |
| Kategori | Kategori |
| Portofolio | Portofolio |
| Banner/promo | Banner / Iklan |
| Pesanan masuk & status | Pesanan |
| Paket layanan & harga | Paket Website |
| Instagram/TikTok/FB/YouTube/WA | Social Media |
| Warna, bentuk tombol, logo, favicon | Theme Settings |
| Nama bisnis, alamat, kontak, jam buka | Settings |

---

## PENUTUP

Project TAKA E-Commerce sudah melalui 4 tahap pengembangan lengkap: dari
audit & fondasi database (Step 1), Admin CMS penuh (Step 2), integrasi
frontend-database dengan checkout tersimpan (Step 3), hingga theme
customization, package management, order management, dan pengecekan
keamanan/responsive/regresi final (Step 4). Seluruh fitur sudah diuji lewat
eksekusi nyata (bukan simulasi/asumsi) terhadap PHP+MySQL yang benar-benar
berjalan. Website siap dijalankan di XAMPP mengikuti panduan di `README.md`.


---

## STEP 5 — Akun Pelanggan, Lokasi, Kurir, Pelacakan Pesanan

### Selesai
- `database/step5_customer.sql` (idempotent): `customers`, `customer_addresses`, `couriers`, `order_tracking`,
  `order_reviews`, `login_attempts`; kolom baru di `orders` (customer, kurir, resi, alamat detail, lat/lng);
  status pesanan menjadi `belum_bayar/dikemas/dikirim/selesai/batal` (data lama dimigrasikan).
- API: `api/auth.php`, `api/account.php`, `api/my_orders.php`, `api/order_create.php` (ditulis ulang, wajib login).
- Frontend: `akun.html`, `js/account.js`, `js/address.js`, menu profil di navbar, checkout baru
  (kurir, alamat, peta), CSS responsif; Leaflet disimpan lokal di `assets/vendor/leaflet`.
- Admin: Pelanggan, Pesanan (status/resi/timeline), Jasa Kirim, Ulasan, dashboard.
- Nomor WhatsApp perusahaan diganti ke 0856-0750-8549 (6285607508549) di seluruh situs dan database.

### Pengujian
- Alur end-to-end otomatis (Playwright): daftar → keranjang → checkout dengan alamat & pin → pesanan tersimpan →
  admin Dikemas → Dikirim + resi → pelanggan Diterima → beri bintang → ulasan muncul di admin. Tanpa error JS.
- Uji layar 320, 360, 390, 430, 768, 1024, 1366, 1920 px pada semua halaman publik, akun, modal alamat,
  checkout, dan menu profil: tidak ada scroll horizontal / elemen keluar layar.
- Bug lama ikut diperbaiki: navbar tidak sticky (overflow html+body), tautan topbar kanan terpotong di tablet,
  kartu produk melebar di layar 320–360 px.

### Keterbatasan (untuk prototipe)
- Login Google berjalan mode simulasi sampai `GOOGLE_CLIENT_ID` diisi (belum diuji dengan Google asli).
- Tarif kurir flat (bukan kalkulasi ongkir real-time); pencarian lokasi memakai Nominatim publik (volume rendah).
- Belum diuji di perangkat fisik (iPhone/Android/iPad) — hanya emulasi viewport.
