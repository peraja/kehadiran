# eRapat Pemerintah Kabupaten Sinjai

Pemerintah Kabupaten Sinjai mengelola rapat lewat aplikasi Laravel ini. Pengguna menjadwalkan agenda, mencatat hadir lewat kode QR, menyusun notulen dengan Gemini AI, lalu mengesahkan PDF dengan tanda tangan elektronik BSrE.

## Fitur Utama

- Pengguna login lewat SIMPEG sesuai peran Super Admin, Admin OPD, Pimpinan, dan Pegawai.
- Admin menjadwalkan agenda, mendelegasikan OPD pelaksana, dan menunjuk pejabat penandatangan.
- Peserta mengisi presensi melalui kode QR, NIP, dan kanvas tanda tangan digital.
- Notulis merapikan notulen dengan Google Gemini AI lalu mengekspor PDF untuk TTE BSrE.

## Prasyarat Sistem

- PHP 8.3 atau lebih baru
- Composer 2
- Node.js 20 atau lebih baru dan npm
- MySQL 8.0, MariaDB 10.6, atau SQLite

## Langkah Instalasi

```bash
composer setup
php artisan storage:link
php artisan migrate --seed
```

## Perintah Operasional Utama

```bash
# Jalankan server Laravel dan Vite
composer dev

# Jalankan pengujian PHPUnit
composer test

# Build aset produksi
npm run build
```
