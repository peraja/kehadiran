# DESIGN.md

## Arah Visual
Antarmuka administrasi pemerintahan dengan latar terang bersih, kartu bersudut membulat besar, bayangan lembut (`shadow-sm`), dan kontras teks tinggi.

## Token Warna (`tailwind.config.js`)
- **Primary**: skala `emerald` Tailwind (`#059669` / `primary-600` sebagai warna tema utama dan `theme-color`).
- **Netral**: skala `slate` Tailwind (`bg-slate-50` untuk latar halaman, `bg-white` untuk kartu, `border-slate-200` untuk pembatas, `text-slate-900` untuk judul, `text-slate-500` untuk teks sekunder).
- **Status**:
  - `success`: `emerald`
  - `danger`: `rose`
  - `warning`: `amber`
  - `info`: `sky`

## Tipografi
- Font utama: `Figtree` (dimuat dari Bunny Fonts dengan fallback sistem).
- Judul halaman tegas (`font-extrabold` / `font-black`, `tracking-tight`).
- Teks tubuh dan label ringkas (`text-sm`, `text-xs`), hindari teks di bawah `10px`.

## Layout & Breakpoint
- **Mobile (`< 640px`)**: navigasi drawer dengan tombol `aria-expanded`, target sentuh minimal `min-h-10` untuk tombol aksi utama dan kontrol penting, font input minimal `text-base` untuk mencegah zoom otomatis iOS.
- **Tablet Landscape (`1024px`, `lg:`)**: sidebar tetap `lg:w-72` (288px). Karena lebar area konten terbatas, grid padat (4–5 kolom, toolbar 12 kolom, galeri foto 4 kolom) memakai breakpoint `xl:`.
- **Viewport Tinggi**: gunakan `min-h-[100dvh]`, bukan `min-h-screen`.

## Komponen Reusable (`resources/views/components/`)
- Tombol: `primary-button`, `secondary-button` (cegah klik ganda dengan `wire:loading.attr="disabled"`).
- Form: `input-label`, `text-input`, `select`, `textarea`, `input-error` (`role="alert"`).
- Overlay & Umpan Balik: `modal` (`role="dialog"`, focus trap `x-teleport`, restore focus), `modal-footer`, `alert`, `dropdown`, `dropdown-link`, `auth-session-status`, `auto-logout`.
- Navigasi & Status: `meeting-layout`, `meeting-status-badge`, `user-role-badge`, `pagination`.
- Metadata: `seo-meta`.

## Aturan Aksesibilitas & Gerak
- Hormati `prefers-reduced-motion: reduce` (`resources/css/app.css`).
- Wajib `aria-label` pada tombol ikon dan `rel="noopener noreferrer"` pada tautan eksternal tab baru.
- Jangan pakai `maximum-scale=1` pada meta viewport.
- Gunakan kelas Tailwind CSS v3 (`shadow-sm`, `backdrop-blur-sm`), bukan utilitas v4.
