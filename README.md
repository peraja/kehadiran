# eRapat Pemerintah Kabupaten Sinjai

Sistem administrasi rapat terpadu Pemerintah Kabupaten Sinjai berbasis Laravel untuk penjadwalan agenda, presensi QR, pembuatan notulen otomatis dengan Gemini AI, dan tanda tangan elektronik BSrE.

## Fitur Utama

- Login terintegrasi SIMPEG dengan multiperan untuk Super Admin, Admin OPD, Pimpinan, dan Pegawai
- Penjadwalan agenda rapat, delegasi OPD pelaksana, dan penunjukan pejabat penandatangan
- Presensi mandiri melalui pemindaian kode QR, input NIP, dan tanda tangan kanvas digital
- Pembuatan notulen otomatis dengan Google Gemini AI, ekspor PDF kedinasan, dan TTE BSrE

## Prasyarat Sistem

- PHP 8.3 atau lebih baru
- Composer 2
- Node.js 20 atau lebih baru dan npm
- MySQL 8.0 atau MariaDB 10.6 atau SQLite

## Langkah Instalasi

```bash
composer setup
php artisan storage:link
php artisan migrate --seed
```

## Perintah Operasional Utama

```bash
# Jalankan server pengembangan lokal dan Vite secara bersamaan
composer dev

# Jalankan pengujian otomatis
composer test

# Kompilasi aset produksi
npm run build
```
