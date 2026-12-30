<?php

use App\Models\AuditLog;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component {
    use WithPagination;

    public string $search = '';
    public string $actionFilter = '';
    public string $date_from = '';
    public string $date_to = '';

    public function mount(): void
    {
        if (!auth()->user()->hasActiveRole('admin')) {
            abort(403, 'Akses khusus Super Admin.');
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingActionFilter(): void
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
        $this->reset(['search', 'actionFilter', 'date_from', 'date_to']);
        $this->resetPage();
    }

    public function with(): array
    {
        $query = AuditLog::query()->orderByDesc('created_at');

        if (!empty($this->search)) {
            $search = trim($this->search);
            $query->where(function ($q) use ($search) {
                $q->where('user_name', 'like', "%{$search}%")
                    ->orWhere('user_nip', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        if (!empty($this->actionFilter)) {
            if ($this->actionFilter === 'auth') {
                $query->whereIn('action', ['login', 'logout']);
            } elseif ($this->actionFilter === 'meeting') {
                $query->whereIn('action', ['create_meeting', 'delete_meeting']);
            } elseif ($this->actionFilter === 'tte') {
                $query->where('action', 'sign_tte');
            } elseif ($this->actionFilter === 'user') {
                $query->whereIn('action', ['create_user', 'update_user', 'delete_user']);
            } else {
                $query->where('action', $this->actionFilter);
            }
        }

        if (!empty($this->date_from)) {
            $query->whereDate('created_at', '>=', $this->date_from);
        }

        if (!empty($this->date_to)) {
            $query->whereDate('created_at', '<=', $this->date_to);
        }

        $logs = $query->paginate(15);

        $countRow = AuditLog::selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN action IN ('login', 'logout') THEN 1 ELSE 0 END) as auth,
            SUM(CASE WHEN action IN ('create_meeting', 'delete_meeting') THEN 1 ELSE 0 END) as meeting,
            SUM(CASE WHEN action = 'sign_tte' THEN 1 ELSE 0 END) as tte,
            SUM(CASE WHEN action IN ('create_user', 'update_user', 'delete_user') THEN 1 ELSE 0 END) as user_mgmt
        ")->first();

        $counts = [
            'total' => (int) ($countRow->total ?? 0),
            'auth' => (int) ($countRow->auth ?? 0),
            'meeting' => (int) ($countRow->meeting ?? 0),
            'tte' => (int) ($countRow->tte ?? 0),
            'user' => (int) ($countRow->user_mgmt ?? 0),
        ];

        return [
            'logs' => $logs,
            'counts' => $counts,
        ];
    }
}; ?>

<div class="space-y-6 pb-10">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 sm:p-6 rounded-3xl border border-slate-200 shadow-sm relative overflow-hidden">
        <div class="absolute right-0 top-0 -mt-10 -mr-10 w-40 h-40 bg-gradient-to-br from-primary-50 to-primary-100 rounded-full blur-3xl pointer-events-none opacity-60"></div>
        <div class="relative z-10">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 mb-1">
                Audit Log
            </h1>
            <p class="text-sm font-medium text-slate-500">
                Pemerintah Kabupaten Sinjai
            </p>
        </div>
        <div class="relative z-10 flex items-center gap-2">
            <x-user-role-badge role="admin" />
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session()->has('message'))
    <x-alert type="success">
        {{ session('message') }}
    </x-alert>
    @endif

    <!-- Main Table Container -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <!-- Toolbar (Top Pills + Filter Bar) -->
        <div class="p-4 sm:p-6 border-b border-slate-100 bg-slate-50/50 space-y-4">
            <!-- Filter Pills (Grid) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-2 w-full" x-data="{ currentFilter: @entangle('actionFilter').live }">
                <button type="button" @click="currentFilter = ''"
                    :class="currentFilter === '' ? 'bg-slate-900 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900'"
                    class="inline-flex items-center justify-center gap-1.5 h-10 px-3 sm:px-4 rounded-xl text-sm font-bold transition-all cursor-pointer">
                    Semua
                    <span :class="currentFilter === '' ? 'bg-slate-800 text-slate-300' : 'bg-slate-100 text-slate-600'" class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-xs font-bold">{{ $counts['total'] }}</span>
                </button>
                <button type="button" @click="currentFilter = 'auth'"
                    :class="currentFilter === 'auth' ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700'"
                    class="inline-flex items-center justify-center gap-1.5 h-10 px-3 sm:px-4 rounded-xl text-sm font-bold transition-all cursor-pointer">
                    <span :class="currentFilter === 'auth' ? 'bg-emerald-200' : 'bg-emerald-500'" class="w-1.5 h-1.5 rounded-full"></span>
                    Otentikasi
                    <span :class="currentFilter === 'auth' ? 'bg-emerald-700 text-emerald-100' : 'bg-emerald-100 text-emerald-700'" class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-xs font-bold">{{ $counts['auth'] }}</span>
                </button>
                <button type="button" @click="currentFilter = 'meeting'"
                    :class="currentFilter === 'meeting' ? 'bg-primary-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700'"
                    class="inline-flex items-center justify-center gap-1.5 h-10 px-3 sm:px-4 rounded-xl text-sm font-bold transition-all cursor-pointer">
                    <span :class="currentFilter === 'meeting' ? 'bg-primary-200' : 'bg-primary-500'" class="w-1.5 h-1.5 rounded-full"></span>
                    Rapat
                    <span :class="currentFilter === 'meeting' ? 'bg-primary-700 text-primary-100' : 'bg-primary-100 text-primary-700'" class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-xs font-bold">{{ $counts['meeting'] }}</span>
                </button>
                <button type="button" @click="currentFilter = 'tte'"
                    :class="currentFilter === 'tte' ? 'bg-sky-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-sky-300 hover:bg-sky-50 hover:text-sky-700'"
                    class="inline-flex items-center justify-center gap-1.5 h-10 px-3 sm:px-4 rounded-xl text-sm font-bold transition-all cursor-pointer">
                    <span :class="currentFilter === 'tte' ? 'bg-sky-200' : 'bg-sky-500'" class="w-1.5 h-1.5 rounded-full"></span>
                    TTE
                    <span :class="currentFilter === 'tte' ? 'bg-sky-700 text-sky-100' : 'bg-sky-100 text-sky-700'" class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-xs font-bold">{{ $counts['tte'] }}</span>
                </button>
                <button type="button" @click="currentFilter = 'user'"
                    :class="currentFilter === 'user' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700'"
                    class="inline-flex items-center justify-center gap-1.5 h-10 px-3 sm:px-4 rounded-xl text-sm font-bold transition-all cursor-pointer">
                    <span :class="currentFilter === 'user' ? 'bg-amber-200' : 'bg-amber-500'" class="w-1.5 h-1.5 rounded-full"></span>
                    Pengguna
                    <span :class="currentFilter === 'user' ? 'bg-amber-700 text-amber-100' : 'bg-amber-100 text-amber-700'" class="inline-flex items-center justify-center px-2 py-0.5 rounded-full text-xs font-bold">{{ $counts['user'] }}</span>
                </button>
            </div>

            <!-- Search Field & Date Range -->
            @php $hasActiveFilters = $actionFilter || $date_from || $date_to; @endphp
            <div class="flex flex-col xl:flex-row xl:items-center gap-2.5">
                <!-- Search Input -->
                <div class="relative w-full xl:flex-1 min-w-0">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text"
                        aria-label="Cari nama, NIP, atau aktivitas"
                        class="block w-full h-10 rounded-xl border border-slate-200 pl-9 pr-9 py-2 text-base sm:text-sm focus:border-primary-500 focus:ring-primary-500 shadow-sm transition-colors bg-white placeholder:text-slate-400"
                        placeholder="Cari nama, NIP, atau aktivitas...">
                    @if($search)
                    <button type="button" wire:click="$set('search', '')" aria-label="Hapus pencarian" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-lg" title="Hapus pencarian">
                        <svg class="w-4 h-4 bg-slate-100 rounded-full p-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                    @endif
                </div>

                <!-- Date Range Container -->
                <div class="w-full xl:w-[340px] shrink-0 grid grid-cols-1 sm:grid-cols-2 items-center bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden min-h-10 sm:h-10 divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
                    <div class="flex items-center px-3 py-2 sm:px-2.5 sm:py-1 gap-2 sm:gap-1.5 min-w-0">
                        <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 shrink-0 w-12 sm:w-auto">Dari</span>
                        <input wire:model.live="date_from" type="date" aria-label="Tanggal mulai"
                            class="border-0 p-0 text-base sm:text-xs font-semibold text-slate-700 focus:ring-0 bg-transparent cursor-pointer w-full min-w-0" />
                    </div>
                    <div class="flex items-center px-3 py-2 sm:px-2.5 sm:py-1 gap-2 sm:gap-1.5 min-w-0">
                        <span class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-slate-500 shrink-0 w-12 sm:w-auto">Sampai</span>
                        <input wire:model.live="date_to" type="date" aria-label="Tanggal selesai"
                            class="border-0 p-0 text-base sm:text-xs font-semibold text-slate-700 focus:ring-0 bg-transparent cursor-pointer w-full min-w-0" />
                    </div>
                </div>

                @if($hasActiveFilters)
                <!-- Reset Button -->
                <button type="button" wire:click="resetFilters"
                    class="h-10 w-full xl:w-auto shrink-0 inline-flex items-center justify-center gap-1.5 px-4 rounded-xl text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 active:scale-95 transition-all border border-rose-200/80 shadow-sm cursor-pointer whitespace-nowrap focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
                    title="Reset semua filter">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span>Reset</span>
                </button>
                @endif
            </div>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto md:min-h-[400px] rounded-2xl">
            <table class="mobile-card-table w-full text-left border-collapse min-w-[760px]">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500">
                    <tr class="text-[11px] font-extrabold uppercase tracking-wider">
                        <th class="py-4 px-6 text-left whitespace-nowrap w-48">Tanggal & Waktu</th>
                        <th class="py-4 px-6 text-left w-56">Nama & NIP</th>
                        <th class="py-4 px-6 text-center w-32">Aksi</th>
                        <th class="py-4 px-6 text-left">Keterangan</th>
                        <th class="py-4 px-6 text-right w-36">Alamat IP</th>
                    </tr>
                </thead>
                <tbody wire:loading.class="opacity-50" class="divide-y divide-slate-100 text-sm bg-white transition-opacity duration-200">
                    @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/80 transition-colors group">
                        <!-- Waktu -->
                        <td data-label="Waktu" class="py-4 px-6 text-left whitespace-nowrap">
                            <div class="space-y-0.5 text-right md:text-left">
                                <div class="text-sm font-extrabold text-slate-900">
                                    {{ $log->created_at->locale('id')->translatedFormat('d M Y, H:i') }} WITA
                                </div>
                                <div class="text-xs text-slate-400 font-medium">
                                    {{ $log->created_at->diffForHumans() }}
                                </div>
                            </div>
                        </td>

                        <!-- Nama & NIP -->
                        <td data-primary class="py-4 px-6 text-left">
                            <div class="font-extrabold text-slate-900 group-hover:text-primary-600 transition-colors block break-words md:truncate text-sm leading-tight" title="{{ $log->user_name }}">
                                {{ $log->user_name ?: 'Sistem/Tamu' }}
                            </div>
                            <div class="text-xs text-slate-500 font-medium font-mono mt-1">
                                {{ $log->user_nip ? 'NIP. ' . $log->user_nip : '-' }}
                            </div>
                        </td>

                        <!-- Aksi -->
                        @php
                            $badgeClass = match ($log->action_tone) {
                                'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'danger' => 'bg-rose-50 text-rose-700 border-rose-200',
                                'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'info' => 'bg-sky-50 text-sky-700 border-sky-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <td data-label="Aksi" class="py-4 px-6 text-center whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold border shadow-sm {{ $badgeClass }}">
                                {{ $log->action_label }}
                            </span>
                        </td>

                        <!-- Keterangan -->
                        <td data-label="Keterangan" data-stack class="py-4 px-6 text-left">
                            <div class="text-sm font-semibold text-slate-800 leading-relaxed break-words" title="{{ $log->description }}">
                                {{ $log->description }}
                            </div>
                        </td>

                        <!-- Alamat IP -->
                        <td data-label="Alamat IP" class="py-4 px-6 text-right whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                {{ $log->ip_address ?: '-' }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-16 px-6 text-center">
                            <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                                <div class="w-14 h-14 bg-slate-100 rounded-2xl flex items-center justify-center mb-3 text-slate-400">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                </div>
                                @php $isFiltered = $search || $actionFilter || $date_from || $date_to; @endphp
                                <h3 class="text-base font-extrabold text-slate-900">{{ $isFiltered ? 'Tidak Ada Aktivitas yang Cocok' : 'Tidak Ada Riwayat Aktivitas' }}</h3>
                                @if($isFiltered)
                                <button type="button" wire:click="resetFilters" class="mt-3 min-h-10 sm:min-h-0 px-4 py-2 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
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

        <x-pagination :paginator="$logs" />
    </div>
</div>
