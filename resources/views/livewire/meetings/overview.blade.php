<?php

use Livewire\Volt\Component;
use App\Models\Meeting;
use App\Services\BsreEsignService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;

new #[Layout('layouts.app')] class extends Component {
    public Meeting $meeting;
    public bool $canEdit = false;
    public ?string $successMessage = null;
    public int $alertKey = 0;

    // Single Document TTE BSrE State
    public bool $showSignModal = false;
    public string $signType = 'minutes'; // 'minutes' | 'attendance' | 'photos'
    public string $passphrase = '';
    public string $errorMessage = '';

    public function mount(Meeting $meeting)
    {
        $this->meeting = $meeting;

        $user = auth()->user();
        $isAttendee = $meeting->attendances()->where('user_id', $user->id)->exists();

        if ($user->hasActiveRole('pimpinan')) {
            $isSigner = ($meeting->status === 'completed' && $meeting->isSigner($user));
            if (!$isSigner && !$isAttendee) {
                abort(403, 'Akses khusus penandatangan (rapat selesai) atau peserta.');
            }
            $this->canEdit = false;
        } elseif ($user->hasActiveRole('admin')) {
            $this->canEdit = true;
        } elseif ($user->hasActiveRole('admin_opd')) {
            $isOpdMeeting = ($user->unit_name === $meeting->opd?->name || $user->unit_name === $meeting->creator?->unit_name);
            if (!$isOpdMeeting && !$isAttendee) {
                abort(403, 'Akses tidak diizinkan.');
            }
            $this->canEdit = $isOpdMeeting;
        } else {
            $isCreator = ($meeting->created_by === $user->id);
            if (!$isCreator && !$isAttendee) {
                abort(403, 'Akses khusus pembuat atau peserta rapat.');
            }
            $this->canEdit = $isCreator;
        }
    }

    #[On('meeting-updated')]
    public function refreshMeeting(): void
    {
        $this->meeting->refresh();
    }

    public function unlockForRevision(string $type): void
    {
        $user = auth()->user();

        if (!$this->canEdit || $user->hasActiveRole('pimpinan')) {
            abort(403, 'Hanya penyelenggara atau admin yang bisa membuka kunci.');
        }

        switch ($type) {
            case 'attendance':
            case 'presensi':
                if ($this->meeting->attendance_signed_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->meeting->attendance_signed_path)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($this->meeting->attendance_signed_path);
                }
                $this->meeting->update([
                    'attendance_signed_at' => null,
                    'attendance_signed_by' => null,
                    'attendance_signed_path' => null,
                ]);
                $msg = 'Kunci presensi dibuka untuk revisi.';
                break;

            case 'photos':
            case 'dokumentasi':
                if ($this->meeting->photos_signed_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->meeting->photos_signed_path)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($this->meeting->photos_signed_path);
                }
                $this->meeting->update([
                    'photos_signed_at' => null,
                    'photos_signed_by' => null,
                    'photos_signed_path' => null,
                ]);
                $msg = 'Kunci dokumentasi dibuka untuk revisi.';
                break;

            case 'minutes':
            case 'notulen':
            default:
                if ($this->meeting->minutes_signed_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->meeting->minutes_signed_path)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($this->meeting->minutes_signed_path);
                }
                $this->meeting->update([
                    'minutes_signed_at' => null,
                    'minutes_signed_by' => null,
                    'minutes_signed_path' => null,
                ]);
                $msg = 'Kunci notulen dibuka untuk revisi.';
                break;
        }

        $this->meeting->refresh();
        $this->alertKey = hrtime(true);
        $this->successMessage = $msg;
        session()->flash('message', $msg);
        $this->dispatch('meeting-updated');
    }

    public function openSingleSignModal(string $type): void
    {
        $this->signType = $type;
        $this->passphrase = '';
        $this->errorMessage = '';
        $this->resetErrorBag();
        $this->showSignModal = true;
        $this->dispatch('open-modal', 'sign-single-modal');
    }

    public function closeSignModal(): void
    {
        $this->showSignModal = false;
        $this->passphrase = '';
        $this->errorMessage = '';
        $this->resetErrorBag();
        $this->dispatch('close-modal', 'sign-single-modal');
    }

    public function executeSign(BsreEsignService $esignService): void
    {
        if (!auth()->user()->hasActiveRole('pimpinan') || !$this->meeting->isSigner(auth()->user())) {
            $this->errorMessage = 'Anda bukan penandatangan rapat ini.';
            $this->passphrase = '';
            return;
        }

        if (empty(auth()->user()->nik)) {
            $this->errorMessage = 'Hubungi Admin OPD untuk mendaftarkan NIK.';
            return;
        }

        $this->errorMessage = '';
        $this->resetErrorBag();
        $this->validate([
            'passphrase' => 'required|string',
        ], [
            'passphrase.required' => 'Isi passphrase.',
        ]);

        try {
            $result = $esignService->signDocument($this->meeting, auth()->user(), $this->signType, $this->passphrase);

            if ($result['success']) {
                $this->meeting->refresh();
                $this->closeSignModal();
                $this->alertKey = hrtime(true);
                $this->successMessage = $result['message'];
                session()->flash('message', $result['message']);
                $this->dispatch('meeting-updated');
            } else {
                $this->errorMessage = $result['message'];
                $this->passphrase = '';
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('TTE Single Error: ' . $e->getMessage());
            $this->errorMessage = 'Gagal memproses TTE. Coba lagi sebentar.';
            $this->passphrase = '';
        }
    }

    public function with(): array
    {
        $this->meeting->loadCount(['attendances', 'photos']);

        return [
            'attendancesCount' => $this->meeting->attendances_count,
            'photosCount' => $this->meeting->photos_count,
        ];
    }
}; ?>

<x-meeting-layout :meeting="$meeting" activeTab="overview" :attendances-count="$attendancesCount" :photos-count="$photosCount">
    @if($successMessage || session()->has('message'))
    <x-alert type="success" class="mb-5" :wire:key="'overview-alert-'.$alertKey">
        {{ $successMessage ?? session('message') }}
    </x-alert>
    @endif

    <div class="space-y-8">
        @if(auth()->user()->hasActiveRole('pimpinan'))
        <!-- Section: Dokumen Rapat (Khusus Role Pimpinan) -->
        <div class="space-y-4">
            <div class="flex items-center gap-2.5 pb-2">
                <h3 class="text-lg font-extrabold text-slate-900 tracking-tight">Dokumen Rapat</h3>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="divide-y divide-slate-100 text-sm">
                    <!-- 1. Presensi -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between py-4 sm:py-4.5 px-4 sm:px-6 gap-3 sm:gap-6 hover:bg-slate-50/50 transition-colors">
                        <div class="text-slate-900 font-extrabold text-sm sm:text-base shrink-0">
                            Presensi
                        </div>
                        <div class="grid grid-cols-2 sm:flex items-center gap-2.5 sm:gap-3 w-full sm:w-auto shrink-0">
                            @if($meeting->hasDocumentContent('attendance'))
                                @if($meeting->attendance_signed_at)
                                <a href="{{ route('meetings.export.attendance', $meeting->id) }}" download class="only:col-span-2 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 active:scale-95 text-emerald-800 border border-emerald-300 hover:border-emerald-400 rounded-xl text-sm font-bold transition-all shadow-sm cursor-pointer" title="Unduh Dokumen Presensi TTE">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    <span>Download PDF</span>
                                </a>
                                @else
                                <a href="{{ route('meetings.export.attendance', $meeting->id) }}" target="_blank" rel="noopener noreferrer" class="only:col-span-2 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 active:scale-95 text-slate-700 border border-slate-300 hover:border-slate-400 rounded-xl text-sm font-bold transition-all shadow-sm cursor-pointer" title="Lihat Pratinjau Presensi">
                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Lihat PDF</span>
                                </a>
                                @endif

                                @if(!$meeting->attendance_signed_at && $meeting->status === 'completed' && $meeting->isSigner(auth()->user()))
                                <button type="button" wire:click="openSingleSignModal('attendance')" class="only:col-span-2 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 active:scale-95 text-white rounded-xl text-sm font-bold transition-all shadow-sm cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                    <span>TTE Presensi</span>
                                </button>
                                @endif
                            @else
                                <span class="col-span-2 text-xs text-slate-400 font-medium italic">Presensi kosong</span>
                            @endif
                        </div>
                    </div>

                    <!-- 2. Dokumentasi -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between py-4 sm:py-4.5 px-4 sm:px-6 gap-3 sm:gap-6 hover:bg-slate-50/50 transition-colors">
                        <div class="text-slate-900 font-extrabold text-sm sm:text-base shrink-0">
                            Dokumentasi
                        </div>
                        <div class="grid grid-cols-2 sm:flex items-center gap-2.5 sm:gap-3 w-full sm:w-auto shrink-0">
                            @if($meeting->hasDocumentContent('photos'))
                                @if($meeting->photos_signed_at)
                                <a href="{{ route('meetings.export.photos', $meeting->id) }}" download class="only:col-span-2 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 active:scale-95 text-emerald-800 border border-emerald-300 hover:border-emerald-400 rounded-xl text-sm font-bold transition-all shadow-sm cursor-pointer" title="Unduh Dokumen Dokumentasi TTE">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    <span>Download PDF</span>
                                </a>
                                @else
                                <a href="{{ route('meetings.export.photos', $meeting->id) }}" target="_blank" rel="noopener noreferrer" class="only:col-span-2 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 active:scale-95 text-slate-700 border border-slate-300 hover:border-slate-400 rounded-xl text-sm font-bold transition-all shadow-sm cursor-pointer" title="Lihat Pratinjau Dokumentasi">
                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Lihat PDF</span>
                                </a>
                                @endif

                                @if(!$meeting->photos_signed_at && $meeting->status === 'completed' && $meeting->isSigner(auth()->user()))
                                <button type="button" wire:click="openSingleSignModal('photos')" class="only:col-span-2 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 active:scale-95 text-white rounded-xl text-sm font-bold transition-all shadow-sm cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                    <span>TTE Dokumentasi</span>
                                </button>
                                @endif
                            @else
                                <span class="col-span-2 text-xs text-slate-400 font-medium italic">Dokumentasi kosong</span>
                            @endif
                        </div>
                    </div>

                    <!-- 3. Notulen -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between py-4 sm:py-4.5 px-4 sm:px-6 gap-3 sm:gap-6 hover:bg-slate-50/50 transition-colors">
                        <div class="text-slate-900 font-extrabold text-sm sm:text-base shrink-0">
                            Notulen
                        </div>
                        <div class="grid grid-cols-2 sm:flex items-center gap-2.5 sm:gap-3 w-full sm:w-auto shrink-0">
                            @if($meeting->hasDocumentContent('minutes'))
                                @if($meeting->minutes_signed_at)
                                <a href="{{ route('meetings.export.minutes', $meeting->id) }}" download class="only:col-span-2 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 active:scale-95 text-emerald-800 border border-emerald-300 hover:border-emerald-400 rounded-xl text-sm font-bold transition-all shadow-sm cursor-pointer" title="Unduh Dokumen Notulen TTE">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    <span>Download PDF</span>
                                </a>
                                @else
                                <a href="{{ route('meetings.export.minutes', $meeting->id) }}" target="_blank" rel="noopener noreferrer" class="only:col-span-2 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 active:scale-95 text-slate-700 border border-slate-300 hover:border-slate-400 rounded-xl text-sm font-bold transition-all shadow-sm cursor-pointer" title="Lihat Pratinjau Notulen">
                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Lihat PDF</span>
                                </a>
                                @endif

                                @if(!$meeting->minutes_signed_at && $meeting->status === 'completed' && $meeting->isSigner(auth()->user()))
                                <button type="button" wire:click="openSingleSignModal('minutes')" class="only:col-span-2 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 active:scale-95 text-white rounded-xl text-sm font-bold transition-all shadow-sm cursor-pointer">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                    </svg>
                                    <span>TTE Notulen</span>
                                </button>
                                @endif
                            @else
                                <span class="col-span-2 text-xs text-slate-400 font-medium italic">Notulen kosong</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        <!-- Details Table Container -->
        <div class="space-y-4">
            <div class="flex items-center gap-2.5 pb-2">
                <h3 class="text-lg font-extrabold text-slate-900 tracking-tight">Informasi Rapat</h3>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="divide-y divide-slate-100 text-sm">
                    <!-- Agenda -->
                    <div class="flex flex-col sm:flex-row sm:items-start py-4 px-4 sm:px-6 gap-2 sm:gap-6 hover:bg-slate-50/50 transition-colors">
                        <div class="sm:w-1/4 text-slate-500 font-bold text-sm shrink-0 pt-0.5">
                            Agenda
                        </div>
                        <div class="sm:w-3/4 text-slate-900 font-extrabold text-base leading-relaxed break-words">{{ trim($meeting->title) }}</div>
                    </div>

                    @if($meeting->meeting_type)
                    <!-- Jenis Rapat -->
                    <div class="flex flex-col sm:flex-row sm:items-center py-4 px-4 sm:px-6 gap-2 sm:gap-6 hover:bg-slate-50/50 transition-colors">
                        <div class="sm:w-1/4 text-slate-500 font-bold text-sm shrink-0">
                            Jenis Rapat
                        </div>
                        <div class="sm:w-3/4">
                            <x-meeting-type-badge :type="$meeting->meeting_type" />
                        </div>
                    </div>
                    @endif

                    <!-- Tanggal & Waktu -->
                    <div class="flex flex-col sm:flex-row sm:items-center py-4 px-4 sm:px-6 gap-2 sm:gap-6 hover:bg-slate-50/50 transition-colors">
                        <div class="sm:w-1/4 text-slate-500 font-bold text-sm shrink-0">
                            Tanggal & Waktu
                        </div>
                        <div class="sm:w-3/4 flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-slate-900">{{ $meeting->date ? $meeting->date->locale('id')->translatedFormat('l, d F Y') : '-' }}</span>
                            <span class="text-slate-300">•</span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 font-mono">{{ $meeting->start_time ? $meeting->start_time->format('H:i') : '' }} - {{ $meeting->end_time ? $meeting->end_time->format('H:i') : 'Selesai' }} WITA</span>
                        </div>
                    </div>

                    <!-- Lokasi -->
                    <div class="flex flex-col sm:flex-row sm:items-center py-4 px-4 sm:px-6 gap-2 sm:gap-6 hover:bg-slate-50/50 transition-colors">
                        <div class="sm:w-1/4 text-slate-500 font-bold text-sm shrink-0">
                            Lokasi
                        </div>
                        <div class="sm:w-3/4 text-slate-800 font-semibold text-sm">{{ trim($meeting->location ?? '-') }}</div>
                    </div>

                    <!-- Penandatangan Dokumen -->
                    @if($meeting->signer_name || $meeting->signer_title)
                    <div class="flex flex-col sm:flex-row sm:items-center py-4 px-4 sm:px-6 gap-2 sm:gap-6 hover:bg-slate-50/50 transition-colors">
                        <div class="sm:w-1/4 text-slate-500 font-bold text-sm shrink-0">
                            Penandatangan
                        </div>
                        <div class="sm:w-3/4">
                            <div class="text-slate-900 font-bold text-sm">{{ trim($meeting->signer_name ?: '-') }}</div>
                            <div class="text-slate-500 font-medium text-xs mt-0.5">{{ trim($meeting->signer_title ?: 'Kepala OPD') }}</div>
                        </div>
                    </div>
                    @endif

                    <!-- Dibuat Oleh -->
                    <div class="flex flex-col sm:flex-row sm:items-center py-4 px-4 sm:px-6 gap-2 sm:gap-6 hover:bg-slate-50/50 transition-colors">
                        <div class="sm:w-1/4 text-slate-500 font-bold text-sm shrink-0">
                            Dibuat Oleh
                        </div>
                        <div class="sm:w-3/4">
                            <div class="text-slate-900 font-bold text-sm">{{ trim($meeting->creator->name ?? 'Administrator') }}</div>
                            <div class="text-slate-500 font-medium text-xs mt-0.5">{{ trim($meeting->creator->unit_name ?? 'Pemerintah Kabupaten Sinjai') }}</div>
                        </div>
                    </div>

                    <!-- Waktu Dibuat -->
                    <div class="flex flex-col sm:flex-row sm:items-center py-4 px-4 sm:px-6 gap-2 sm:gap-6 hover:bg-slate-50/50 transition-colors">
                        <div class="sm:w-1/4 text-slate-500 font-bold text-sm shrink-0">
                            Waktu Dibuat
                        </div>
                        <div class="sm:w-3/4 text-slate-700 font-semibold text-sm">{{ $meeting->created_at ? $meeting->created_at->locale('id')->translatedFormat('d F Y, H:i') . ' WITA' : '-' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(auth()->user()->hasActiveRole('pimpinan'))
    <!-- Modal Konfirmasi TTE Satuan BSrE -->
    <x-modal name="sign-single-modal" maxWidth="lg" :show="$showSignModal">
        <div class="p-6 sm:p-8">
            <div class="flex justify-between items-center pb-4 mb-5 border-b border-slate-100">
                <h2 class="text-xl font-extrabold text-slate-900">
                    Tanda Tangan Elektronik
                </h2>
                <button type="button" x-on:click="$dispatch('close')" wire:click="closeSignModal" aria-label="Tutup" class="p-2 bg-slate-50 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            @if($errorMessage)
            <div class="mb-5 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 flex items-start justify-between gap-2.5">
                <div class="flex items-start gap-2.5 flex-1 min-w-0">
                    <svg class="w-4 h-4 text-rose-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="flex-1 leading-relaxed break-words">{{ $errorMessage }}</span>
                </div>
                <button type="button" wire:click="$set('errorMessage', '')" aria-label="Tutup pesan galat" class="text-rose-400 hover:text-rose-600 cursor-pointer shrink-0 ml-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 rounded-lg">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            @endif

            @php
                $docLabels = [
                    'minutes' => 'Notulen Rapat',
                    'attendance' => 'Presensi Rapat',
                    'photos' => 'Dokumentasi Rapat',
                ];
                $activeDocLabel = $docLabels[$signType] ?? 'Dokumen Rapat';
            @endphp

            @if(empty(auth()->user()->nik))
            <div class="text-center py-4">
                <div class="w-14 h-14 bg-rose-50 text-rose-500 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-rose-100">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h3 class="text-base font-extrabold text-slate-900 mb-1.5">NIK Belum Terdaftar</h3>
                <p class="text-xs text-slate-500 max-w-xs mx-auto leading-relaxed mb-6">
                    Hubungi <strong>Admin OPD</strong> untuk mendaftarkan NIK.
                </p>
                <div class="flex items-center justify-center">
                    <button type="button" x-on:click="$dispatch('close')" wire:click="closeSignModal" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 font-bold text-xs rounded-xl transition-all cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
            @else
            <form wire:submit="executeSign" class="space-y-5">
                <div class="p-4 bg-slate-50 border border-slate-200/80 rounded-2xl space-y-2.5 text-sm">
                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="text-slate-500 font-medium">Dokumen</span>
                        <span class="font-extrabold text-slate-900 text-right">{{ $activeDocLabel }}</span>
                    </div>
                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="text-slate-500 font-medium">Penandatangan</span>
                        <span class="font-bold text-slate-900 text-right">{{ auth()->user()->name }}</span>
                    </div>
                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="text-slate-500 font-medium">NIK</span>
                        <span class="font-mono font-bold text-slate-800 text-right">{{ auth()->user()->nik }}</span>
                    </div>
                </div>

                <x-passphrase-field id="passphrase_single" />

                <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <x-secondary-button x-on:click="$dispatch('close')" wire:click="closeSignModal" class="w-full sm:w-auto">
                        Batal
                    </x-secondary-button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="executeSign" class="w-full sm:w-auto inline-flex items-center justify-center px-5 py-2.5 bg-primary-600 hover:bg-primary-700 active:scale-95 text-white text-sm font-bold rounded-xl shadow-sm transition-all gap-2">
                        <svg wire:loading.remove wire:target="executeSign" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                        </svg>
                        <svg wire:loading wire:target="executeSign" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span>Tandatangani</span>
                    </button>
                </div>
            </form>
            @endif
        </div>
    </x-modal>
    @endif
</x-meeting-layout>