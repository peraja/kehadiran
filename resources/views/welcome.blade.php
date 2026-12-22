<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50 scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('img/logo.png') }}">

    <!-- Dynamic SEO & Open Graph Meta -->
    <x-seo-meta
        title="eRapat | Pemkab Sinjai"
        description="Jadwal rapat harian, presensi QR, notulen, dan verifikasi TTE Pemerintah Kabupaten Sinjai."
        robots="index, follow"
    />

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @php
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'GovernmentOrganization',
                    'name' => 'Pemerintah Kabupaten Sinjai',
                    'url' => url('/'),
                    'logo' => asset('img/logo.png'),
                ],
                [
                    '@type' => 'WebApplication',
                    'name' => 'eRapat Pemkab Sinjai',
                    'url' => url('/'),
                    'applicationCategory' => 'BusinessApplication',
                    'operatingSystem' => 'Web',
                    'inLanguage' => 'id',
                    'description' => 'Jadwal rapat harian, presensi QR, notulen, dan verifikasi TTE Pemerintah Kabupaten Sinjai.',
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
</head>

<body class="font-sans antialiased text-slate-900 min-h-[100dvh] flex flex-col justify-between relative selection:bg-primary-500 selection:text-white overflow-x-hidden">

    <!-- Ambient Background Pattern -->
    <div class="fixed inset-0 z-[-1] bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:24px_24px] opacity-70"></div>
    <div class="fixed top-0 inset-x-0 h-[650px] bg-gradient-to-b from-primary-50/70 via-sky-50/30 to-transparent -z-10"></div>
    <div class="fixed top-0 left-1/2 -translate-x-1/2 w-[700px] h-[420px] bg-primary-200/30 rounded-full blur-3xl pointer-events-none -z-10"></div>
    <div class="fixed bottom-0 right-0 w-[420px] h-[420px] bg-sky-100/40 rounded-full blur-3xl pointer-events-none -z-10"></div>

    <!-- Header / Nav -->
    <header class="w-full border-b border-slate-200/80 bg-white/80 backdrop-blur-md sticky top-0 z-50 shadow-sm safe-top safe-x">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-3 group">
                <img src="{{ asset('img/logo.png') }}" alt="Logo Pemkab Sinjai" width="44" height="44" fetchpriority="high" class="h-11 w-auto drop-shadow-sm transition-transform group-hover:scale-105">
                <div>
                    <span class="text-xl font-black text-slate-900 tracking-tight leading-tight block">e<span class="text-primary-600">Rapat</span></span>
                    <span class="block text-[10px] text-slate-500 font-bold mt-0.5 uppercase tracking-widest">Pemkab Sinjai</span>
                </div>
            </a>

            <div class="flex items-center gap-3">
                @auth
                <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 hover:bg-primary-700 active:scale-95 text-white rounded-xl font-bold text-sm transition-all shadow-sm gap-2">
                    <span>Dashboard</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
                @else
                <a href="{{ route('login') }}" wire:navigate class="inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 hover:bg-primary-700 active:scale-95 text-white rounded-xl font-bold text-sm transition-all shadow-sm gap-2">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span>Login</span>
                </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col items-center pt-10 sm:pt-16 md:pt-20 pb-16 sm:pb-24 px-4 sm:px-6 lg:px-8 relative z-10">

        <!-- Hero Container -->
        <div class="max-w-4xl w-full text-center relative z-10">
            <!-- Main Heading (Eyebrow Tag Style) -->
            <div class="mb-10 sm:mb-14">
                <span class="block text-xs sm:text-sm md:text-base font-extrabold uppercase tracking-[0.18em] text-primary-600 mb-2 sm:mb-3">
                    Pemerintah Kabupaten Sinjai
                </span>
                <h1 class="text-4xl sm:text-6xl md:text-7xl font-black text-slate-900 tracking-tight leading-[1.1]">
                    Portal Rapat Elektronik
                </h1>
            </div>

            <!-- Today's Meetings Section -->
            @if($todayMeetings->count() > 0)
            <div class="text-left bg-white/80 backdrop-blur-md rounded-3xl border border-slate-200 shadow-sm hover:shadow-md transition-all max-w-3xl mx-auto overflow-hidden">
                <!-- Header Widget -->
                <div class="p-5 sm:p-6 pb-4 border-b border-slate-100 flex items-center justify-between gap-3 bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-emerald-100 text-emerald-600 rounded-2xl flex items-center justify-center shrink-0 shadow-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="font-extrabold text-slate-900 text-base leading-tight">Rapat Hari Ini</h2>
                            <p class="text-xs font-medium text-slate-500 mt-0.5">{{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-white border border-slate-200 text-slate-700 rounded-full text-xs font-bold shadow-sm">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>{{ $todayMeetings->count() }} Rapat</span>
                    </span>
                </div>

                <!-- Body List -->
                <div class="divide-y divide-slate-100">
                    @foreach($todayMeetings as $m)
                    @php
                        $opdName = $m->opd?->name ?? $m->creator?->unit_name ?? 'Pemerintah Kabupaten Sinjai';
                    @endphp
                    <div class="p-5 sm:p-6 hover:bg-slate-50/80 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-4 group">
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <!-- Judul Agenda -->
                            <div class="font-extrabold text-slate-900 text-sm sm:text-base group-hover:text-primary-600 transition-colors leading-snug break-words">
                                {{ $m->title }}
                            </div>

                            <!-- Nama OPD -->
                            <div class="font-bold text-slate-700 text-xs break-words leading-relaxed">
                                {{ $opdName }}
                            </div>

                            <!-- Waktu & Lokasi -->
                            <div class="text-xs text-slate-500 font-medium flex flex-wrap items-center gap-x-2.5 gap-y-1 pt-0.5">
                                <span class="font-semibold text-slate-700">{{ $m->start_time ? $m->start_time->format('H:i') : '' }} - {{ $m->end_time ? $m->end_time->format('H:i') : 'Selesai' }} WITA</span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="break-words">{{ $m->location ?: 'Ruang Rapat' }}</span>
                            </div>
                        </div>

                        <!-- Status Badge -->
                        <div class="shrink-0 self-start sm:self-center">
                            <x-meeting-status-badge :meeting="$m" :with-document-status="false" />
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @else
            <div class="bg-white/80 backdrop-blur-md rounded-3xl border border-slate-200 shadow-sm max-w-xl mx-auto overflow-hidden p-6 sm:p-7 text-center">
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-slate-100 text-slate-600 border border-slate-200/70 rounded-full text-xs font-bold shadow-sm mb-3.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                    {{ \Carbon\Carbon::now()->locale('id')->translatedFormat('l, d F Y') }}
                </div>
                <div class="w-12 h-12 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center mx-auto mb-2.5 shadow-sm">
                    <svg aria-hidden="true" class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <h2 class="font-extrabold text-slate-900 text-base">
                    Tidak Ada Rapat Hari Ini
                </h2>
                @auth
                @unless(auth()->user()->hasRole('pimpinan'))
                <div class="mt-4">
                    <a href="{{ route('meetings.index') }}" wire:navigate class="inline-flex items-center justify-center px-4 py-2 bg-primary-600 hover:bg-primary-700 active:scale-95 text-white rounded-xl text-xs font-bold transition-all shadow-sm gap-1.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Buat Rapat</span>
                    </a>
                </div>
                @endunless
                @endauth
            </div>
            @endif
        </div>

        <!-- Features Showcase Section -->
        <section aria-labelledby="features-heading" class="mt-12 sm:mt-16 max-w-5xl w-full relative z-10">
            <h2 id="features-heading" class="sr-only">Fitur Utama</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
                <!-- 1. Presensi Digital -->
                <div class="bg-white/80 backdrop-blur-md rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm hover:shadow-md transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3 group-hover:scale-105 transition-transform shadow-sm">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                        </svg>
                    </div>
                    <h3 class="font-extrabold text-slate-900 text-sm mb-1 group-hover:text-emerald-700 transition-colors">
                        Presensi Digital
                    </h3>
                    <p class="text-xs text-slate-500 leading-relaxed font-medium">
                        Peserta memindai kode QR lalu menandatangani daftar hadir di layar.
                    </p>
                </div>

                <!-- 2. TTE BSrE -->
                <div class="bg-white/80 backdrop-blur-md rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm hover:shadow-md transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center mb-3 group-hover:scale-105 transition-transform shadow-sm">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <h3 class="font-extrabold text-slate-900 text-sm mb-1 group-hover:text-sky-700 transition-colors">
                        TTE BSrE - BSSN
                    </h3>
                    <p class="text-xs text-slate-500 leading-relaxed font-medium">
                        Pejabat mengesahkan notulen, presensi, dan dokumentasi dengan BSrE.
                    </p>
                </div>

                <!-- 3. Notulen AI -->
                <div class="bg-white/80 backdrop-blur-md rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm hover:shadow-md transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center mb-3 group-hover:scale-105 transition-transform shadow-sm">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z" />
                        </svg>
                    </div>
                    <h3 class="font-extrabold text-slate-900 text-sm mb-1 group-hover:text-slate-700 transition-colors">
                        Notulen AI
                    </h3>
                    <p class="text-xs text-slate-500 leading-relaxed font-medium">
                        Notulis merapikan catatan rapat menjadi format notulen dengan AI.
                    </p>
                </div>

                <!-- 4. Ekspor Dokumen -->
                <div class="bg-white/80 backdrop-blur-md rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-sm hover:shadow-md transition-all group">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-3 group-hover:scale-105 transition-transform shadow-sm">
                        <svg aria-hidden="true" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h3 class="font-extrabold text-slate-900 text-sm mb-1 group-hover:text-amber-700 transition-colors">
                        Ekspor Dokumen
                    </h3>
                    <p class="text-xs text-slate-500 leading-relaxed font-medium">
                        Unduh PDF notulen, daftar hadir, dan arsip foto.
                    </p>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="w-full border-t border-slate-200 bg-white pt-6 safe-bottom safe-x">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-center text-xs font-medium text-slate-500">
            <span>&copy; {{ date('Y') }} <strong class="text-slate-700 font-bold">Diskominfo-SP Sinjai</strong></span>
        </div>
    </footer>
</body>

</html>