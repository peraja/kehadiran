<?php

use Livewire\Volt\Component;
use App\Models\Meeting;
use App\Models\Opd;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;

new #[Layout('layouts.app')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $selected_opd_id = '';
    public string $typeFilter = '';
    public string $date_from = '';
    public string $date_to = '';

    public function mount(): void
    {
        $user = auth()->user();
        if (!$user || !$user->hasAnyActiveRole(['admin', 'admin_opd'])) {
            abort(403, 'Peran ini tidak bisa membuka Riwayat Rapat.');
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedOpdId(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->selected_opd_id = '';
        $this->typeFilter = '';
        $this->date_from = '';
        $this->date_to = '';
        $this->resetPage();
    }

    public function with(): array
    {
        $user = auth()->user();

        $query = Meeting::query()
            ->with(['opd', 'creator', 'attendances', 'photos', 'minutes'])
            ->where('status', 'completed')
            ->whereNotNull('minutes_signed_at')
            ->whereNotNull('attendance_signed_at')
            ->whereNotNull('photos_signed_at');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%')
                    ->orWhere('location', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->date_from) {
            $query->whereDate('date', '>=', $this->date_from);
        }

        if ($this->date_to) {
            $query->whereDate('date', '<=', $this->date_to);
        }

        if ($this->typeFilter) {
            $query->where('meeting_type', $this->typeFilter);
        }

        if ($user->hasActiveRole('admin')) {
            if ($this->selected_opd_id) {
                $query->where('opd_id', $this->selected_opd_id);
            }
        } elseif ($user->hasActiveRole('admin_opd')) {
            // Admin OPD melihat riwayat rapat di lingkungan unit kerjanya
            $query->where(function ($q) use ($user) {
                $q->whereHas('creator', function ($cq) use ($user) {
                    $cq->where('unit_name', $user->unit_name);
                })->orWhereHas('opd', function ($oq) use ($user) {
                    $oq->where('name', $user->unit_name);
                });
            });
        }

        $meetings = $query->orderBy('date', 'desc')
            ->orderBy('start_time', 'desc')
            ->paginate(10);

        $allOpds = $user->hasActiveRole('admin')
            ? Opd::where('is_active', true)->orderBy('name')->get()
            : collect();

        $totalCompletedSigned = (clone $query)->count();

        return [
            'meetings' => $meetings,
            'allOpds' => $allOpds,
            'totalCount' => $totalCompletedSigned,
        ];
    }
}; ?>

<div class="space-y-6 pb-10">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 sm:p-6 rounded-3xl border border-slate-200 shadow-sm relative overflow-hidden">
        <div class="absolute right-0 top-0 -mt-10 -mr-10 w-40 h-40 bg-gradient-to-br from-primary-50 to-primary-100 rounded-full blur-3xl pointer-events-none opacity-60"></div>
        <div class="relative z-10">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 mb-1">
                Riwayat Rapat
            </h1>
            <p class="text-sm font-medium text-slate-500">
                {{ auth()->user()->hasActiveRole('admin') ? 'Pemerintah Kabupaten Sinjai' : (auth()->user()->unit_name ?? 'Pemkab Sinjai') }}
            </p>
        </div>

        <div class="relative z-10 flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-slate-100 border border-slate-200 text-slate-700 rounded-xl text-xs font-bold">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>{{ $totalCount }} Rapat</span>
            </span>
        </div>
    </div>

    <!-- Main Table Container -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">

        <!-- Toolbar -->
        <div class="p-5 sm:p-6 border-b border-slate-100 bg-slate-50/50">
            @php
                $isAdmin = auth()->user()->hasActiveRole('admin');
                $hasActiveFilters = $selected_opd_id || $typeFilter || $date_from || $date_to;
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-center">
                <!-- Search Field -->
                <div class="relative sm:col-span-2 {{ $isAdmin ? 'lg:col-span-3' : ($hasActiveFilters ? 'lg:col-span-4' : 'lg:col-span-5') }} w-full">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text"
                        aria-label="Cari agenda atau lokasi rapat"
                        class="block w-full h-10 rounded-xl border border-slate-200 pl-9 pr-9 py-2 text-base sm:text-sm focus:border-primary-500 focus:ring-primary-500 shadow-sm transition-colors bg-white placeholder:text-slate-400"
                        placeholder="Cari agenda atau lokasi...">
                    @if($search)
                    <button type="button" wire:click="$set('search', '')" aria-label="Hapus pencarian" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-lg" title="Hapus pencarian">
                        <svg class="w-4 h-4 bg-slate-100 rounded-full p-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                    @endif
                </div>

                @if($isAdmin)
                <!-- OPD Dropdown -->
                <div class="relative sm:col-span-1 lg:col-span-3 w-full">
                    <x-select wire:model.live="selected_opd_id" aria-label="Filter OPD"
                        class="w-full h-10 rounded-xl border border-slate-200 bg-white pl-3 pr-8 py-2 text-base sm:text-sm font-semibold text-slate-700 focus:border-primary-500 focus:ring-primary-500 shadow-sm transition-colors cursor-pointer appearance-none truncate">
                        <option value="">Semua OPD</option>
                        @foreach($allOpds as $opd)
                        <option value="{{ $opd->id }}">{{ $opd->name }}</option>
                        @endforeach
                    </x-select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </div>
                @endif

                <!-- Jenis Rapat Dropdown -->
                <div class="sm:col-span-1 {{ $isAdmin ? ($hasActiveFilters ? 'lg:col-span-2' : 'lg:col-span-2') : 'lg:col-span-3' }} w-full">
                    <x-select wire:model.live="typeFilter" aria-label="Filter jenis rapat" class="h-10 py-2 text-base sm:text-sm font-semibold text-slate-700 border-slate-200 truncate">
                        <option value="">Semua Jenis</option>
                        @foreach(\App\Models\Meeting::TYPES as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </x-select>
                </div>

                <!-- Date Range Container -->
                <div class="{{ $isAdmin ? 'sm:col-span-2' : 'sm:col-span-1' }} {{ $isAdmin ? ($hasActiveFilters ? 'lg:col-span-3' : 'lg:col-span-4') : 'lg:col-span-4' }} grid grid-cols-1 sm:grid-cols-2 items-center bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden min-h-10 sm:h-10 divide-y sm:divide-y-0 sm:divide-x divide-slate-200 w-full">
                    <div class="flex items-center px-3 py-2 sm:px-2.5 sm:py-1 gap-2 sm:gap-1.5 min-w-0">
                        <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-400 shrink-0 w-12 sm:w-auto">Dari</span>
                        <input wire:model.live="date_from" type="date" aria-label="Tanggal mulai"
                            class="border-0 p-0 text-base sm:text-xs font-semibold text-slate-700 focus:ring-0 bg-transparent cursor-pointer w-full min-w-0" />
                    </div>
                    <div class="flex items-center px-3 py-2 sm:px-2.5 sm:py-1 gap-2 sm:gap-1.5 min-w-0">
                        <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-400 shrink-0 w-12 sm:w-auto">Sampai</span>
                        <input wire:model.live="date_to" type="date" aria-label="Tanggal selesai"
                            class="border-0 p-0 text-base sm:text-xs font-semibold text-slate-700 focus:ring-0 bg-transparent cursor-pointer w-full min-w-0" />
                    </div>
                </div>

                @if($hasActiveFilters)
                <!-- Reset Button -->
                <div class="sm:col-span-2 lg:col-span-1 flex items-center">
                    <button type="button" wire:click="resetFilters"
                        class="h-10 w-full inline-flex items-center justify-center gap-1.5 px-3 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 active:scale-95 transition-all border border-rose-200/80 shadow-sm cursor-pointer"
                        title="Reset semua filter">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Reset</span>
                    </button>
                </div>
                @endif
            </div>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto md:min-h-[400px] rounded-2xl">
            <table class="mobile-card-table w-full text-left border-collapse min-w-[720px]">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500">
                    <tr class="text-[11px] font-extrabold uppercase tracking-wider">
                        <th class="py-4 px-6 text-left">Agenda & Lokasi</th>
                        <th class="py-4 px-6 text-left">Tanggal & Waktu</th>
                        <th class="py-4 px-6 text-left">Penandatangan</th>
                        <th class="py-4 px-6 text-center">Download</th>
                    </tr>
                </thead>
                <tbody wire:loading.class="opacity-50" class="text-slate-700 text-sm divide-y divide-slate-100 transition-opacity duration-200">
                    @forelse($meetings as $meeting)
                    <tr class="hover:bg-slate-50/80 transition-colors group">
                        <!-- Agenda & Lokasi -->
                        <td data-primary class="py-4 px-6 text-left">
                            @if($meeting->meeting_type)
                            <div class="mb-1.5">
                                <x-meeting-type-badge :type="$meeting->meeting_type" />
                            </div>
                            @endif
                            <div class="font-extrabold text-slate-900 block text-sm sm:text-base leading-snug">
                                {{ $meeting->title }}
                            </div>

                            <div class="text-xs text-slate-500 font-medium mt-1">
                                <span class="break-words">{{ $meeting->location ?: 'Ruang Rapat' }}</span>
                            </div>

                            @if(auth()->user()->hasActiveRole('admin'))
                            @php
                                $opdName = $meeting->opd?->name ?? ($meeting->creator?->unit_name ?? 'Pemerintah Kabupaten Sinjai');
                                $creatorName = $meeting->creator?->name;
                            @endphp
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center text-[11px] font-bold text-slate-600 bg-slate-100 hover:bg-slate-200/80 transition-colors border border-slate-200/80 px-2 py-0.5 rounded-md max-w-full sm:max-w-md truncate cursor-default shadow-sm"
                                    title="{{ $opdName }}">
                                    <span class="truncate">{{ $opdName }}</span>
                                </span>
                                @if($creatorName)
                                <span class="inline-flex items-center text-[11px] font-medium text-slate-600 bg-slate-50 border border-slate-200/80 px-2 py-0.5 rounded-md max-w-full sm:max-w-[220px] truncate cursor-default shadow-sm"
                                    title="Dibuat oleh {{ $creatorName }}">
                                    <span class="text-slate-400 mr-1 font-normal">Oleh</span>
                                    <span class="truncate">{{ $creatorName }}</span>
                                </span>
                                @endif
                            </div>
                            @endif
                        </td>

                        <!-- Tanggal & Waktu -->
                        <td data-label="Tanggal" class="py-4 px-6 text-left whitespace-nowrap">
                            <div class="space-y-1.5 text-right md:text-left">
                                <div class="font-bold text-slate-700 text-sm">
                                    {{ $meeting->date->locale('id')->translatedFormat('d F Y') }}
                                </div>
                                <div class="text-xs text-slate-500 font-semibold flex items-center justify-end md:justify-start">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 font-mono">{{ $meeting->start_time ? $meeting->start_time->format('H:i') . ' - ' : '' }}{{ $meeting->end_time ? $meeting->end_time->format('H:i') : 'Selesai' }} WITA</span>
                                </div>
                            </div>
                        </td>

                        <!-- Penandatangan -->
                        <td data-label="Penandatangan" data-stack class="py-4 px-6 text-left md:whitespace-nowrap">
                            <div class="font-bold text-slate-800 text-xs sm:text-sm">
                                {{ $meeting->signer_name ?? ($meeting->signer?->name ?? '-') }}
                            </div>
                            <div class="text-[11px] text-slate-500 font-medium mt-0.5">
                                {{ $meeting->signer_title ?? ($meeting->signer?->title ?? 'Penandatangan') }}
                            </div>
                        </td>

                        <!-- Dokumen TTE -->
                        <td data-label="Download" data-actions="downloads" class="py-4 px-6 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                <!-- 1. Presensi -->
                                <a href="{{ route('meetings.export.attendance', ['meeting' => $meeting->id, 'action' => 'download']) }}" download
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 rounded-xl text-xs font-bold transition-all shadow-sm active:scale-95"
                                    title="Download Presensi">
                                    <svg class="w-3.5 h-3.5 text-sky-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                    <span>Presensi</span>
                                </a>

                                <!-- 2. Dokumentasi -->
                                <a href="{{ route('meetings.export.photos', ['meeting' => $meeting->id, 'action' => 'download']) }}" download
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-bold transition-all shadow-sm active:scale-95"
                                    title="Download Dokumentasi">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>Dokumentasi</span>
                                </a>

                                <!-- 3. Notulen -->
                                <a href="{{ route('meetings.export.minutes', ['meeting' => $meeting->id, 'action' => 'download']) }}" download
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 rounded-xl text-xs font-bold transition-all shadow-sm active:scale-95"
                                    title="Download Notulen">
                                    <svg class="w-3.5 h-3.5 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Notulen</span>
                                </a>

                                <!-- 4. Semua Berkas ZIP (Hanya jika semua dokumen sudah TTE) -->
                                @if($meeting->isFullySigned())
                                <a href="{{ route('meetings.export.bundle', ['meeting' => $meeting->id]) }}"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition-all shadow-sm active:scale-95"
                                    title="Download Semua Dokumen (.ZIP)">
                                    <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    <span>ZIP</span>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="py-16 px-6 text-center">
                            <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                                <div class="w-14 h-14 bg-slate-100 rounded-2xl flex items-center justify-center mb-3 text-slate-400">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                </div>
                                <h3 class="text-base font-extrabold text-slate-900">Tidak Ada Riwayat Rapat</h3>
                                @if($search || $selected_opd_id || $date_from || $date_to)
                                <button type="button" wire:click="resetFilters" class="mt-3 px-4 py-2 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                                    Reset Filter
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$meetings" />
    </div>
</div>
