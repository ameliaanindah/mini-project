# Inventory & Sales Management System

Aplikasi web Mini ERP untuk mengelola pembelian, penjualan, dan persediaan produk skincare pada PT Nusantara Distribusi (studi kasus fiktif).

> Proyek: Individual Mini ERP Development Challenge
> Penyusun: Amelia Nur Indah Puspita

## Daftar Isi

- [Tentang Aplikasi](#tentang-aplikasi)
- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Kebutuhan Sistem](#kebutuhan-sistem)
- [Instalasi](#instalasi)
- [Akun Awal](#akun-awal)
- [Hak Akses per Peran](#hak-akses-per-peran)
- [Aturan Bisnis Penting](#aturan-bisnis-penting)
- [Struktur Proyek](#struktur-proyek)
- [Dokumentasi](#dokumentasi)
- [Pengujian](#pengujian)
- [Pemecahan Masalah](#pemecahan-masalah)
- [Di Luar Cakupan](#di-luar-cakupan)

## Tentang Aplikasi

Sebelumnya, pencatatan pembelian, penjualan, dan stok dilakukan di spreadsheet yang terpisah, sehingga stok sulit ditelusuri dan laporan lama disusun. Aplikasi ini menyatukan semuanya dalam satu sistem web, dengan setiap perubahan stok tercatat dan dapat ditelusuri ke dokumen asalnya.

Alur utama:

```
Pembelian : PO (Draft) -> diajukan (Pending) -> Manajer setujui (Approved) atau tolak (Rejected)
            -> Penerimaan Barang (GR) -> stok bertambah
Penjualan : Sales Order (cek stok) -> stok berkurang -> Pengiriman Barang -> SO Delivered
```

## Fitur

| Modul | Isi |
|---|---|
| Akses Pengguna | Login, logout, proteksi halaman, pembatasan menu dan halaman berdasarkan peran |
| Data Utama | Kategori, produk, satuan, pemasok, pelanggan, gudang, dan akun pengguna (tambah, ubah, nonaktifkan) |
| Pembelian | PO (Draft, Pending, Approved, Rejected, Partially Received, Received, Cancelled), persetujuan atau penolakan oleh Manajer, penerimaan barang (boleh sebagian) |
| Penjualan | Sales Order dengan pemeriksaan stok, pengiriman barang, pembatalan SO dan pengiriman, pembuatan ulang SO dengan nomor yang sama |
| Persediaan | Stok per produk, varian, dan gudang; histori mutasi stok (IN, OUT, ADJUST) |
| Laporan | Pembelian, penjualan, stok, mutasi stok, dan 10 produk terlaris; ekspor PDF atau CSV |
| Dashboard | Ringkasan per peran (Admin, Penjualan, Manajer) berisi kartu ringkasan, grafik tren 14 hari, dan daftar stok menipis |

Fitur prioritas "Disarankan": penyesuaian stok (FR-29), 10 produk terlaris (FR-34), dan ekspor laporan (FR-39). Yang sudah dikerjakan: 10 produk terlaris dan ekspor laporan PDF/CSV. Penyesuaian stok: `<SUDAH ATAU BELUM>`.

## Teknologi

- Bahasa / framework: PHP 8.5.12 (CodeIgniter 4)
- Database: PostgreSQL
- Tampilan: Bootstrap 5, Bootstrap Icons, dan Chart.js (dimuat dari CDN)
- Ekspor PDF: Dompdf (dipasang lewat Composer)

## Kebutuhan Sistem

| Komponen | Versi / Keterangan |
|---|---|
| PHP | 8.5.12, dengan ekstensi `intl`, `mbstring`, `pgsql`, dan `pdo_pgsql` aktif |
| PostgreSQL | 18.7 |
| Composer | Versi terbaru |
| Git | Untuk mengambil kode |
| Browser | Chrome, Edge, atau Firefox versi terbaru |
| Internet | Dibutuhkan untuk memuat Chart.js dari CDN (grafik dashboard) |

## Instalasi

### 1. Ambil kode

```bash
git clone https://github.com/ameliaanindah/mini-project.git
cd mini-project
composer install
```

### 2. Buat database

Masuk ke PostgreSQL (`psql -U postgres`), lalu jalankan:

```sql
CREATE USER miniproject WITH PASSWORD 'ganti_password';
CREATE DATABASE "mini-project" OWNER miniproject;
```

Nama database memakai tanda hubung, jadi wajib diberi tanda kutip ganda. Password harus sama dengan yang diisi di `.env`.

### 3. Atur konfigurasi

Salin `env` menjadi `.env`, kemudian isi seperti di bawah ini:

```
CI_ENVIRONMENT = development

app.baseURL = 'http://localhost:8080/'
app.forceGlobalSecureRequests = false

database.default.hostname = localhost
database.default.database = mini-project
database.default.username = miniproject
database.default.password = ganti_password
database.default.DBDriver = Postgre
database.default.DBPrefix =
database.default.port = 5432
database.default.charset = utf8
database.default.DBCollat =
```

Windows (PowerShell): `Copy-Item env .env`. Linux/macOS: `cp env .env`.

File `.env` berisi rahasia dan tidak boleh di-commit. Pastikan `.gitignore` memuat baris `.env`.

### 4. Bangun struktur database dan data awal

Struktur dan data awal dapat dibangun ulang kapan saja (NFR-13).

```bash
php spark migrate
php spark db:seed DatabaseSeeder
```

Data awal mengisi: peran dan akun pengguna, kategori, satuan, produk, pemasok, pelanggan, dan gudang. Seeder satuan harus berjalan sebelum seeder produk, karena produk merujuk ke satuan.

Untuk mengulang dari nol (menghapus seluruh data):

```bash
php spark migrate:refresh
php spark db:seed DatabaseSeeder
```

### 5. Jalankan aplikasi

```bash
php spark serve
```

Buka `http://localhost:8080` di browser lalu login dengan salah satu akun di bawah.

## Akun Awal

Password awal: `<ISI>` (hanya untuk pengembangan; ganti bila dipakai di lingkungan lain).

| Username | Peran |
|---|---|
| `<admin>` | Admin |
| `<pembelian>` | Staf Pembelian |
| `<penjualan>` | Staf Penjualan |
| `<gudang>` | Staf Gudang |
| `<manajer>` | Manajer |

## Hak Akses per Peran

| Peran | Yang dapat dilakukan |
|---|---|
| Admin | Kelola akun pengguna dan data utama (kategori, produk, satuan, pemasok, pelanggan, gudang); ekspor laporan |
| Staf Pembelian | Buat, ubah, dan batalkan PO Draft; ajukan PO untuk persetujuan; lihat data PO |
| Manajer | Setujui atau tolak PO; batalkan PO Approved yang belum memiliki GR; lihat semua laporan dan ekspor PDF/CSV |
| Staf Penjualan | Buat dan batalkan SO; ubah dan buat ulang SO yang batal akibat pembatalan pengiriman; lihat stok dan mutasi; lihat laporan penjualan |
| Staf Gudang | Catat GR; catat dan batalkan pengiriman; lihat stok dan mutasi; lihat laporan stok dan mutasi; penyesuaian stok (jika diaktifkan) |

Hak akses diperiksa di sisi server pada setiap permintaan, bukan hanya dengan menyembunyikan menu.

## Aturan Bisnis Penting

1. **PO Draft tidak mengubah stok.** Hanya PO Approved yang dapat diterima barangnya (BR-01, BR-02).
2. **Stok bertambah hanya saat barang benar-benar diterima (GR)**, dan penerimaan tidak boleh melebihi sisa kuantitas PO (BR-03, BR-11).
3. **Sales Order hanya dapat dibuat bila stok mencukupi.** Stok langsung berkurang saat SO berhasil disimpan, dengan mutasi OUT (BR-04, BR-05).
4. **Pengiriman Barang tidak mengurangi stok lagi**, agar tidak terjadi pengurangan ganda (BR-14).
5. **Pembatalan SO atau Pengiriman mengembalikan stok tepat satu kali** dengan mutasi IN. Pembatalan pengiriman membatalkan SO terkait; SO tersebut dapat diubah dan dibuat ulang dengan nomor yang sama dan melewati pemeriksaan stok lagi (BR-13, BR-15, BR-16).
6. **GR yang sudah disimpan tidak dapat dibatalkan.** Koreksi dilakukan lewat penyesuaian stok (BR-17).
7. **Stok tidak boleh negatif**, termasuk saat pengeluaran bersamaan (BR-07, NFR-12).
8. **Setiap perubahan stok memiliki catatan mutasi** yang dapat ditelusuri ke dokumen asal (BR-06).
9. **Data utama dan rincian transaksi disimpan bersamaan** dalam satu database transaction; bila gagal, seluruhnya dibatalkan (BR-08, NFR-10).
10. **Transaksi tidak dihapus.** Pembatalan wajib disertai alasan dan histori tetap tersimpan (BR-09).
11. **Total dihitung dari kuantitas x harga satuan** pada setiap detail, lalu dijumlahkan (BR-10).

Status dokumen:

| Dokumen | Status |
|---|---|
| PO | Draft, Pending, Approved, Rejected, Partially Received, Received, Cancelled |
| SO | Open, Delivered, Cancelled |
| Pengiriman Barang | Completed, Cancelled |

## Struktur Proyek

```
mini-project/
├── app/
│   ├── Config/            Konfigurasi aplikasi (database, routes, filter hak akses)
│   ├── Controllers/       Controller per modul (Master, Purchasing, Sales, Inventory, Manager)
│   ├── Database/
│   │   ├── Migrations/    Struktur tabel, constraint, dan trigger stok
│   │   └── Seeds/         Data awal (peran, akun, kategori, satuan, produk, pemasok, pelanggan, gudang)
│   ├── Helpers/           Fungsi bantu (format rupiah dan sejenisnya)
│   ├── Models/            Model dan query laporan
│   └── Views/             Tampilan per modul, termasuk dashboard per peran
├── public/                Titik masuk aplikasi (index.php) dan aset statis
├── writable/              Log, cache, dan sesi (tidak di-commit)
├── tests/                 Pengujian bawaan CodeIgniter
├── vendor/                Dependensi Composer (tidak di-commit)
├── .env                   Konfigurasi lokal dan rahasia (tidak di-commit)
├── composer.json          Daftar dependensi PHP
└── spark                  CLI CodeIgniter (migrate, db:seed, serve)
```

## Dokumentasi

| Dokumen | Lokasi | Isi |
|---|---|---|
| BRD (`BRD-MINIERP-001`, v1.3) | `docs/` | Kebutuhan bisnis, aktor, proses, FR, NFR, aturan bisnis, acceptance criteria |
| Diagram (Use Case, Activity, DFD) | `docs/` | Gambaran peran, alur proses, dan alur data |
| Test Case | `docs/` | Skenario pengujian |

## Pengujian

Pengujian mengacu pada 18 acceptance criteria di BRD (AC-01 sampai AC-18). Setiap skenario memuat langkah uji, hasil yang diharapkan, hasil aktual, dan status. Ringkasan hasil: `<JUMLAH SKENARIO, LULUS, GAGAL>`.

Jalankan seeder terlebih dahulu agar data contoh tersedia.

## Pemecahan Masalah

| Masalah | Penyebab dan solusi |
|---|---|
| `The required PHP extension "pgsql" is not loaded` | Ekstensi PostgreSQL belum aktif. Hapus tanda `;` di depan `extension=pgsql` dan `extension=pdo_pgsql` pada `php.ini`, lalu buka ulang terminal. Pastikan juga `database.default.DBDriver = Postgre` di `.env`. |
| `password authentication failed for user "miniproject"` | Password di `.env` berbeda dengan yang dibuat di PostgreSQL. Samakan, atau ubah dengan `ALTER USER miniproject WITH PASSWORD 'password_baru';`. |
| `database "mini-project" does not exist` atau koneksi ditolak | Database belum dibuat, service PostgreSQL belum berjalan, atau port bukan `5432`. Buat database sesuai langkah 2 dan cek port di `.env`. |
| Pengaturan `.env` tidak terbaca (aplikasi memakai nilai dari `app/Config/Database.php`) | Nama file harus `.env` (dengan titik), bukan `env`. Pastikan baris pengaturan tidak diawali `#`. |
| Produk tidak masuk saat seeding, muncul pesan satuan belum ada | Seeder satuan belum berjalan. Jalankan `php spark db:seed UnitSeeder`, lalu `php spark db:seed ProductSeeder`. |
| `relation "..." already exists` saat `migrate` | Migrasi sebelumnya berhenti di tengah. Jalankan `php spark migrate:refresh`, atau hapus lalu buat ulang database, kemudian migrasi dan seeding ulang. |
| Grafik dashboard kosong | Chart.js dimuat dari CDN. Pastikan komputer terhubung ke internet. |
| Ekspor PDF gagal (`Class "Dompdf\Dompdf" not found`) | Dependensi belum terpasang. Jalankan `composer install`. |

## Di Luar Cakupan

Sistem ini adalah versi awal (MVP). Tidak termasuk: akuntansi lengkap, perpajakan, penggajian, multi-currency, payment gateway, integrasi marketplace, approval berjenjang, aplikasi mobile, konversi antar-satuan, peramalan permintaan, dan integrasi sistem eksternal.
