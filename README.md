# Sistem Admin Penjualan Laptop Bekas

Aplikasi web untuk mengelola toko laptop bekas: data barang, stok, transaksi penjualan,
pembayaran (Cash, Virtual Account dan QRIS **simulasi**), dashboard, dan laporan penjualan.
Dibuat untuk UAS dengan **Laravel 12 + Blade + MySQL**, memakai desain template **TailwindAdmin**.

> Pembayaran VA dan QRIS hanya **simulasi** untuk demonstrasi. Tidak ada payment gateway,
> nomor VA dan gambar QR bersifat dummy, dan konfirmasi dilakukan manual oleh admin.

---

## Daftar Isi

1. [Fitur](#1-fitur)
2. [Teknologi](#2-teknologi)
3. [Struktur Folder](#3-struktur-folder)
4. [Instalasi](#4-instalasi)
5. [Panduan Penggunaan](#5-panduan-penggunaan)
6. [Keamanan](#6-keamanan)
7. [REST API](#7-rest-api)
8. [Pengujian](#8-pengujian)
9. [Masalah yang Sering Terjadi](#9-masalah-yang-sering-terjadi)

---

## 1. Fitur

| Modul | Isi |
|---|---|
| Dashboard | Total produk, total stok, total transaksi, total pendapatan; grafik penjualan harian/bulanan; transaksi terbaru; stok rendah & habis |
| Data Barang | Tambah (kode otomatis), ubah, hapus, detail, cari (nama/kode), filter brand & kondisi |
| Stok Barang | Stok tiap laptop, filter tersedia / rendah / habis |
| Transaksi | Buat transaksi (banyak barang), total otomatis, cek stok, detail, batalkan |
| Pembayaran | Cash, Virtual Account (simulasi), QRIS (simulasi), DP & pelunasan |
| Nota | Cetak nota A4 atau struk 80mm, simpan PDF |
| Laporan | Filter tanggal, status, metode; ringkasan; unduh CSV (Excel) |
| Akun | Login 1 admin (username + password), ubah password, logout |

Aturan penting:

- Stok berkurang saat transaksi disimpan, dan kembali jika transaksi dibatalkan.
- Penjualan melebihi stok ditolak.
- Status pembayaran dihitung otomatis: **Belum Lunas → DP → Lunas**, hanya dari pembayaran *Confirmed*.
- Pembayaran *Pending* (VA/QRIS belum dikonfirmasi) tidak dihitung sebagai pendapatan.
- Transaksi yang sudah punya pembayaran terkonfirmasi tidak bisa dibatalkan.
- Barang yang sudah pernah terjual tidak dihapus permanen, tetapi dinonaktifkan.

## 2. Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | PHP 8.2+, Laravel 12 |
| Tampilan | Blade, Tailwind CSS 4 (template TailwindAdmin), ApexCharts |
| Database | MySQL 5.7+/8 atau MariaDB 10.2+ (XAMPP) |
| Build aset | Node.js 20.19+ (hanya jika mengubah tampilan; hasil build sudah disertakan) |

## 3. Struktur Folder

```
admin-laptop/
├── app/
│   ├── Enums/              status & metode pembayaran
│   ├── Http/Controllers/   controller halaman web + Api/ (REST API)
│   ├── Http/Requests/      validasi input
│   ├── Http/Middleware/    SecurityHeaders (header keamanan)
│   ├── Models/             Product, Customer, Sale, SaleItem, Payment
│   └── Services/           logika bisnis: SaleService, PaymentService, dll
├── database/
│   ├── migrations/         struktur tabel
│   ├── seeders/            akun admin + data contoh
│   └── schema.sql          skema SQL (referensi / import phpMyAdmin)
├── docs/                   ERD dan flowchart
├── resources/
│   ├── views/              halaman Blade
│   ├── css/app.css         tema TailwindAdmin
│   └── js/                 interaksi (form transaksi, grafik, modal)
├── routes/web.php          alamat halaman
├── routes/api.php          alamat REST API
├── tests/Feature/          pengujian otomatis
├── public/build/           hasil build CSS/JS (sudah jadi)
├── .env.example            contoh konfigurasi
└── .htaccess, index.php    untuk menjalankan dari htdocs XAMPP
```

## 4. Instalasi

### 4.1 Yang dibutuhkan

- **XAMPP** dengan PHP 8.2 atau lebih baru (Apache + MySQL).
- **Composer**, hanya jika folder `vendor/` belum ada.
- **Node.js**, hanya jika ingin mengubah tampilan (CSS/JS). Hasil build sudah ada di `public/build`.

### 4.2 Buat database dan user khusus

Buka **phpMyAdmin** → tab **SQL**, lalu jalankan (ganti password dengan milik Anda):

```sql
CREATE DATABASE db_penjualan_laptop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'laptop_app'@'localhost' IDENTIFIED BY 'GantiPasswordKuat123';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
    ON db_penjualan_laptop.* TO 'laptop_app'@'localhost';
FLUSH PRIVILEGES;
```

User khusus ini hanya bisa mengakses database aplikasi, sehingga lebih aman daripada `root`.

### 4.3 Konfigurasi

Di folder project, jalankan:

```bash
# Windows XAMPP: ganti "php" dengan C:\xampp\php\php.exe
composer install              # lewati jika folder vendor sudah ada
copy .env.example .env        # macOS/Linux: cp .env.example .env
php artisan key:generate
```

Buka `.env`, lalu isi:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_penjualan_laptop
DB_USERNAME=laptop_app
DB_PASSWORD=GantiPasswordKuat123

ADMIN_NAME="Ariska"
ADMIN_USERNAME=ariska
ADMIN_PASSWORD=ariska@12345   # min. 10 karakter, ada huruf, angka, dan simbol
```

### 4.4 Buat tabel, akun admin, dan data contoh

```bash
php artisan migrate --seed
```

- Tanpa data contoh: `php artisan migrate`, lalu `php artisan db:seed --class=AdminSeeder`.
- Jika `ADMIN_PASSWORD` dikosongkan, password acak ditampilkan **satu kali** di terminal.
- Mengulang dari nol (semua data terhapus): `php artisan migrate:fresh --seed`.

### 4.5 Menjalankan

**Cara A (disarankan):**

```bash
php artisan serve
```

Lalu buka **http://127.0.0.1:8000** (sesuaikan juga `APP_URL` di `.env`).

**Cara B (XAMPP htdocs):**

1. Salin folder project ke `C:\xampp\htdocs\admin-laptop` (macOS: `/Applications/XAMPP/htdocs/admin-laptop`).
2. Start **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka **http://localhost/admin-laptop**.

File `.htaccess` di folder utama mengarahkan request ke `public/` dan memblokir akses ke `.env`,
`vendor/`, `storage/`, log, dan file sensitif lainnya. Di macOS/Linux, pastikan folder `storage`
dan `bootstrap/cache` bisa ditulis oleh Apache:

```bash
chmod -R a+rwX storage bootstrap/cache
```

### 4.6 Mengubah tampilan (opsional)

```bash
npm install
npm run dev     # selama mengembangkan (otomatis refresh)
npm run build   # setelah selesai, hasil ke public/build
```

Ikon (Solar/Tabler dari Iconify) ditulis sebagai `<x-icon name="solar:..." />`. Ikon baru otomatis
dimasukkan saat `npm run build`, dan tidak diambil dari internet saat aplikasi berjalan.

## 5. Panduan Penggunaan

1. **Login.** Buka aplikasi, lalu masuk dengan **username** dan password admin dari `.env`
   (bawaan: `ariska` / `ariska@12345`, sebaiknya diganti lewat menu *Ubah Password*).
2. **Tambah barang.** Buka *Data Barang* → **Tambah Barang**. Kode barang terisi otomatis
   (LPT-0001, LPT-0002, ...). Isi nama, brand, processor (pilih dari daftar atau ketik), RAM dan
   storage (dropdown), kondisi, harga beli, harga jual, dan stok.
3. **Buat transaksi.** Buka *Transaksi Baru*.
   1. Isi nama pelanggan.
   2. Pilih laptop dan jumlahnya (bisa lebih dari satu baris). Total dihitung otomatis.
   3. Pilih **Status Pembayaran**:
      - **Lunas**: nominal otomatis sama dengan total.
      - **DP**: isi nominal uang muka (harus lebih kecil dari total).
      - **Belum Bayar**: transaksi tersimpan dengan status *Belum Lunas*.
   4. Untuk Lunas/DP pilih metode: **Cash** langsung *Confirmed*; **VA / QRIS** membuka halaman
      simulasi berstatus *Pending*.
4. **Simulasi VA/QRIS.** Di halaman simulasi tampil nomor VA dummy atau QR dummy bertanda
   **SIMULASI**. Tekan **Simulasi Konfirmasi Pembayaran**, lalu konfirmasi di jendela yang muncul.
5. **DP dan pelunasan.** Di detail transaksi, gunakan kotak **Catat Pembayaran** dengan nominal
   lebih kecil dari sisa (DP). Ulangi sampai status menjadi *Lunas*.
6. **Batalkan transaksi.** Di detail transaksi, tekan **Batalkan Transaksi**. Hanya bisa jika belum
   ada pembayaran terkonfirmasi. Stok otomatis dikembalikan.
7. **Tagihan & nota.** Menu *Perlu Ditagih* di sidebar menampilkan transaksi Belum Lunas dan DP.
   Di detail transaksi, tombol **Cetak Nota** membuka nota ukuran A4 atau struk 80mm
   (bisa disimpan sebagai PDF). Alamat dan telepon toko diatur lewat `STORE_ADDRESS` dan `STORE_PHONE` di `.env`.
8. **Laporan.** Buka *Laporan Penjualan*, atur tanggal, status, dan metode, lalu **Terapkan**.
   Tekan **Unduh CSV** untuk membuka di Excel.
9. **Ganti password.** Klik foto profil → *Ubah Password*.

## 6. Keamanan

| Ancaman | Perlindungan |
|---|---|
| Tebak password (brute force) | Login dibatasi 5 percobaan/menit; pesan error tidak membedakan username salah atau password salah |
| Pencurian password dari database | Password disimpan sebagai hash bcrypt |
| Pencurian sesi | Session baru setelah login, cookie `HttpOnly` dan terenkripsi, sesi berakhir saat browser ditutup |
| CSRF (form palsu dari situs lain) | Token CSRF wajib di semua form & API |
| SQL Injection | Semua query memakai Eloquent / parameter binding; karakter `%` `_` di pencarian di-escape |
| XSS | Semua output Blade di-escape; *Content Security Policy* hanya mengizinkan script dari server sendiri |
| Clickjacking | `X-Frame-Options: DENY` dan `frame-ancestors 'none'` |
| Manipulasi harga/status dari form | Harga, total, dan status dihitung di server; kolom status tidak bisa diisi dari input |
| Data tidak konsisten / transaksi ganda | Database transaction + kunci baris (`SELECT ... FOR UPDATE`), foreign key, CHECK constraint, tombol simpan terkunci setelah diklik |
| Kebocoran konfigurasi | Kredensial di `.env` (tidak masuk source code); `.htaccess` memblokir `.env`, `vendor`, `storage`; halaman error tanpa detail teknis |
| CSV/Formula Injection | Sel CSV yang diawali `=`, `+`, `-`, `@` dinetralkan |

**Sebelum demo atau dipakai sungguhan:** pastikan `APP_DEBUG=false`, pakai password admin yang kuat,
dan jangan bagikan file `.env`. Jika memakai HTTPS, isi `SESSION_SECURE_COOKIE=true`.

## 7. REST API

Semua endpoint memakai prefix `/api`, format JSON, wajib login admin (session), memakai token CSRF
untuk POST/PUT/DELETE, dan dibatasi 60 request/menit.

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/products` | Daftar barang (`q`, `brand`, `condition`, `active`, `per_page`) |
| GET | `/api/products/{id}` | Detail barang |
| POST | `/api/products` | Tambah barang |
| PUT | `/api/products/{id}` | Ubah barang |
| DELETE | `/api/products/{id}` | Hapus / nonaktifkan barang |
| GET | `/api/customers` | Daftar pelanggan |
| POST | `/api/customers` | Tambah pelanggan |
| PUT | `/api/customers/{id}` | Ubah pelanggan |
| GET | `/api/sales` | Daftar transaksi |
| GET | `/api/sales/{id}` | Detail transaksi + item + pembayaran |
| POST | `/api/sales` | Buat transaksi |
| PUT | `/api/sales/{id}/cancel` | Batalkan transaksi |
| GET | `/api/sales/{id}/payments` | Riwayat pembayaran |
| POST | `/api/sales/{id}/payments` | Catat pembayaran (`payment_method`: CASH/VA/QRIS, `amount`) |
| POST | `/api/payments/{id}/confirm` | Simulasi konfirmasi pembayaran |
| GET | `/api/dashboard/summary` | Ringkasan dashboard |
| GET | `/api/dashboard/sales-chart?period=daily\|monthly` | Data grafik |
| GET | `/api/dashboard/recent-sales` | Transaksi terbaru |
| GET | `/api/dashboard/low-stock` | Stok rendah & habis |
| GET | `/api/reports/sales` | Laporan (`date_from`, `date_to`, `payment_status`, `payment_method`) |

Kode status yang dipakai: `200`/`201` berhasil, `401` belum login, `404` data tidak ada,
`419` token CSRF salah, `422` validasi atau aturan bisnis ditolak, dan `429` terlalu banyak request.

## 8. Pengujian

Pengujian otomatis memakai database terpisah `db_penjualan_laptop_test` (buat dulu dan beri akses
yang sama untuk `laptop_app`):

```bash
php artisan test
```

Pengujian mencakup 9 Test Case PRD, aturan bisnis tambahan, dan keamanan:

| Test Case PRD | Yang diuji | Hasil yang diharapkan |
|---|---|---|
| 1 | Tambah Lenovo ThinkPad T480, stok 5 | Tersimpan, muncul di daftar, dashboard berubah |
| 2 | Jual 2 unit @ Rp3.000.000 | Total Rp6.000.000, stok 5 → 3 |
| 3 | Cash Rp2.000.000 | Dibayar Rp2.000.000, sisa Rp4.000.000, status DP |
| 4 | VA Rp2.000.000 | Halaman VA dummy + SIMULASI, pending sampai dikonfirmasi, lalu DP |
| 5 | QRIS Rp2.000.000 | QR dummy + watermark SIMULASI, setelah konfirmasi DP |
| 6 | Pelunasan Rp4.000.000 | Dibayar Rp6.000.000, sisa Rp0, Lunas |
| 7 | Bayar Rp5.000.000 saat sisa Rp4.000.000 | Ditolak, data tidak berubah |
| 8 | Jual 5 unit saat stok 3 | Ditolak, stok & transaksi tidak berubah |
| 9 | Batalkan transaksi | Dibatalkan, stok kembali, tidak masuk laporan; yang sudah dibayar tidak bisa dibatalkan |

## 9. Masalah yang Sering Terjadi

| Masalah | Solusi |
|---|---|
| MySQL XAMPP tidak mau Start | Port 3306 dipakai MySQL lain. Matikan MySQL tersebut, atau ubah port XAMPP lalu sesuaikan `DB_PORT` |
| `SQLSTATE[HY000] [1045] Access denied` | Cek `DB_USERNAME` / `DB_PASSWORD` di `.env` |
| `No application encryption key` | Jalankan `php artisan key:generate` |
| Halaman `419 Page Expired` | Sesi habis; muat ulang halaman lalu coba lagi |
| `Permission denied` di `storage` | `chmod -R a+rwX storage bootstrap/cache` (macOS/Linux) |
| Tampilan tanpa warna | Folder `public/build` hilang; jalankan `npm install && npm run build` |
| Lupa password admin | `php artisan tinker`, lalu `App\Models\User::where('username','ariska')->first()->update(['password' => 'PasswordBaru@123'])` |
