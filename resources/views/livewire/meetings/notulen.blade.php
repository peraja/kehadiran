<?php

use Livewire\Volt\Component;
use App\Models\Meeting;
use App\Models\MeetingMinute;
use App\Services\BsreEsignService;
use App\Services\GeminiAiService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;

new #[Layout('layouts.app')] class extends Component {
    public Meeting $meeting;
    public ?MeetingMinute $minutes = null;

    public $content = '';
    public $canEdit = false;
    public $lastSaved = null;
    public ?string $successMessage = null;
    public int $alertKey = 0;

    // State TTE BSrE
    public bool $showSignModal = false;
    public string $passphrase = '';
    public string $errorMessage = '';

    // State AI Notulen Modal
    public string $aiResult = '';
    public string $aiErrorMessage = '';
    public string $aiModel = '';

    public function mount(Meeting $meeting)
    {
        $this->meeting = $meeting;
        $this->minutes = $meeting->minutes;
        $this->aiModel = app(GeminiAiService::class)->getModel();

        $user = auth()->user();
        $isAttendee = $meeting->attendances()->where('user_id', $user->id)->exists();

        if ($user->hasActiveRole('pimpinan')) {
            $isSigner = ($meeting->status === 'completed' && $meeting->isSigner($user));
            if (!$isSigner && !$isAttendee) {
                abort(403, 'Anda hanya dapat mengakses notulen rapat yang Anda tanda tangani atau rapat yang Anda hadiri.');
            }
            if ($isSigner) {
                return $this->redirect(route('meetings.overview', $meeting->id), navigate: true);
            }
        } elseif ($user->hasActiveRole('admin')) {
            // Super Admin can access
        } elseif ($user->hasActiveRole('admin_opd')) {
            $isOpdMeeting = ($user->unit_name === $meeting->opd?->name || $user->unit_name === $meeting->creator?->unit_name);
            if (!$isOpdMeeting && !$isAttendee) {
                abort(403, 'Akses tidak diizinkan.');
            }
        } else {
            $isCreator = ($meeting->created_by === $user->id);
            if (!$isCreator && !$isAttendee) {
                abort(403, 'Anda hanya dapat mengakses notulen rapat yang Anda buat sendiri atau rapat yang Anda hadiri.');
            }
        }

        if ($user->hasActiveRole('pimpinan')) {
            $this->canEdit = false;
        } elseif ($user->hasActiveRole('admin')) {
            $this->canEdit = true;
        } elseif ($user->hasActiveRole('admin_opd')) {
            $this->canEdit = $user->unit_name === $meeting->opd?->name || $user->unit_name === $meeting->creator?->unit_name;
        } else {
            // Pegawai biasa: hanya bisa mengelola rapat yang dibuat sendiri
            $this->canEdit = $meeting->created_by === $user->id;
        }

        if ($this->minutes) {
            $this->content = $this->minutes->content ?? '';
            $this->lastSaved = $this->minutes->updated_at ? $this->minutes->updated_at->format('H:i') . ' WITA' : null;
        }
    }

    #[On('meeting-updated')]
    public function refreshMeeting(): void
    {
        $this->meeting->refresh();
        $this->minutes = $this->meeting->minutes()->first();
        if ($this->minutes) {
            $this->content = $this->minutes->content ?? '';
            $this->lastSaved = $this->minutes->updated_at ? $this->minutes->updated_at->format('H:i') . ' WITA' : null;
        }
    }

    public function notifyEmptyContent(): void
    {
        $this->addError('content', 'Tulis catatan rapat dulu sebelum memakai Notulen AI.');
    }

    public function processAi(GeminiAiService $aiService): void
    {
        if (!$this->canEdit || auth()->user()->hasActiveRole('pimpinan') || $this->meeting->minutes_signed_at) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $this->resetErrorBag('content');
        $this->aiErrorMessage = '';
        $this->aiResult = '';
        $this->aiModel = $aiService->getModel();

        if (!$aiService->isConfigured()) {
            $this->aiErrorMessage = 'API Key Gemini belum dikonfigurasi.';
            $this->dispatch('ai-done');
            return;
        }

        $rawText = trim((string) $this->content);

        if (empty($rawText) || mb_strlen($rawText) < 5) {
            $this->aiErrorMessage = 'Editor notulen kosong. Tulis catatan rapat dulu.';
            $this->dispatch('ai-done');
            return;
        }

        $this->meeting->refresh();
        $response = $aiService->generateMinutesFromText($this->meeting, $rawText);

        if ($response['success']) {
            $this->aiResult = $response['content'];
            $this->aiModel = $response['model'] ?? $this->aiModel;
        } else {
            $this->aiErrorMessage = $response['message'];
        }

        $this->dispatch('ai-done');
    }

    public function closeAiModal(): void
    {
        $this->aiErrorMessage = '';
        $this->aiResult = '';
        $this->dispatch('close-modal', 'ai-minutes-modal');
    }

    public function applyAiMinutes(): void
    {
        if (!$this->canEdit || auth()->user()->hasActiveRole('pimpinan') || $this->meeting->minutes_signed_at) {
            abort(403, 'Akses tidak diizinkan.');
        }

        if (empty(trim($this->aiResult))) {
            return;
        }

        $this->content = $this->aiResult;

        $this->minutes = $this->meeting->minutes()->updateOrCreate(
            ['meeting_id' => $this->meeting->id],
            [
                'content' => $this->content,
                'ai_generated' => true,
            ]
        );

        $this->lastSaved = now()->format('H:i') . ' WITA';
        $this->meeting->unsetRelation('minutes');
        $this->meeting->refresh();
        $this->dispatch('meeting-updated');
        $this->dispatch('close-modal', 'ai-minutes-modal');
        $this->alertKey = hrtime(true);
        $this->successMessage = 'Notulen AI berhasil diterapkan.';
        session()->flash('message', 'Notulen AI berhasil diterapkan.');
    }

    public function openSignModal()
    {
        $this->passphrase = '';
        $this->errorMessage = '';
        $this->resetErrorBag();
        $this->showSignModal = true;
        $this->dispatch('open-modal', 'sign-minutes-modal');
    }

    public function closeSignModal()
    {
        $this->showSignModal = false;
        $this->passphrase = '';
        $this->errorMessage = '';
        $this->resetErrorBag();
        $this->dispatch('close-modal', 'sign-minutes-modal');
    }

    public function executeSign(BsreEsignService $esignService)
    {
        if (!auth()->user()->hasActiveRole('pimpinan') || !$this->meeting->isSigner(auth()->user())) {
            $this->errorMessage = 'Anda bukan pejabat penandatangan yang ditunjuk untuk rapat ini.';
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
            'passphrase.required' => 'Passphrase wajib diisi.',
        ]);

        try {
            $result = $esignService->signDocument($this->meeting, auth()->user(), 'minutes', $this->passphrase);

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
            \Illuminate\Support\Facades\Log::error('TTE Minutes Error: ' . $e->getMessage());
            $this->errorMessage = 'TTE gagal diproses. Coba lagi sebentar.';
            $this->passphrase = '';
        }
    }

    public function unlockForRevision(): void
    {
        $user = auth()->user();

        // Hanya admin, admin_opd, atau pegawai penyelenggara yang boleh membuka kunci
        // Pimpinan tidak boleh unlock — mereka hanya bertugas TTE ulang setelah revisi
        if (!$this->canEdit || $user->hasActiveRole('pimpinan')) {
            abort(403, 'Akses tidak diizinkan. Pembukaan kunci hanya dapat dilakukan oleh penyelenggara atau admin.');
        }

        if ($this->meeting->minutes_signed_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->meeting->minutes_signed_path)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($this->meeting->minutes_signed_path);
        }

        $this->meeting->update([
            'minutes_signed_at' => null,
            'minutes_signed_by' => null,
            'minutes_signed_path' => null,
        ]);

        \App\Services\AuditLogger::log('unlock_tte', "Buka revisi Notulen: {$this->meeting->title}", $user);

        $this->meeting->refresh();
        $this->alertKey = hrtime(true);
        $this->successMessage = 'Kunci notulen dibuka untuk revisi.';
        session()->flash('message', 'Kunci notulen dibuka untuk revisi.');
        $this->dispatch('meeting-updated');
    }

    public function saveMinutes()
    {
        if (!$this->canEdit || auth()->user()->hasActiveRole('pimpinan') || $this->meeting->minutes_signed_at) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $this->validate([
            'content' => 'nullable|string',
        ]);

        $this->minutes = $this->meeting->minutes()->updateOrCreate(
            ['meeting_id' => $this->meeting->id],
            ['content' => $this->content]
        );

        $this->lastSaved = now()->format('H:i') . ' WITA';
        $this->meeting->unsetRelation('minutes');
        $this->meeting->refresh();
        $this->dispatch('meeting-updated');
        $this->alertKey = hrtime(true);
        $this->successMessage = 'Notulen berhasil disimpan.';
        session()->flash('message', 'Notulen berhasil disimpan.');
    }

    public function with(): array
    {
        return [
            'minutes' => $this->minutes,
        ];
    }
}; ?>

<x-meeting-layout :meeting="$meeting" activeTab="notulen">
    @if ($successMessage || session()->has('message'))
    <x-alert type="success" class="mb-5" :wire:key="'notulen-alert-'.$alertKey">
        {{ $successMessage ?? session('message') }}
    </x-alert>
    @endif

    <div class="space-y-6">
        <!-- Header Toolbar Notulen -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <h3 class="text-lg font-extrabold text-slate-900 tracking-tight">Notulen Rapat</h3>
            </div>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 sm:gap-3 w-full sm:w-auto self-start sm:self-auto">
                @if($canEdit && !$meeting->minutes_signed_at)
                <!-- Tombol Notulen AI (Validasi Input Sebelum Buka Modal) -->
                <button type="button"
                    x-data=""
                    x-on:click.prevent="
                        let val = (document.getElementById('content')?.value || '').trim();
                        if (val.length < 5) {
                            $wire.notifyEmptyContent();
                            document.getElementById('content')?.focus();
                        } else {
                            $dispatch('open-modal', 'ai-minutes-modal');
                            $wire.processAi().finally(() => {
                                $dispatch('ai-done');
                            });
                        }
                    "
                    class="only:col-span-2 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-purple-50 hover:bg-purple-100 active:scale-95 text-purple-700 border border-purple-200/80 rounded-xl font-bold text-xs sm:text-sm transition-all shadow-sm cursor-pointer">
                    <svg class="w-4 h-4 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                    <span>Notulen AI</span>
                </button>
                @endif

                @if(auth()->user()->hasActiveRole('pimpinan') && !$meeting->minutes_signed_at && $meeting->status === 'completed' && $minutes && !empty($minutes->content))
                <button type="button" wire:click="openSignModal" class="only:col-span-2 w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 active:scale-95 text-white rounded-xl font-bold text-xs sm:text-sm shadow-sm transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                    <span>TTE Dokumen</span>
                </button>
                @endif

                @if($meeting->status === 'completed' && $minutes && !empty($minutes->content))
                    @if($meeting->minutes_signed_at)
                    <a href="{{ route('meetings.export.minutes', $meeting->id) }}" download class="only:col-span-2 w-full sm:w-auto inline-flex justify-center items-center px-4 py-2.5 bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 hover:border-emerald-400 active:scale-95 text-emerald-800 rounded-xl font-bold text-xs sm:text-sm transition-all shadow-sm gap-2" title="Unduh Dokumen Notulen TTE">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        <span>Download PDF</span>
                    </a>
                    @else
                    <a href="{{ route('meetings.export.minutes', $meeting->id) }}" target="_blank" rel="noopener noreferrer" class="only:col-span-2 w-full sm:w-auto inline-flex justify-center items-center px-4 py-2.5 bg-white hover:bg-slate-50 border border-slate-300 hover:border-slate-400 active:scale-95 text-slate-700 rounded-xl font-bold text-xs sm:text-sm transition-all shadow-sm gap-2" title="Lihat Pratinjau Notulen">
                        <svg class="w-4 h-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Lihat PDF</span>
                    </a>
                    @endif
                @endif
            </div>
        </div>

        @if($meeting->minutes_signed_at)
        <!-- Locked Banner (TTE Signed) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 sm:p-4 bg-amber-50 border border-amber-200 rounded-2xl text-xs text-amber-800 font-medium">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
                <span class="font-semibold text-amber-900">Notulen dikunci karena sudah TTE.</span>
            </div>
            @if($canEdit)
            <button wire:click="unlockForRevision"
                wire:confirm="Buka kunci notulen untuk revisi? Dokumen perlu ditandatangani ulang setelahnya."
                class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 sm:py-2 bg-amber-600 hover:bg-amber-700 active:scale-95 text-white rounded-xl text-xs font-bold transition-all shadow-sm shrink-0 cursor-pointer">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                </svg>
                <span>Buka Revisi</span>
            </button>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
            <div class="text-sm text-slate-800 leading-relaxed whitespace-pre-wrap">{{ trim($content) }}</div>
        </div>

        @elseif($canEdit)
        <!-- Editor Mode (Penyelenggara / Admin - Belum TTE) -->
        <form wire:submit="saveMinutes" @keydown.window.prevent.ctrl.s="$wire.saveMinutes()" @keydown.window.prevent.cmd.s="$wire.saveMinutes()" class="space-y-4">
            <div class="relative">
                <textarea wire:model="content" id="content" rows="18"
                    class="block w-full p-4 sm:p-5 rounded-2xl border border-slate-300 font-normal leading-relaxed text-slate-800 text-sm shadow-sm transition-colors duration-150 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 focus:outline-none resize-y min-h-[380px] bg-white"
                    placeholder="1. Pembukaan&#10;&#10;2. Pembahasan&#10;&#10;3. Kesimpulan&#10;&#10;(Uraikan catatan rapat dan klik Notulen AI untuk merapikan)"></textarea>
            </div>
            @error('content') <span class="text-xs text-rose-600 mt-1 block font-medium">{{ $message }}</span> @enderror

            <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3 pt-1">
                <div class="text-xs font-semibold text-slate-400">
                    @if($lastSaved)
                    <span>Terakhir disimpan: {{ $lastSaved }}</span>
                    @endif
                </div>

                <button type="submit" wire:loading.attr="disabled" wire:target="saveMinutes" class="w-full sm:w-auto inline-flex justify-center items-center px-6 py-3 sm:py-2.5 bg-primary-600 hover:bg-primary-700 active:scale-95 text-white rounded-xl font-bold text-sm transition-all shadow-sm gap-2 cursor-pointer">
                    <svg wire:loading.remove wire:target="saveMinutes" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                    </svg>
                    <svg wire:loading wire:target="saveMinutes" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Simpan Notulen</span>
                </button>
            </div>
        </form>
        @else
        <!-- Read-Only Mode (Pegawai / Non-Penyelenggara) -->
        @if(!empty($content))
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
            <div class="text-sm text-slate-800 leading-relaxed whitespace-pre-wrap">{{ trim($content) }}</div>
        </div>
        @else
        <div class="py-14 px-6 text-center flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50/50">
            <div class="w-12 h-12 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center mb-2.5">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            </div>
            <p class="text-sm font-extrabold text-slate-800">Notulen Belum Diisi</p>
        </div>
        @endif
        @endif
    </div>

    <!-- Modal Hasil AI Notulen -->
    <x-modal name="ai-minutes-modal" maxWidth="3xl">
        <div x-data="{ isProcessing: true }"
             x-on:open-modal.window="if ($event.detail === 'ai-minutes-modal' || $event.detail?.name === 'ai-minutes-modal' || (Array.isArray($event.detail) && $event.detail[0] === 'ai-minutes-modal')) isProcessing = true"
             x-on:ai-done.window="isProcessing = false"
             class="p-6 space-y-4">
            <!-- Header Modal -->
            <div class="flex justify-between items-center pb-3 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-900">
                    Notulen AI
                </h2>
                <button type="button" x-on:click="$dispatch('close-modal', 'ai-minutes-modal')" wire:click="closeAiModal" aria-label="Tutup" class="p-2.5 sm:p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition-colors cursor-pointer" title="Tutup">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Loading State Saat AI Memproses -->
            <div x-show="isProcessing" class="py-20 flex flex-col items-center justify-center text-center space-y-3.5 w-full">
                <svg class="animate-spin w-10 h-10 text-primary-600 mx-auto" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <div class="space-y-1">
                    <p class="text-sm font-bold text-slate-800">Merapikan notulen</p>
                    <p class="text-xs text-slate-500 font-mono">{{ $aiModel ?: app(\App\Services\GeminiAiService::class)->getModel() }}</p>
                </div>
            </div>

            <!-- Content Area Saat Selesai Loading -->
            <div x-show="!isProcessing" class="space-y-4">
                @if($aiErrorMessage)
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-sm font-semibold text-rose-700 flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-rose-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="flex-1 leading-relaxed">{{ $aiErrorMessage }}</span>
                </div>

                <div class="flex justify-end pt-3 border-t border-slate-100">
                    <button type="button" x-on:click="$dispatch('close-modal', 'ai-minutes-modal')" wire:click="closeAiModal" class="w-full sm:w-auto px-5 py-2.5 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 font-bold text-xs rounded-xl transition-all cursor-pointer text-center">
                        Tutup
                    </button>
                </div>
                @endif

                @if($aiResult)
                <div class="p-4 sm:p-5 bg-slate-50 border border-slate-200 rounded-2xl max-h-[55vh] sm:max-h-[420px] overflow-y-auto text-xs sm:text-sm text-slate-800 leading-relaxed whitespace-pre-wrap font-sans select-text">{{ trim($aiResult) }}</div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-3 border-t border-slate-100">
                    <button type="button" x-on:click="$dispatch('close-modal', 'ai-minutes-modal')" wire:click="closeAiModal" class="w-full sm:w-auto px-4 py-2.5 bg-white hover:bg-slate-50 active:scale-95 text-slate-700 border border-slate-300 rounded-xl text-xs font-bold transition-all shadow-sm cursor-pointer text-center">
                        Batal
                    </button>
                    <button type="button" 
                            x-on:click="$dispatch('close-modal', 'ai-minutes-modal')"
                            wire:click="applyAiMinutes"
                            wire:loading.attr="disabled"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-5 py-2.5 bg-primary-600 hover:bg-primary-700 active:scale-95 text-white rounded-xl text-xs font-bold transition-all shadow-sm cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Terapkan</span>
                    </button>
                </div>
                @endif
            </div>
        </div>
    </x-modal>

    <!-- Modal Konfirmasi TTE BSrE -->
    <x-modal name="sign-minutes-modal" maxWidth="lg" :show="$showSignModal">
        <div class="p-6 sm:p-8">
            <div class="flex justify-between items-center pb-4 mb-5 border-b border-slate-100">
                <h2 class="text-xl font-extrabold text-slate-900">
                    Tanda Tangan Elektronik
                </h2>
                <button type="button" x-on:click="$dispatch('close')" wire:click="closeSignModal" aria-label="Tutup" class="p-2 bg-slate-50 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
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
                <button type="button" wire:click="$set('errorMessage', '')" class="text-rose-400 hover:text-rose-600 cursor-pointer shrink-0 ml-1">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            @endif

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
                        <span class="font-extrabold text-slate-900 text-right">Notulen Rapat</span>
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

                <div x-data="{ showPassphrase: false }">
                    <label for="passphrase_minutes" class="block text-sm font-bold text-slate-700 mb-1">Passphrase</label>
                    <div class="relative">
                        <x-text-input wire:model="passphrase"
                            id="passphrase_minutes"
                            x-bind:type="showPassphrase ? 'text' : 'password'"
                            class="w-full text-base sm:text-sm py-2.5 pl-3.5 pr-10 bg-white border border-slate-300 rounded-xl text-slate-900 focus:ring-primary-500 focus:border-primary-500 shadow-sm transition-colors"
                            placeholder="Masukkan passphrase"
                            required
                            autofocus />
                        <button type="button"
                            @click="showPassphrase = !showPassphrase"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 rounded-lg cursor-pointer"
                            :aria-label="showPassphrase ? 'Sembunyikan passphrase' : 'Lihat passphrase'"
                            :aria-pressed="showPassphrase.toString()"
                            :title="showPassphrase ? 'Sembunyikan Passphrase' : 'Lihat Passphrase'">
                            <svg aria-hidden="true" x-show="showPassphrase" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                            </svg>
                            <svg aria-hidden="true" x-show="!showPassphrase" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                    @error('passphrase') <span class="text-xs text-rose-600 mt-1 block font-medium">{{ $message }}</span> @enderror
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 pt-3 border-t border-slate-100">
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
</x-meeting-layout>