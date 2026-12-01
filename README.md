# TAKA — Teknik Adikarya Abadi — E-Commerce Website

Website katalog & pemesanan online untuk jasa cutting material (laser cutting &
CNC router), lengkap dengan Admin CMS supaya owner bisa mengelola sendiri
tanpa coding: produk, kategori, portofolio, banner, pesanan, paket layanan,
social media, dan tampilan (theme).

Dibangun dengan **PHP Native + MySQL + HTML/CSS/JavaScript Vanilla** — tanpa
framework berat, kompatibel dengan XAMPP standar.

---

## 1. Kebutuhan Sistem

- [XAMPP](https://www.apachefriends.org/) (Apache + MySQL/MariaDB + PHP 8.x)
- Browser modern (Chrome/Firefox/Edge/Safari terbaru)

Tidak perlu Node.js/Composer/npm untuk MENJALANKAN website — semua sudah PHP+JS polos.

---

## 2. Instalasi dari Nol (XAMPP)

### Langkah 1 — Salin project ke folder XAMPP
Salin seluruh folder project ini ke:
```
C:\xampp\htdocs\taka-ecommerce\        (Windows)
/Applications/XAMPP/htdocs/taka-ecommerce/   (Mac)
/opt/lampp/htdocs/taka-ecommerce/      (Linux)
```

### Langkah 2 — Nyalakan Apache & MySQL
Buka **XAMPP Control Panel**, klik **Start** pada modul **Apache** dan **MySQL**.

### Langkah 3 — Import Database (WAJIB URUT)
Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), lalu import **4 file** ini
**satu per satu, sesuai urutan** (jangan dibalik/diloncat):

| Urutan | File | Isi |
|---|---|---|
| 1 | `database/taka_ecommerce.sql` | Membuat database `taka_ecommerce` + tabel dasar + 16 produk, 4 kategori, 6 portofolio (data existing yang sudah ada). |
| 2 | `database/step2_admin_cms.sql` | Menambah kolom untuk fitur CMS (portofolio tanggal/deskripsi, banner tombol/tipe link, kelengkapan social media & website settings). |
| 3 | `database/step4_final.sql` | Menambah Theme Settings (warna default TAKA) & tabel Website Packages. |
| 4 | `database/step5_customer.sql` | Akun pelanggan, buku alamat + titik peta, jasa kirim, pelacakan pesanan, ulasan, dan nomor WhatsApp perusahaan (0856-0750-8549). Butuh MariaDB (bawaan XAMPP). |

Cara import lewat phpMyAdmin:
1. Klik tab **Import**
2. Klik **Choose File**, pilih file SQL sesuai urutan di atas
3. Klik **Go** / **Kirim**
4. Ulangi untuk file berikutnya (database `taka_ecommerce` yang sama, jangan buat database baru lagi untuk file ke-2 dan ke-3)

Atau lewat CLI (dari folder project):
```bash
mysql -u root taka_ecommerce < database/taka_ecommerce.sql
mysql -u root taka_ecommerce < database/step2_admin_cms.sql
mysql -u root taka_ecommerce < database/step4_final.sql
```
> File SQL sudah menyertakan `SET NAMES utf8mb4;` di baris awal, jadi aman
> diimpor lewat cara apa pun tanpa merusak karakter khusus (·, –, ©, dst).

### Langkah 4 — Sesuaikan koneksi database (biasanya tidak perlu diubah)
Buka `config/database.php`. Default berikut ini sudah cocok untuk XAMPP standar:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'taka_ecommerce');
define('DB_USER', 'root');
define('DB_PASS', '');
```
Ubah kalau MySQL Anda pakai user/password lain.

### Langkah 5 — Buka website
- **Situs publik:** `http://localhost/taka-ecommerce/index.html`
- **Admin CMS:** `http://localhost/taka-ecommerce/admin/login.php`

### Langkah 6 — Login Admin (akun development)
```
Username: admin
Password: taka12345
```
⚠️ **Ganti password ini sebelum website dipakai sungguhan** (lewat halaman
Admin, atau update langsung di tabel `users` pakai `password_hash()` PHP).

---

## 3. Struktur Folder

```
taka-ecommerce/
├── index.html, katalog.html, belanja.html   # Halaman publik (statis, diisi data via JS)
├── css/styles.css                           # Satu file gaya untuk seluruh situs
├── js/app.js                                # Semua logic frontend (fetch data, cart, checkout, dst)
├── assets/                                  # Gambar (logo, produk, portofolio, banner, dll)
├── config/database.php                      # SATU-SATUNYA tempat kredensial DB
├── includes/                                # Helper PHP (auth, csrf, flash, upload, layout admin)
├── admin/                                   # Semua halaman Admin CMS (perlu login)
├── actions/                                 # Endpoint proses form Admin (create/update/delete)
├── api/                                     # Endpoint PUBLIK (dipakai frontend & checkout)
│   ├── bootstrap.php                        #   -> data produk/kategori/settings/dll (GET)
│   └── order_create.php                     #   -> simpan pesanan checkout (POST)
├── database/                                # File SQL (import berurutan 1 → 2 → 3 → 4)
├── PROJECT_AUDIT.md                         # Audit project asli (Step 1)
└── PROGRESS.md                              # Riwayat & status pengerjaan tiap tahap
```

---

## 4. Cara Kerja Singkat (untuk developer yang melanjutkan)

1. Halaman publik (`index.html`, dst) adalah **HTML statis** — tidak ada PHP
   di dalamnya. Saat dibuka, `js/app.js` melakukan `fetch('api/bootstrap.php')`
   untuk mengambil SEMUA data (produk, kategori, settings, social, portofolio,
   banner, paket) sebagai JSON, lalu merender ke DOM.
2. Perubahan apa pun di Admin CMS **langsung tercermin** di frontend begitu
   halaman di-refresh — tidak ada cache di tengah.
3. Checkout mengirim `POST` ke `api/order_create.php`. Harga & ongkos kirim
   **dihitung ulang di server** dari database (tidak percaya angka dari
   browser), lalu pesanan disimpan ke tabel `orders`+`order_items`, dan
   mengembalikan `order_code` asli untuk dipakai di pesan WhatsApp.
4. Semua halaman `admin/*.php` (kecuali `login.php`) wajib
   `require_once includes/auth.php` + panggil `requireAdminLogin()`.
5. Semua form POST di Admin wajib menyertakan CSRF token
   (`<?= csrf_field() ?>` dari `includes/csrf.php`).

---

## 5. Mengelola Website Lewat Admin CMS

Semua menu ada di sidebar setelah login (`admin/login.php`).

### a. Produk
`Admin → Produk → + Tambah Produk` (atau klik **Edit** pada baris existing).
Isi kode produk (unik), kategori, nama, harga, satuan, spesifikasi,
deskripsi, dan foto (opsional — JPG/JPEG/PNG/WebP, maks 2MB; kalau kosong
otomatis pakai ilustrasi warna sesuai pilihan "Tone"). Tombol
**Aktifkan/Nonaktifkan** menyembunyikan produk dari katalog tanpa
menghapusnya; **Hapus** menghapus permanen.

### b. Kategori
`Admin → Kategori`. Kategori yang masih dipakai produk **tidak bisa dihapus**
(sistem otomatis menolak dengan pesan jelas) — nonaktifkan saja kalau perlu.

### c. Portofolio
`Admin → Portofolio → + Tambah Portofolio`. Isi judul, subjudul, deskripsi,
tanggal proyek, urutan tampil, dan foto (opsional — kalau kosong, kartu
portofolio otomatis pakai salah satu dari 6 ilustrasi bawaan).

### d. Banner / Iklan
`Admin → Banner/Iklan → + Tambah Banner`. Isi judul, subtitle, teks tombol,
lalu pilih **Tujuan Link**:
- **Halaman Internal** → isi path relatif, contoh `katalog.html`
- **WhatsApp/Instagram/Facebook/TikTok/YouTube/Marketplace/URL Eksternal**
  → isi URL lengkap, otomatis dibuka di tab baru dengan aman saat diklik
  pengunjung.
Banner yang aktif langsung muncul di homepage (section baru di bawah Hero).

### e. Pesanan (Order Management)
`Admin → Pesanan`. Menampilkan semua pesanan dari checkout: Order ID, nama
customer, WhatsApp (klik untuk chat langsung), tanggal, total, dan status.
Ganti status lewat dropdown per baris: **Baru → Diproses → Dikirim →
Selesai**, atau **Batal**. Klik **Detail** untuk lihat rincian produk yang
dipesan.

### f. Paket Website (Website Packages)
`Admin → Paket Website → + Tambah Paket`. Isi nama paket (contoh: Basic /
Business / Custom), harga, estimasi waktu pengerjaan, dan daftar fitur
(satu baris = satu fitur). Centang **"paling direkomendasikan"** untuk
memberi badge highlight. Paket aktif otomatis muncul sebagai section baru
di homepage, lengkap dengan tombol "Tanya Paket Ini" yang langsung membuka
WhatsApp.

### g. Social Media
`Admin → Social Media`. Satu form untuk atur Instagram, TikTok, Facebook,
YouTube, WhatsApp, dan Website. Kosongkan field yang tidak dipakai — link
yang kosong/nonaktif tidak akan tampil di footer situs (tidak ada link palsu).

### h. Theme Settings
`Admin → Theme Settings`. Ubah warna utama (tombol/aksen), warna sekunder
(topbar/footer), warna aksen (hover), warna latar, warna teks, dan bentuk
tombol (Kotak/Rounded/Pill) — semua lewat color-picker, tidak perlu tahu
kode warna. Ada juga upload Logo & Favicon di sini. Klik
**"Reset ke Default TAKA"** kapan saja untuk kembalikan ke tema asli.
Perubahan langsung terlihat begitu halaman publik di-refresh.

### i. Settings (Website Settings)
`Admin → Settings`. Nama bisnis, deskripsi, alamat, WhatsApp, email, jam
operasional, dan teks footer. Semua field ini yang tampil di hero, footer,
dan seluruh bagian "info kontak" di situs publik.

---

## 6. Menggunakan Template Ini untuk Bisnis/Owner Lain

Struktur website ini sengaja dibuat sebagai **engine yang kontennya diatur
lewat database**, bukan di-hardcode di kode. Untuk memakainya sebagai
website bisnis lain (nama, logo, produk, warna berbeda):

1. **Jangan ubah kode PHP/JS/CSS** — cukup pakai Admin CMS:
   - `Settings` → ganti nama bisnis, alamat, kontak
   - `Theme Settings` → ganti logo, favicon, warna
   - `Kategori` + `Produk` → hapus/nonaktifkan data lama, isi katalog sendiri
   - `Portofolio`, `Banner`, `Social Media`, `Paket Website` → isi ulang sesuai bisnis baru
2. **Satu bagian yang masih perlu edit kode manual** (satu kali saja): judul
   besar (H1) di hero `index.html` ("Material bangunan, dipotong presisi
   laser.") adalah tagline pemasaran spesifik TAKA — ganti teks ini langsung
   di file HTML sesuai bisnis baru. Semua konten lain sudah dinamis dari database.
3. Database boleh dikosongkan total (`DELETE FROM products; DELETE FROM
   categories;` dst, atau `TRUNCATE`) lalu diisi ulang dari nol lewat Admin
   CMS — tidak perlu menyentuh `database/*.sql` (file itu hanya dipakai
   sekali di awal untuk membuat struktur tabel).

---

## 7. Keamanan yang Sudah Diterapkan

- **Prepared statements (PDO)** di semua query — tidak ada string SQL yang
  digabung manual dari input pengguna di mana pun di project ini.
- **Password** memakai `password_hash()`/`password_verify()` — tidak pernah
  disimpan plaintext.
- **Session protection** — semua halaman Admin & endpoint aksi memanggil
  `requireAdminLogin()`, menolak akses tanpa login (redirect ke `login.php`).
- **CSRF token** wajib di semua form POST Admin.
- **Upload file** divalidasi dua lapis: ekstensi (jpg/jpeg/png/webp) DAN tipe
  MIME asli file lewat `finfo` (bukan sekadar percaya nama ekstensi) — file
  PHP yang di-rename jadi `.jpg` akan ditolak. Nama file disimpan dengan
  nama acak unik (bukan nama asli upload).
- **XSS**: semua teks yang berasal dari database (nama produk, judul
  portofolio/banner, dst — yang bisa diisi lewat Admin) di-escape di sisi
  JavaScript sebelum disisipkan ke halaman, sehingga kalau ada karakter
  HTML/script di dalamnya, browser menampilkannya sebagai teks biasa, bukan
  menjalankannya.
- **Harga & ongkos kirim checkout dihitung ulang di server** dari database —
  tidak pernah dipercaya dari data yang dikirim browser, mencegah manipulasi
  harga lewat console/devtools.

---

## 8. Troubleshooting

| Masalah | Kemungkinan Penyebab & Solusi |
|---|---|
| Halaman putih / "Koneksi database gagal" | MySQL belum di-start di XAMPP, atau database `taka_ecommerce` belum di-import. |
| Karakter aneh (Â·, Ã©, dst) di teks | SQL diimpor tanpa `SET NAMES utf8mb4` — pastikan pakai file SQL versi terbaru dari folder `database/` (sudah termasuk baris ini). |
| Produk/kategori tidak muncul di katalog | Cek: kategori & produk berstatus **Aktif** di Admin. Buka langsung `http://localhost/taka-ecommerce/api/bootstrap.php` di browser untuk lihat data mentah JSON-nya. |
| Login admin gagal terus | Pastikan tabel `users` sudah terisi (dari `database/taka_ecommerce.sql`). Username default: `admin`, password: `taka12345`. |
| Upload gambar gagal | Pastikan file benar-benar JPG/PNG/WebP asli (bukan file lain yang di-rename), ukuran di bawah 2MB, dan folder `assets/products/` `assets/portfolio/` `assets/banners/` `assets/site/` bisa ditulis (writable) oleh Apache. |
| Warna/tema tidak berubah setelah disimpan | Hard refresh browser (Ctrl+Shift+R / Cmd+Shift+R) untuk memastikan `js/app.js` tidak ke-cache dari versi lama. |

---

## 9. Riwayat Pengembangan

Lihat `PROGRESS.md` untuk catatan detail per tahap (Step 1–4), termasuk apa
yang sudah dites, bug yang ditemukan & diperbaiki, dan keterbatasan yang
masih ada. Lihat `PROJECT_AUDIT.md` untuk audit struktur project awal
sebelum migrasi ke database.


---

## 10. Fitur Akun Pelanggan (Step 5)

Pembayaran **tetap via WhatsApp** (tidak berubah). Yang baru:

- **Akun pelanggan** (`akun.html`): daftar/masuk dengan email + password, atau "Lanjutkan dengan Google".
  Ikon profil di navbar sekarang membuka menu interaktif (Profil Saya, Pesanan Saya, Alamat Saya, Keluar).
- **Google**: secara bawaan berjalan **mode simulasi** (cocok untuk localhost/demo, tanpa koneksi ke Google).
  Untuk Google sungguhan isi `GOOGLE_CLIENT_ID` di `config/app.php`.
- **Data diri & alamat**: nama, WhatsApp, perusahaan, jenis kelamin, tanggal lahir; banyak alamat dengan
  provinsi/kota/kecamatan/kelurahan/kode pos/patokan dan **titik lokasi di peta** (Leaflet + OpenStreetMap,
  cari tempat / lokasi saya / geser pin). Peta butuh internet untuk memuat tile; tanpa internet form tetap bisa diisi manual.
- **Pilih jasa kirim** di checkout (Ambil di Workshop, Kurir TAKA, Gojek/Grab, JNE, J&T, SiCepat, AnterAja, POS, JNE Trucking).
  Tarif tetap (simulasi) dan diatur admin di menu **Jasa Kirim**.
- **Pesanan Saya** ala marketplace: ikon Belum Bayar / Dikemas / Dikirim / Beri Nilai dengan badge jumlah, teks
  "Lihat Riwayat Pesanan Saya" di kanan, daftar per tab, detail + **timeline pelacakan**, nomor resi,
  "Bayar via WhatsApp", "Pesanan Diterima", "Beri Nilai" (bintang + ulasan), "Beli Lagi".
- **Admin** (menu baru): **Pelanggan** (data diri, alamat, riwayat), **Pesanan** (tab per status, ubah status,
  isi resi, catatan timeline), **Ulasan**, **Jasa Kirim**.
- Alur status: Belum Bayar → (admin konfirmasi pembayaran WhatsApp) Dikemas → Dikirim (+resi) → Selesai / Batal.
- Checkout sekarang **wajib login**; keranjang tetap tersimpan saat pelanggan diarahkan ke halaman masuk.

Catatan keamanan tambahan: CSRF token pada semua API pelanggan, pembatas percobaan login (5x / 15 menit),
batas pesanan per jam, validasi alamat & nomor HP di server, harga/ongkir/alamat selalu dibaca ulang dari database.


## Version Control

Proyek TAKA E-Commerce dikelola menggunakan Git dan GitHub sebagai bagian dari praktik Rekayasa Perangkat Lunak.

### Git Workflow
1. Membuat repository lokal.
2. Melakukan commit terhadap perubahan.
3. Membuat branch fitur.
4. Melakukan push ke GitHub.
5. Mengajukan Pull Request.
6. Melakukan Code Review.
7. Menggabungkan perubahan ke branch main.

