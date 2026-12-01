# PROJECT_AUDIT.md — TAKA Teknik Adikarya Abadi

Audit dilakukan sebelum ada satu pun file existing yang diubah.
Sumber: `taka-ecommerce_wip.zip` (folder asli bernama `taka-ecommerce revisi1`, di-rename menjadi `taka-ecommerce` — hanya rename folder, isi file tidak disentuh).

---

## 1. STRUKTUR PROJECT (SEBELUM STEP 1)

```
taka-ecommerce/
├── index.html          # Landing page (profil, portofolio, form pemesanan custom cutting)
├── katalog.html         # Halaman katalog produk (grid + filter + search)
├── belanja.html         # Halaman "belanja cepat" (list ringkas semua produk per kategori)
├── css/
│   └── styles.css       # Satu file CSS untuk seluruh situs (364 baris)
├── js/
│   └── app.js            # Satu file JS untuk seluruh logic (448 baris)
└── assets/
    ├── logo-small.jpg
    ├── logo-footer.jpg
    └── products/
        └── cat-anti-karat.jpg   # satu-satunya produk yang sudah punya foto asli
```

Tidak ada backend, tidak ada file PHP, tidak ada database. Murni static HTML/CSS/JS
yang berjalan di browser. Ketiga halaman HTML memakai markup topbar/navbar/footer/
drawer/modal yang **identik** (copy-paste antar halaman), semuanya bergantung pada
satu `js/app.js` yang sama.

## 2. FITUR EXISTING & FILE YANG MENANGANI

| Fitur | Lokasi | Catatan |
|---|---|---|
| Data produk | `js/app.js` — konstanta `PRODUCTS` (array of object) | 16 produk, 4 kategori. Field: `id, cat, name, spec, desc, price, unit, tone, image?` |
| Data kategori | `js/app.js` — konstanta `CATS` | 4 kategori: plat, besi, nonlogam, aksesoris |
| Render grid produk | `renderProducts()` di `app.js`, target `#productGrid` di `katalog.html` | Filter kategori + search digabung di sini |
| Filter kategori (chip) | `renderFilters()`, `filterCat()` di `app.js`, target `#filterRow` | Kategori "Semua" + 4 kategori dari `CATS` |
| Search produk | `searchProducts(v)` di `app.js`, dipicu `oninput` pada `#searchInput` (ada di semua halaman, di navbar) | Cocokkan substring pada `name` dan `spec`, case-insensitive |
| Modal detail produk | `openProductModal()`, `renderProductModal()`, `#productModal` | Menampilkan foto/warna, harga, spesifikasi, deskripsi, qty stepper, catatan opsional, tombol tambah ke keranjang |
| Halaman Belanja (quick list) | `renderShopList()`, `#shopList` di `belanja.html` | List semua produk per kategori dengan qty stepper + tombol tambah cepat tanpa buka modal |
| Keranjang (cart) | `cart` (object id→qty) & `cartNotes` (object id→catatan) di `app.js`, disimpan ke `localStorage` key `taka_cart` & `taka_cart_notes` via `saveCart()`/`loadCart()` | Cart persist antar halaman karena 3 halaman terpisah (bukan SPA) |
| Cart drawer UI | `updateCartUI()`, `#cartDrawer`, `#cartBody`, `#cartFoot`, badge `#cartBadge` | Ada di semua 3 halaman |
| Checkout (2 step) | `openCheckout()`, `renderCheckout()`, `goStep2()`, `#checkoutModal` | Step 1: form nama/telp/alamat/metode kirim. Step 2: ringkasan + total |
| Ongkos kirim | Hardcode di `renderCheckout()`/`placeOrder()`: `pickup`=0, `local`=0, `cargo`=150000 | |
| Order via WhatsApp | `placeOrder()` — generate `orderId` acak (`TAKA-XXXXXX`, **hanya di sisi client, tidak disimpan**), susun pesan teks, buka `wa.me` dengan `encodeURIComponent(msg)` | **Tidak ada order tersimpan di manapun** — begitu tab WA dibuka, cart langsung dikosongkan, riwayat pesanan hilang |
| Nomor WhatsApp toko | Konstanta `WA_NUMBER = "6280000000000"` di `app.js`, dipakai ulang hardcoded di beberapa `href="https://wa.me/6280000000000"` di 3 file HTML (topbar, footer, mobile menu) | **Duplikasi** — nomor yang sama muncul di ±10 tempat berbeda, 1 di JS + banyak di HTML |
| Portofolio | Markup statis langsung di `index.html` (bukan di `app.js`), 6 kartu dengan SVG inline sebagai ilustrasi (bukan foto asli) | `scrollPortfolio()` di `app.js` hanya untuk scroll horizontal (`#portfolioTrack`) |
| Form pemesanan custom cutting | `index.html` section `#pemesanan`, fungsi `submitCustom()` di `app.js` | **Hanya validasi + toast**, tidak benar-benar mengirim data kemanapun (tidak ke WA, tidak ke server) |
| Toast notifikasi | `showToast()`, `#toast` | Dipakai di banyak tempat (cart, search order, custom form) |
| Search bar toggle (navbar) | `toggleSearch()`, `#searchWrap` | Expand/collapse input pencarian di navbar |
| Mobile menu | `toggleMobileMenu()`, `#mobileMenu` | Menu hamburger untuk layar kecil |
| Kategori via URL query | `?cat=plat` dst dibaca di akhir `app.js` (`URLSearchParams`) lalu di-set ke `activeCat` | Dipakai link footer "Kategori" dari semua halaman menuju `katalog.html?cat=...` |
| Fallback gambar produk | `productMedia()`, `swatchSVG()`, `handleImgError()` | Kalau produk tidak punya field `image` (atau file gambar gagal load), otomatis pakai ilustrasi SVG warna sesuai field `tone` |
| Responsive | Media query di `css/styles.css` pada breakpoint `1080px`, `900px`, `768px`, `760px`, `640px` | Grid produk 4→3→2 kolom, hamburger muncul di layar kecil, dll |
| Desain visual | `css/styles.css` — palet warna custom (ink/steel/brass), font `Barlow Condensed` + `Inter` + `JetBrains Mono` dari Google Fonts, aksen "kerf corners" bergaya laser-cut | Identitas visual utama TAKA, **tidak boleh diubah** |

## 3. DATA YANG SAAT INI HARDCODE

1. **16 produk** dalam `PRODUCTS` (array literal di `app.js`), across 4 kategori:
   - Plat & Lembaran (4): PLT-001..PLT-004
   - Besi & Baja (4): BSI-001..BSI-004
   - Non-Logam (4): NLG-001..NLG-004
   - Aksesoris (4): AKS-001..AKS-004
2. **4 kategori** dalam `CATS` (object literal di `app.js`): plat, besi, nonlogam, aksesoris.
3. **6 item portofolio** — hardcode langsung sebagai markup HTML di `index.html` (judul, subjudul/teknik, ilustrasi SVG inline). Tidak ada representasi data terpisah di JS.
4. **Info perusahaan/kontak** tersebar di HTML: alamat ("Kabupaten Bekasi, Jawa Barat"), jam operasional ("Senin–Sabtu, 08.00–17.00"), email (`hello@taka-cutting.co.id`), nomor telepon tampilan (`+62 800-0000-000`), nomor WhatsApp aktual (`6280000000000`), teks ticker topbar, 3 angka statistik hero (±0.1mm, 24 Jam, 500+), copyright tahun footer.
5. **Ongkos kirim** (`0` / `0` / `150000`) hardcode di logic checkout `app.js`.

## 4. RISIKO KETIKA MIGRASI KE PHP/MySQL

- **Tidak boleh mengubah tampilan** — jika data produk/kategori dipindah ke database tapi frontend (`app.js`) langsung diarahkan fetch ke PHP tanpa hati-hati, risiko *field mismatch* (mis. nama kolom SQL berbeda dari nama properti JS `cat`, `desc`, dll) bisa membuat kartu produk kosong atau modal error.
- **Cart & checkout berbasis localStorage & client-side WA message** — ini tidak menyentuh backend sama sekali hari ini. Kalau tergesa dihubungkan ke tabel `orders`, tapi frontend belum diubah untuk memanggil endpoint tersebut, order tetap tidak pernah tersimpan — fitur terasa "berubah" padahal sebenarnya belum terhubung. → Karena itu Step 1 sengaja **tidak** mengubah alur checkout front-end; tabel `orders`/`order_items` baru disiapkan strukturnya saja.
- **3 halaman HTML terpisah dengan markup duplikat** — kalau sebagian markup (misal navbar) di-*sed* massal untuk menyisipkan PHP include, ada risiko mematahkan salah satu file tanpa sadar kalau tidak diverifikasi satu per satu. → Step 1 tidak menyentuh ketiga file ini sama sekali.
- **`WA_NUMBER` dan info kontak terduplikasi di banyak tempat** — memindahkan ke `site_settings`/`social_links` di database adalah langkah yang benar untuk step selanjutnya, tapi mengganti semua kemunculan hardcoded di HTML sekarang berisiko salah ketik/salah scope. → Step 1 hanya menyiapkan tabel & data-nya di database, **tidak** mengganti kemunculan di HTML.
- **Path gambar relatif** (`assets/products/...`) harus tetap valid apa pun strukturnya nanti — kolom `image` di tabel `products` disamakan persis dengan path yang dipakai sekarang.
- **Portofolio berupa SVG inline**, bukan file gambar — menyimpannya ke tabel `portfolio` untuk saat ini hanya menyimpan judul/subjudul/urutan; kolom gambar dibiarkan nullable karena belum ada file asetnya, supaya tidak memaksa membuat data fiktif.

## 5. RENCANA MIGRASI (BERTAHAP)

**Step 1 (sekarang):**
- Database dibuat lengkap dengan seluruh tabel yang dibutuhkan sampai Step 4.
- Semua data yang saat ini hardcode (produk, kategori, portofolio, info kontak/social) dimasukkan ke database sebagai *source of truth* baru — **tanpa mengubah satu pun file frontend existing** (`index.html`, `katalog.html`, `belanja.html`, `css/styles.css`, `js/app.js` tetap 100% sama seperti aslinya, masih berjalan dari data hardcode-nya sendiri).
- Backend PHP dasar (koneksi DB, struktur folder, login & dashboard admin) dibangun **terpisah** di folder `admin/`, `config/`, `includes/`, `actions/`, `database/` — tidak menimpa file apa pun yang sudah ada.
- Dengan begitu situs publik tetap 100% berfungsi seperti sebelumnya selama proses migrasi bertahap ini, dan admin sudah bisa login untuk melihat rekap data yang sudah masuk ke database.

**Step 2 (rencana, belum dikerjakan):**
- Buat endpoint PHP (`actions/`) untuk mengambil produk/kategori dari database (JSON), lalu baru pelan-pelan arahkan `app.js` untuk fetch dari endpoint tersebut alih-alih array `PRODUCTS`/`CATS` statis. CRUD produk/kategori/portofolio/banner di admin.

**Step 3 (rencana, belum dikerjakan):**
- Hubungkan checkout ke tabel `orders`/`order_items` (order benar-benar tersimpan di DB, bukan cuma pesan WA), sekaligus tetap kirim ke WhatsApp seperti sekarang.

**Step 4 (rencana, belum dikerjakan):**
- Fitur admin lanjutan (manajemen banner, social links, site settings dari UI, laporan, dst).

---
*Dokumen ini dibuat di awal Step 1 sebelum ada perubahan kode, berdasarkan pembacaan penuh seluruh file existing.*
