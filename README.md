# Sistem Manajemen Bolen Sansaisha

Aplikasi internal untuk mencatat penjualan Bolen Sansaisha, mengelola pesanan dan pembayaran, serta memantau jadwal penyerahan. Aplikasi memiliki dua peran: Owner dan Staff.

## Fitur

- **POS dan Pre-Order:** catat transaksi langsung atau pesanan dengan tanggal penyerahan.
- **Katalog dan harga manual:** kelola lima varian Bolen, paket Satuan/Isi 5/Isi 6/Isi 8/Isi 10, serta harga jual per varian dan ukuran. Owner juga mengatur satu harga manual untuk paket campuran.
- **Paket campuran:** susun pilihan rasa dan validasi agar jumlah isi sama persis dengan ukuran paket.
- **Pelanggan dan penyerahan:** kelola data pelanggan, alamat, status pesanan, dan status penyerahan.
- **Kalender dan dashboard:** pantau jadwal, pesanan terlambat, dan pesanan yang siap diserahkan.
- **Pembayaran:** catat DP, pelunasan, dan refund dengan metode tunai, transfer, QRIS, atau lainnya. Struk tersedia per pesanan.
- **Laporan Owner:** lihat omzet berdasarkan pesanan yang telah diserahkan serta penerimaan dan refund berdasarkan tanggal transaksi.
- **Ekspor transaksi:** Owner dan Staff dapat mengunduh laporan Excel, PDF, atau CSV berdasarkan rentang tanggal transaksi, termasuk rincian item dan pembayaran. Filter ini memakai tanggal transaksi, bukan tanggal penyerahan.
- **Akses berdasarkan peran:** Owner mengelola katalog, harga, laporan, dan akun Staff. Owner dan Staff dapat menangani pesanan dan transaksi sesuai aksesnya.

Harga varian dan harga paket mix belum diisi oleh seeder. Owner perlu mengaturnya sebelum produk dapat digunakan dalam transaksi. Harga pesanan disimpan saat transaksi dibuat agar perubahan harga katalog tidak mengubah pesanan sebelumnya.

Proyek ini tidak mencakup modul HPP, stok, pengeluaran, notifikasi operasional, atau daftar piutang.

## Teknologi

| Area | Teknologi |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Frontend | Vue 3, TypeScript, Inertia.js 3 |
| Styling dan bundling | Tailwind CSS 4, Vite 8 |
| Ekspor laporan | Laravel Excel 4, Laravel DomPDF 3 |
| Database | MySQL |

## Persyaratan

- PHP 8.3+ dan ekstensi yang dibutuhkan Laravel
- Ekstensi PHP GD untuk instalasi pustaka ekspor Excel
- Composer
- Node.js dan npm
- MySQL

Contoh perintah menggunakan Windows PowerShell. Pastikan ekstensi GD aktif pada PHP CLI dan web server sebelum memasang dependensi. Gunakan `php --ini` untuk menemukan `php.ini` yang aktif; bila GD belum aktif, tambahkan atau aktifkan `extension=gd`, lalu mulai ulang Laragon dan terminal. Pastikan layanan MySQL berjalan dan kredensial di `.env` sesuai dengan lingkungan lokal.

## Menjalankan Secara Lokal

1. Pasang dependensi dan siapkan file environment:

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   npm install
   ```

2. Siapkan database MySQL dan konfigurasikan `.env`:

   Buat database kosong, misalnya:

   ```sql
   CREATE DATABASE bolen_sansaisha
       CHARACTER SET utf8mb4
       COLLATE utf8mb4_unicode_ci;
   ```

   Lalu atur nilai berikut di `.env`. Sesuaikan username dan password dengan konfigurasi MySQL lokal:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=bolen_sansaisha
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. Jalankan migrasi dan seeder:

   ```powershell
   php artisan migrate --seed
   ```

   **Peringatan untuk database yang sudah berisi data:** migrasi penyesuaian PRD menghapus tabel pengeluaran dan notifikasi operasional, serta kolom HPP beserta datanya. Buat backup database sebelum migrasi. Rollback migrasi tidak dapat memulihkan data yang sudah dihapus.

4. Jalankan aplikasi:

   ```powershell
   composer run dev
   ```

   Untuk membuat aset frontend produksi:

   ```powershell
   npm run build
   ```

## Akun Seeder

Seeder membuat akun lokal berikut:

| Peran | Email | Kata sandi |
|---|---|---|
| Owner | `owner@bolensansaisha.com` | `password123` |
| Staff | `staff@bolensansaisha.com` | `password123` |

Akun tersebut hanya untuk pengembangan. Ganti atau nonaktifkan sebelum aplikasi dipakai di lingkungan bersama maupun produksi.

## Pengujian

Jalankan tes backend:

```powershell
php artisan test
```

Periksa tipe TypeScript dan Vue:

```powershell
npx vue-tsc --noEmit
```
