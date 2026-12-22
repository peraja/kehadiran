# PRODUCT.md

## Ringkasan
eRapat mengelola jadwal rapat, presensi QR, dokumentasi foto, notulen, dan tanda tangan elektronik (TTE) BSrE untuk Pemerintah Kabupaten Sinjai.

## Pengguna Utama
- **Admin (`admin`)**: mengelola master OPD, sinkronisasi SIMPEG, pengguna, pengaturan sistem, dan log audit.
- **Admin OPD (`admin_opd`)**: mengelola pengaturan dan penandatangan pada unit kerjanya sendiri.
- **Pimpinan (`pimpinan`)**: meninjau dan menandatangani dokumen rapat secara elektronik melalui BSrE.
- **Pegawai (`pegawai`)**: membuat/mengelola rapat, mengisi notulen, mengunggah dokumentasi, dan melakukan presensi.
- **Peserta Publik**: melakukan presensi lewat tautan QR, mengunggah dokumentasi lewat token terbatas, dan memverifikasi keaslian dokumen TTE.

## Alur Inti
1. **Login SIMPEG**: autentikasi melalui gateway API SIMPEG dengan akun fallback lokal khusus administrator.
2. **Siklus Rapat**: penjadwalan, pembukaan presensi QR, pencatatan notulen (manual atau bantu AI Gemini), unggah dokumentasi, dan ekspor PDF/ZIP.
3. **Penandatanganan & Verifikasi TTE**: pengiriman dokumen notulen, presensi, dan dokumentasi ke BSrE untuk ditandatangani, lalu verifikasi publik via QR.

## Batasan Teknis & Keamanan
- Stack: Laravel 13, Livewire 3 / Volt, Tailwind CSS v3, Vite.
- Format tanggal pada UI selalu Bahasa Indonesia (`->locale('id')->translatedFormat(...)`).
- Akun non-admin tidak menyimpan kata sandi lokal (`password = null`).
