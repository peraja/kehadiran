# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users
- **Admin (`admin`)**: mengelola master OPD, sinkronisasi SIMPEG, pengguna, pengaturan sistem, dan log audit.
- **Admin OPD (`admin_opd`)**: mengelola pengaturan serta pejabat penandatangan di unit kerjanya.
- **Pimpinan (`pimpinan`)**: meninjau dan menandatangani dokumen rapat lewat BSrE.
- **Pegawai (`pegawai`)**: membuat rapat, mencatat notulen, mengunggah dokumentasi, dan mengisi presensi.
- **Peserta Publik**: mengisi presensi lewat QR, mengunggah dokumentasi lewat tautan bertoken, dan memverifikasi keaslian dokumen TTE.

## Product Purpose
eRapat menjalankan seluruh siklus rapat resmi Pemerintah Kabupaten Sinjai dalam satu portal: jadwal, presensi QR, dokumentasi foto, notulen, hingga pengesahan TTE BSrE dan verifikasi publik.

## Positioning
eRapat menghubungkan autentikasi serta struktur organisasi langsung ke API SIMPEG Sinjai, menandatangani notulen, presensi, dan dokumentasi melalui BSrE-BSSN, dan menyediakan verifikasi QR publik tanpa akun.

## Operating Context
- **Ponsel (mobile web/PWA)**: peserta memindai QR presensi di ruang rapat; pimpinan menandatangani dokumen TTE dari mana saja.
- **Laptop/desktop kantor**: admin OPD dan notulis mengelola jadwal, menyusun notulen, dan mengekspor PDF/ZIP.
- **Proyektor / layar ruang rapat**: penyelenggara menampilkan QR Code presensi saat rapat berlangsung.
- **Tablet landscape**: pimpinan atau panitia meninjau rapat di meja ruang rapat.

## Capabilities and Constraints
- **Stack**: Laravel 13, Livewire 3 / Volt, Tailwind CSS v3, Vite.
- **Integrasi**: API SIMPEG Sinjai (data pegawai, OPD, dan login ENIKDA), BSrE-BSSN untuk TTE PDF, serta Gemini AI untuk merapikan notulen.
- **Format & Bahasa**: antarmuka memakai Bahasa Indonesia lugas dan tanggal lokal (`->locale('id')->translatedFormat(...)`) dengan zona waktu WITA.
- **Keamanan**: akun non-admin tidak menyimpan kata sandi lokal (`password = null`); tautan upload dokumentasi publik memakai token acak per rapat; dokumen rapat terkunci setelah TTE dan memerlukan pembukaan revisi oleh penyelenggara atau admin; aktivitas penting tercatat pada log audit.
- **Cakupan tema**: mode terang saja (mode gelap belum ditetapkan).

## Brand Commitments
- **Nama produk**: eRapat Pemkab Sinjai (dikelola Diskominfo-SP Sinjai).
- **Aset resmi**: `public/img/logo.png` (logo dan ikon PWA), `public/img/meta.png` (pratinjau Open Graph 1640×924), `public/site.webmanifest`.

## Evidence on Hand
- Data operasional nyata: daftar OPD, pegawai, penandatangan, serta dokumen rapat resmi Pemkab Sinjai.
- Tidak ada testimoni eksternal, studi kasus, atau klaim SLA publik; jangan membuat angka atau kutipan fiktif.

## Product Principles
1. **Cepat di ponsel tanpa akun untuk peserta**: peserta eksternal dan pegawai bisa langsung mengisi presensi QR tanpa proses registrasi.
2. **Satu siklus resmi yang utuh**: jadwal, presensi, dokumentasi, notulen, dan TTE BSrE terikat pada satu rapat dengan jejak verifikasi QR.
3. **Bahasa lugas dan lokal**: pakai kalimat aktif Bahasa Indonesia dan format tanggal/jam WITA yang mudah dipindai.
4. **Keamanan pemerintahan bawaan**: autentikasi lewat SIMPEG, kunci dokumen pasca-TTE, token upload terbatas, dan log audit.

## Accessibility & Inclusion
- Patuhi standar WCAG 2.1 AA dasar (kontras cukup, navigasi keyboard dengan fokus jelas, label ARIA pada tombol ikon dan formulir, serta dukungan `prefers-reduced-motion`).
