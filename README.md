<div align="center">

# Like a Cashier

**Kelola stok. Layani transaksi. Pantau bisnis.**

Aplikasi Inventory & Point of Sale (POS) berbasis web untuk mengelola operasional toko dalam satu sistem.

[![ThinkPHP](https://img.shields.io/badge/ThinkPHP-8.x-00A65A?style=flat-square)](https://www.thinkphp.cn/)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Composer](https://img.shields.io/badge/Composer-2.x-885630?style=flat-square&logo=composer&logoColor=white)](https://getcomposer.org/)
[![ThinkORM](https://img.shields.io/badge/ORM-ThinkORM-00A65A?style=flat-square)](https://github.com/top-think/think-orm)

[![SQLite](https://img.shields.io/badge/Database-SQLite-003B57?style=flat-square&logo=sqlite&logoColor=white)](https://www.sqlite.org/)
[![MySQL](https://img.shields.io/badge/Database-MySQL-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![License](https://img.shields.io/badge/License-Apache%202.0-blue?style=flat-square)](LICENSE.txt)

[Ikhtisar](#tentang-proyek) · [Fitur](#fitur-utama) · [Instalasi](#instalasi-cepat-sqlite) · [Penggunaan](#panduan-penggunaan) · [Pengujian](#pengujian)

</div>

---

## Tentang Proyek

**Like a Cashier** adalah aplikasi manajemen persediaan dan kasir yang menyatukan proses pengelolaan produk, mutasi stok, transaksi penjualan, retur, hingga pelaporan bisnis.

Dikembangkan dari fondasi teknis **ThinkPress**, proyek ini mengadaptasi arsitektur yang sudah ada ke domain retail. Fitur artikel dan kategori blog digantikan dengan katalog produk, jurnal persediaan, transaksi kasir, pelanggan, supplier, serta pengelolaan hak akses.

Aplikasi menggunakan ThinkPHP 8, ThinkORM, dan PHP 8.2+, dengan SQLite untuk memulai secara praktis serta MySQL/MariaDB sebagai alternatif database.

### Daftar Isi

- [Fitur utama](#fitur-utama)
- [Hak akses](#hak-akses)
- [Tech stack dan persyaratan](#tech-stack-dan-persyaratan)
- [Instalasi cepat SQLite](#instalasi-cepat-sqlite)
- [Konfigurasi MySQL](#konfigurasi-mysql)
- [Panduan penggunaan](#panduan-penggunaan)
- [Integritas data dan keamanan](#integritas-data-dan-keamanan)
- [Konfigurasi toko](#konfigurasi-toko)
- [Deployment dan backup](#deployment-dan-backup)
- [Pengujian](#pengujian)
- [Struktur proyek](#struktur-proyek)
- [Lisensi](#lisensi)

## Fitur Utama

| Modul | Kemampuan |
| :--- | :--- |
| 📊 **Dashboard** | Omzet hari ini, retur, pendapatan bersih, nilai persediaan berdasarkan HPP, transaksi terbaru, produk terlaris, grafik tujuh hari, dan peringatan stok minimum. |
| 🛒 **Point of Sale** | Pencarian produk, input SKU/barcode dengan Enter, keranjang, kuantitas, diskon Rupiah, pelanggan, catatan, uang pas, kembalian, dan pencegahan submit ganda. |
| 💳 **Pembayaran** | Pencatatan pembayaran tunai, QRIS, kartu debit, dan transfer bank. |
| 📦 **Inventory** | HPP, harga jual, satuan, stok minimum, penerimaan, penyesuaian, barang rusak, dan histori mutasi dengan stok sebelum/sesudah. |
| 🧾 **Penjualan & Retur** | Invoice otomatis, struk siap cetak, riwayat penjualan, retur parsial/penuh, validasi batas retur, dan pengembalian stok. |
| 🗂️ **Master Data** | Pengelolaan kategori, supplier, pelanggan, produk, dan status aktif/nonaktif untuk menjaga histori. |
| 📈 **Laporan & Ekspor** | Ringkasan periode, performa harian, metode pembayaran, produk terlaris, estimasi laba kotor, serta ekspor produk dan penjualan ke CSV. |
| 🔐 **Pengguna & Keamanan** | Role admin/kasir, manajemen akun, ganti password, audit trail, CSRF, pembatasan login, batas waktu sesi, CSP, dan header keamanan. |
| 🎨 **Antarmuka** | Dark/light theme, layout responsif, navigasi sesuai role, dan stylesheet khusus cetak struk. CSS, JavaScript, dan ikon disajikan secara lokal tanpa CDN. |

> **Catatan pembayaran:** QRIS, kartu debit, dan transfer bank hanya dicatat sebagai metode pembayaran. Aplikasi tidak terhubung ke payment gateway dan tidak melakukan verifikasi pembayaran daring.

## Hak Akses

Like a Cashier membedakan akses pengguna berdasarkan dua role: **Admin** untuk pengelolaan toko dan **Kasir** untuk operasional transaksi sehari-hari.

| Modul / Hak Akses | Admin | Kasir |
| :--- | :---: | :---: |
| Dashboard, POS, struk, riwayat penjualan | ✅ | ✅ |
| Pelanggan dan akun sendiri | ✅ | ✅ |
| Produk, mutasi stok, kategori, supplier | ✅ | — |
| Laporan dan ekspor | ✅ | — |
| Retur penjualan | ✅ | — |
| Pengguna, pengaturan toko, audit trail | ✅ | — |

## Tech Stack dan Persyaratan

| Komponen | Teknologi / Persyaratan |
| :--- | :--- |
| Backend | PHP 8.2 atau lebih baru |
| Framework | ThinkPHP 8 |
| ORM | ThinkORM |
| Dependency manager | Composer 2 |
| Database | SQLite 3 atau MySQL/MariaDB (`utf8mb4`) |
| Frontend | Template ThinkPHP, CSS, JavaScript, dan ikon lokal |
| Zona waktu | `Asia/Jakarta` |
| Document root | `public/` |

Pastikan ekstensi PHP berikut tersedia:

- `iconv`, `mbstring`, dan `pdo`
- `pdo_sqlite` jika menggunakan SQLite
- `pdo_mysql` jika menggunakan MySQL/MariaDB

Periksa lingkungan PHP sebelum memulai:

```bash
php -v
php -m
composer --version
```

## Instalasi Cepat SQLite

SQLite merupakan konfigurasi default yang praktis untuk pengembangan dan evaluasi aplikasi. Ekstrak atau buka folder proyek di terminal.

### 1. Instal dependency

```bash
composer install
```

### 2. Siapkan konfigurasi environment

```bash
cp .env.example .env
```

Untuk Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

### 3. Inisialisasi database

```bash
php think app:install --seed
```

Opsi `--seed` menyediakan data contoh agar aplikasi dapat langsung dicoba:

| Data contoh | Jumlah |
| :--- | ---: |
| Kategori | 4 |
| Supplier | 1 |
| Pelanggan | 1 |
| Produk dengan jurnal stok awal | 10 |

Untuk instalasi kosong, jalankan `php think app:install` tanpa `--seed`. Menjalankan instalasi kembali hanya memproses migrasi yang belum tercatat dan tidak menduplikasi data contoh.

### 4. Buat akun administrator

```bash
php think admin:create admin@example.com "Administrator"
```

Perintah ini meminta password dan konfirmasi secara tersembunyi. Panjang password harus **12–72 byte**.

> [!IMPORTANT]
> Tidak ada akun atau password bawaan. Untuk otomasi, gunakan environment variable `ADMIN_PASSWORD` melalui mekanisme pengelolaan rahasia yang aman. Jangan menuliskan password pada command line atau repository.

### 5. Jalankan aplikasi

```bash
php think run --host 127.0.0.1 --port 8000
```

Buka aplikasi melalui browser:

| Halaman | URL |
| :--- | :--- |
| Login | [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login) |
| Dashboard | [http://127.0.0.1:8000/dashboard](http://127.0.0.1:8000/dashboard) |
| POS / Kasir | [http://127.0.0.1:8000/pos](http://127.0.0.1:8000/pos) |

<details>
<summary><strong>Reset password administrator</strong></summary>

<br>

```bash
php think admin:create admin@example.com "Administrator" --reset
```

Reset password melalui CLI maupun penggantian password melalui halaman Akun akan mengakhiri seluruh sesi akun terkait.

</details>

## Konfigurasi MySQL

Buat database dan akun aplikasi terlebih dahulu. Setelah itu, sesuaikan file `.env`:

```ini
DB_DRIVER = mysql
DB_HOST = 127.0.0.1
DB_PORT = 3306
DB_NAME = like_a_cashier
DB_USER = like_a_cashier_app
DB_PASS = "password-database-anda"
```

Inisialisasi database dan buat administrator:

```bash
php think app:install
php think admin:create admin@example.com "Administrator"
```

Gunakan charset `utf8mb4`. Akun yang menjalankan migrasi memerlukan izin membuat/mengubah tabel dan indeks. Lakukan backup sebelum migrasi dan hindari menjalankan beberapa proses migrasi secara bersamaan.

> [!NOTE]
> SQLite adalah konfigurasi runtime yang telah diverifikasi dalam paket proyek. Lakukan pengujian penerimaan MySQL/MariaDB pada lingkungan staging sebelum deployment produksi.

## Panduan Penggunaan

```mermaid
flowchart LR
    A[Master Data] --> B[Kelola Stok]
    B --> C[Transaksi POS]
    C --> D[Checkout]
    D --> E[Cetak Struk]
    E --> F[Laporan]
    E --> G[Retur oleh Admin]
    G --> B
    G --> F
```

| Tahap | Panduan |
| :--- | :--- |
| **01 — Master data** | Tambahkan kategori, supplier, dan produk. Stok awal hanya diisi saat produk dibuat dan otomatis dicatat dengan jurnal `initial`. |
| **02 — Kelola stok** | Gunakan menu Mutasi Stok untuk penerimaan (`purchase`), penyesuaian (`adjustment`), dan barang rusak (`damage`). Setiap perubahan memiliki catatan dan stok tidak boleh negatif. |
| **03 — Transaksi POS** | Cari produk atau pindai barcode/SKU, atur kuantitas dan diskon, pilih pelanggan serta metode pembayaran, lalu tekan **Bayar sekarang**. Scanner yang bekerja seperti keyboard dapat digunakan tanpa driver khusus. |
| **04 — Cetak struk** | Setelah checkout berhasil, struk terbuka dan dapat dicetak. Keranjang browser dibersihkan ketika struk dibuka. |
| **05 — Retur** | Admin membuka detail penjualan, mengisi jumlah item yang diretur dan alasannya. Retur tidak dapat melebihi jumlah pembelian dikurangi retur terdahulu. Nilai retur memperhitungkan proporsi diskon transaksi. |
| **06 — Laporan** | Pilih rentang tanggal dan ekspor CSV sesuai kebutuhan. |

## Integritas Data dan Keamanan

### Transaksi dan persediaan

- Harga disimpan sebagai **integer Rupiah**, bukan floating point.
- Harga dan stok dihitung ulang oleh server saat checkout.
- Penjualan, item transaksi, pengurangan stok, jurnal, dan audit disimpan dalam satu transaksi database. Jika terjadi kegagalan, perubahan dibatalkan melalui rollback.
- CSV menggunakan BOM UTF-8 untuk kompatibilitas Excel dan menetralkan nilai yang berpotensi menjadi formula spreadsheet.

### Keamanan aplikasi

| Kontrol | Penerapan |
| :--- | :--- |
| Autentikasi & otorisasi | Role admin/kasir dan pembatasan route |
| Perlindungan request | CSRF, Content Security Policy (CSP), dan header keamanan |
| Rate limit login | 5 percobaan per pasangan email/IP dan 30 percobaan per IP dalam 15 menit |
| Masa berlaku sesi | 2 jam tanpa aktivitas, dengan batas total 8 jam |
| Perubahan password | Mengakhiri seluruh sesi akun terkait |
| Audit trail | Pencatatan aktivitas melalui mekanisme audit aplikasi |

## Konfigurasi Toko

Nama toko, alamat, dan catatan kaki struk dapat diubah melalui menu **Pengaturan**. Nilai awal diambil dari file `.env`:

```ini
STORE_NAME = Nusantara Mart
STORE_ADDRESS = Jl. Merdeka No. 10, Jakarta
RECEIPT_FOOTER = Terima kasih. Barang yang dibeli dapat diretur sesuai kebijakan toko.
```

Zona waktu aplikasi adalah `Asia/Jakarta`.

Pengaturan tema dan keranjang POS yang belum selesai tersimpan pada browser perangkat. Keranjang tersebut tidak tersimpan di server dan tidak disinkronkan antarperangkat.

## Deployment dan Backup

Sebelum menjalankan aplikasi di production, gunakan checklist berikut:

- [ ] Arahkan document root/virtual host ke `public/`, bukan root proyek.
- [ ] Aktifkan HTTPS dan atur `APP_DEBUG=false` serta `COOKIE_SECURE=true` pada `.env`.
- [ ] Instal dependency produksi tanpa dependency pengembangan.
- [ ] Batasi izin tulis `runtime/` kepada user web server. Untuk SQLite, direktori `database/` dan file database juga harus dapat ditulis oleh user tersebut.
- [ ] Jangan commit `.env`, database lokal, isi `runtime/`, log, atau kredensial ke repository publik.
- [ ] Siapkan backup database berkala dan uji pemulihannya.
- [ ] Jika menggunakan MySQL/MariaDB, selesaikan pengujian staging sebelum produksi.

Instal dependency produksi:

```bash
composer install --no-dev --optimize-autoloader
```

> [!WARNING]
> Untuk backup SQLite, hentikan transaksi atau gunakan mekanisme backup SQLite yang konsisten. Jangan hanya menyalin file database ketika proses penulisan masih berlangsung. Server `php think run` digunakan untuk pengembangan lokal, bukan sebagai web server produksi.

## Pengujian

Setelah menjalankan `composer install`, gunakan perintah berikut:

```bash
# Pemeriksaan sintaks PHP
composer check

# Pengujian integrasi
composer test
```

| Perintah | Fungsi |
| :--- | :--- |
| `composer check` | Melakukan lint seluruh file PHP aplikasi. |
| `composer test` | Menjalankan 20 pengujian menggunakan database SQLite sementara yang terisolasi. |

Cakupan pengujian meliputi stok, checkout, rollback, retur, hak akses, dashboard, dan keamanan CSV. Pengujian tidak menyentuh database operasional yang sedang digunakan.

## Struktur Proyek

```text
like-a-cashier/
├── app/
│   ├── command/           # Instalasi, migrasi, pembuatan/reset admin
│   ├── controller/        # Dashboard, POS, inventory, administrasi
│   ├── middleware/        # Autentikasi, role admin, keamanan request
│   ├── service/           # Aturan bisnis dan transaksi database
│   └── support/           # Referensi invoice dan ekspor CSV
├── config/                # Konfigurasi framework, database, sesi, cookie
├── database/
│   └── migrations/        # Skema database idempoten
├── public/                # Document root dan aset lokal
├── route/                 # Route dan pembatasan role
├── tests/                 # Lint dan pengujian integrasi
└── view/                  # Template ThinkPHP
```

Pemisahan controller, service, middleware, dan command menjaga aturan bisnis tetap terorganisasi serta memudahkan pemeliharaan aplikasi.

## Lisensi

Like a Cashier menggunakan ThinkPHP dan mempertahankan lisensi [Apache-2.0](LICENSE.txt). Dependensi pihak ketiga mengikuti ketentuan lisensinya masing-masing.

---

<div align="center">

**Like a Cashier**

Inventory Management · Point of Sale · Retail Operations

[Dikembangkan dengan ThinkPHP](https://www.thinkphp.cn/)

</div>
