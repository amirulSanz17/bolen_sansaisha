# Sistem Manajemen Bolen Sansaisha

Aplikasi web internal untuk membantu tim Bolen Sansaisha mengelola penjualan, pesanan, pembayaran, dan kegiatan operasional dalam satu sistem. Aplikasi menyediakan akses terpisah untuk Owner dan Staff.

## Daftar Isi

- [Fitur](#fitur)
- [Teknologi](#teknologi)
- [Persyaratan](#persyaratan)
- [Instalasi Lokal](#instalasi-lokal)
- [Akun Pengembangan](#akun-pengembangan)
- [Pengujian dan Build](#pengujian-dan-build)

## Fitur

- **POS dan Pre-Order:** pencatatan penjualan langsung dan pesanan terjadwal.
- **Katalog dan harga:** pengelolaan varian, paket, HPP, harga jual, dan margin.
- **Paket campuran:** pencatatan komposisi produk dalam satu paket.
- **Pelanggan dan penyerahan:** direktori pelanggan, kalender pesanan, alamat, serta status penyerahan.
- **Pembayaran:** pencatatan DP, pelunasan, metode pembayaran, refund, piutang, dan struk.
- **Operasional:** pencatatan pengeluaran, kategori pengeluaran, serta laporan operasional.
- **Notifikasi internal:** pengingat pesanan dan pemberitahuan transaksi untuk Owner dan Staff aktif.
- **Manajemen akses:** pengelolaan akun Staff oleh Owner dan pembatasan fitur berdasarkan peran.

## Teknologi

| Area | Teknologi |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Frontend | Vue 3, TypeScript, Inertia.js 3 |
| Styling dan bundling | Tailwind CSS 4, Vite 8 |
| Database | MySQL |

## Persyaratan

Pastikan perangkat pengembangan memiliki:

- PHP 8.3 atau lebih baru dengan ekstensi yang dibutuhkan Laravel
- Composer
- Node.js dan npm
- MySQL

Contoh langkah di bawah menggunakan Windows PowerShell dan Laragon. Pastikan layanan MySQL Laragon aktif sebelum menjalankan migrasi.

## Instalasi Lokal

### 1. Pasang dependensi dan siapkan environment

Dari direktori proyek, jalankan:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

### 2. Buat database MySQL

Buat database kosong bernama `bolen_sansaisha` melalui phpMyAdmin, HeidiSQL, atau MySQL client. Contoh SQL:

```sql
CREATE DATABASE bolen_sansaisha
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

### 3. Atur koneksi database

Buka `.env` dan gunakan konfigurasi MySQL berikut. Sesuaikan nama pengguna dan kata sandi dengan konfigurasi MySQL lokal:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bolen_sansaisha
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Migrasikan database dan siapkan frontend

```powershell
php artisan migrate --seed
npm install
```

### 5. Jalankan aplikasi

```powershell
composer run dev
```

Perintah tersebut menjalankan proses pengembangan yang dikonfigurasi proyek. Untuk membuat bundle frontend produksi:

```powershell
npm run build
```

## Akun Pengembangan

Seeder menyediakan akun lokal berikut:

| Peran | Email | Kata sandi |
|---|---|---|
| Owner | `owner@bolensansaisha.com` | `password123` |
| Staff | `staff@bolensansaisha.com` | `password123` |

Akun dan kata sandi tersebut hanya untuk pengembangan lokal. Ganti kredensial sebelum aplikasi digunakan di lingkungan bersama atau produksi.

Seeder juga menambahkan lima varian Bolen beserta paket Satuan, Isi 5, Isi 6, Isi 8, dan Isi 10. Nilai HPP dan harga jual awal belum dikonfigurasi, sehingga Owner perlu mengaturnya sebelum transaksi penjualan.

## Pengujian dan Build

Jalankan pengujian backend dengan:

```powershell
php artisan test
```

Bangun aset frontend untuk produksi dengan:

```powershell
npm run build
```
