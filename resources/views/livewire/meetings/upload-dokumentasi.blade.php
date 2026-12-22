<?php

use App\Models\Meeting;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.guest')] class extends Component
{
    use WithFileUploads;

    private const MAX_PHOTOS_PER_MEETING = 20;

    private const MAX_FILES_PER_BATCH = 5;

    private const MAX_IMAGE_DIMENSION = 6000;

    public Meeting $meeting;

    public string $token = '';

    public $photos = [];

    public int $uploadKey = 1;

    public string $status = 'ready'; // ready, success, not_available

    public string $message = '';

    public int $uploadedCount = 0;

    public function mount(Meeting $meeting, string $token): void
    {
        $this->meeting = $meeting;
        $this->token = $token;

        $this->ensureValidToken();
        $this->refreshAvailability();
    }

    protected function ensureValidToken(): void
    {
        $expected = (string) ($this->meeting->documentation_token ?? '');

        if ($expected === '' || ! hash_equals($expected, $this->token)) {
            abort(403, 'Tautan upload dokumentasi tidak valid atau sudah diperbarui.');
        }
    }

    protected function refreshAvailability(): void
    {
        $this->meeting->refresh();

        if (! empty($this->meeting->photos_signed_at)) {
            $this->status = 'not_available';
            $this->message = 'Dokumentasi sudah TTE';

            return;
        }

        if (! in_array($this->meeting->status, ['ongoing', 'completed'], true)) {
            $this->status = 'not_available';
            $this->message = $this->meeting->status === 'scheduled'
                ? 'Upload belum dibuka'
                : 'Upload tidak tersedia';

            return;
        }

        if ($this->meeting->photos()->count() >= self::MAX_PHOTOS_PER_MEETING) {
            $this->status = 'not_available';
            $this->message = 'Kuota '.self::MAX_PHOTOS_PER_MEETING.' foto sudah penuh';

            return;
        }

        $this->status = 'ready';
        $this->message = '';
    }

    /**
     * Build validation rules for uploaded photos.
     *
     * @return array<string, array<int, string>>
     */
    protected function photoValidationRules(bool $required = false): array
    {
        $batchRules = ['array', 'max:'.self::MAX_FILES_PER_BATCH];

        if ($required) {
            array_unshift($batchRules, 'required', 'min:1');
        }

        return [
            'photos' => $batchRules,
            'photos.*' => [
                'image',
                'mimes:jpeg,jpg,png,webp',
                'max:5120',
                'dimensions:max_width='.self::MAX_IMAGE_DIMENSION.',max_height='.self::MAX_IMAGE_DIMENSION,
            ],
        ];
    }

    /**
     * Build validation messages for uploaded photos.
     *
     * @return array<string, string>
     */
    protected function photoValidationMessages(): array
    {
        return [
            'photos.required' => 'Pilih foto dulu.',
            'photos.max' => 'Maksimal '.self::MAX_FILES_PER_BATCH.' foto sekali upload.',
            'photos.*.image' => 'Berkas harus berupa gambar.',
            'photos.*.mimes' => 'Format harus JPG, PNG, atau WEBP.',
            'photos.*.max' => 'Ukuran foto maksimal 5 MB.',
            'photos.*.dimensions' => 'Resolusi foto maksimal '.self::MAX_IMAGE_DIMENSION.' x '.self::MAX_IMAGE_DIMENSION.' piksel.',
        ];
    }

    public function updatedPhotos(): void
    {
        $this->ensureValidToken();

        if (empty($this->photos)) {
            return;
        }

        try {
            $this->validate(
                $this->photoValidationRules(),
                $this->photoValidationMessages()
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->photos = [];
            $this->uploadKey++;
            throw $e;
        }
    }

    public function removeTempPhoto(int $index): void
    {
        if (isset($this->photos[$index])) {
            unset($this->photos[$index]);
            $this->photos = array_values($this->photos);
        }
    }

    public function savePhotos(): void
    {
        $this->ensureValidToken();
        $this->refreshAvailability();

        if ($this->status !== 'ready') {
            $this->addError('photos', $this->message);

            return;
        }

        $rateKey = 'upload-doc:'.$this->meeting->id.':'.request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 10)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->addError('photos', "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.");

            return;
        }
        RateLimiter::hit($rateKey, 60);

        $this->validate(
            $this->photoValidationRules(true),
            $this->photoValidationMessages()
        );

        $photoList = is_array($this->photos) ? $this->photos : [$this->photos];
        $existingCount = $this->meeting->photos()->count();
        $remainingQuota = self::MAX_PHOTOS_PER_MEETING - $existingCount;

        if (count($photoList) > $remainingQuota) {
            $this->addError('photos', "Sisa kuota tinggal {$remainingQuota} foto.");

            return;
        }

        $manager = new ImageManager(new Driver());
        $encodedPhotos = [];

        try {
            foreach ($photoList as $photo) {
                $image = $manager->decode($photo->getRealPath());
                $image->scaleDown(width: 1200);
                $encodedPhotos[] = (string) $image->encodeUsingFileExtension('jpg', quality: 75);
            }
        } catch (\Throwable $e) {
            report($e);
            $this->reset(['photos']);
            $this->uploadKey++;
            $this->addError('photos', 'Foto gagal diproses. Pastikan berkas gambar tidak rusak.');

            return;
        }

        $saved = 0;

        foreach ($encodedPhotos as $encodedContent) {
            $filename = Str::random(40).'.jpg';
            $path = 'meeting-photos/'.$filename;

            Storage::disk('public')->put($path, $encodedContent);

            $this->meeting->photos()->create([
                'file' => $path,
                'uploaded_by' => null,
            ]);

            $saved++;
        }

        $this->reset(['photos']);
        $this->uploadKey++;
        $this->uploadedCount = $saved;
        $this->meeting->refresh();
        $this->status = 'success';
    }

    public function uploadMore(): void
    {
        $this->ensureValidToken();
        $this->uploadedCount = 0;
        $this->refreshAvailability();
    }
}; ?>

<div>
    <x-slot:seo>
        <x-seo-meta
            :title="'Upload Dokumentasi: ' . $meeting->title . ' | eRapat'"
            :description="'Upload dokumentasi rapat ' . $meeting->title . ' Pemerintah Kabupaten Sinjai'"
            :include-url="false"
            robots="noindex, nofollow"
        />
    </x-slot:seo>

    <div class="mb-6 pb-5 border-b border-slate-100 text-center">
        <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-primary-50 text-primary-700 border border-primary-200/70">
            Upload Dokumentasi
        </span>
        <h1 class="mt-3 text-lg sm:text-xl font-extrabold text-slate-900 leading-snug">
            {{ $meeting->title }}
        </h1>
        <p class="mt-1.5 text-xs font-medium text-slate-500">
            {{ \Illuminate\Support\Carbon::parse($meeting->date)->locale('id')->translatedFormat('d F Y') }}
            @if(! empty($meeting->location))
                &bull; {{ $meeting->location }}
            @endif
        </p>
        <p class="mt-2 text-xs font-semibold text-slate-600">
            {{ $meeting->photos()->count() }} dari 20 foto
        </p>
    </div>

    @if($status === 'not_available')
        <div class="p-6 rounded-2xl bg-amber-50 border border-amber-200 text-center space-y-2">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <h2 class="text-base font-extrabold text-amber-950">{{ $message }}</h2>
            <p class="text-xs text-amber-800">
                Hubungi panitia rapat bila perlu menambah foto.
            </p>
        </div>
    @elseif($status === 'success')
        <div class="p-6 rounded-2xl bg-emerald-50 border border-emerald-200 text-center space-y-4">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <div>
                <h2 class="text-base font-extrabold text-emerald-950">Foto tersimpan</h2>
                <p class="mt-1 text-xs font-medium text-emerald-800">
                    {{ $uploadedCount }} foto masuk ke dokumentasi rapat.
                </p>
            </div>

            @if($meeting->photos()->count() < 20 && empty($meeting->photos_signed_at))
                <button
                    type="button"
                    wire:click="uploadMore"
                    class="inline-flex h-11 w-full sm:w-auto items-center justify-center px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer"
                >
                    Upload Foto Lainnya
                </button>
            @endif
        </div>
    @else
        <form wire:submit="savePhotos" class="space-y-4">
            <div
                x-data="{
                    clientError: '',
                    isProcessing: false,
                    statusText: '',
                    async handleFiles(e) {
                        this.clientError = '';
                        const rawFiles = Array.from(e.target.files || []);
                        if (rawFiles.length === 0) return;

                        if (rawFiles.length > 5) {
                            this.clientError = 'Maksimal 5 foto sekali upload.';
                            this.resetInput();
                            return;
                        }

                        this.isProcessing = true;
                        this.statusText = 'Memeriksa foto...';
                        const processedFiles = [];

                        try {
                            for (let i = 0; i < rawFiles.length; i++) {
                                const file = rawFiles[i];
                                const name = file.name || '';
                                const ext = name.split('.').pop().toLowerCase();

                                if (ext === 'heic' || ext === 'heif' || file.type === 'image/heic' || file.type === 'image/heif') {
                                    this.statusText = 'Mengonversi foto HEIC ' + (i + 1) + ' dari ' + rawFiles.length + '...';
                                    const heic2any = await window.loadHeic2any();
                                    const convertedBlob = await heic2any({
                                        blob: file,
                                        toType: 'image/jpeg',
                                        quality: 0.85
                                    });
                                    const blob = Array.isArray(convertedBlob) ? convertedBlob[0] : convertedBlob;
                                    const newName = name.replace(/\.(heic|heif)$/i, '.jpg');
                                    const convertedFile = new File([blob], newName, { type: 'image/jpeg', lastModified: Date.now() });

                                    if (convertedFile.size > 5 * 1024 * 1024) {
                                        this.clientError = 'Foto ' + name + ' melebihi batas 5 MB setelah dikonversi.';
                                        this.resetInput();
                                        return;
                                    }
                                    processedFiles.push(convertedFile);
                                } else {
                                    if (file.size > 5 * 1024 * 1024) {
                                        this.clientError = 'Foto ' + name + ' melebihi batas maksimal 5 MB.';
                                        this.resetInput();
                                        return;
                                    }
                                    processedFiles.push(file);
                                }
                            }

                            this.statusText = 'Mengupload foto...';

                            $wire.uploadMultiple('photos', processedFiles,
                                () => {
                                    this.isProcessing = false;
                                    this.statusText = '';
                                },
                                () => {
                                    this.isProcessing = false;
                                    this.statusText = '';
                                    this.clientError = 'Upload gagal. Cek koneksi lalu coba lagi.';
                                    this.resetInput();
                                }
                            );
                        } catch (err) {
                            this.clientError = 'Gagal memproses foto HEIC. Gunakan JPG atau PNG.';
                            this.resetInput();
                        }
                    },
                    resetInput() {
                        this.isProcessing = false;
                        this.statusText = '';
                        const inputEl = document.getElementById('public-photos-input');
                        if (inputEl) inputEl.value = '';
                        $wire.set('photos', []);
                    }
                }"
                x-effect="if ($wire.photos.length === 0 && !isProcessing) { const el = document.getElementById('public-photos-input'); if (el) el.value = ''; }"
            >
                <label for="public-photos-input" class="block text-sm font-bold text-slate-700 mb-1.5">Pilih Foto</label>
                <input
                    type="file"
                    wire:key="public-photos-input-{{ $uploadKey }}"
                    id="public-photos-input"
                    multiple
                    accept="image/jpeg,image/png,image/webp,image/heic,image/heif,.jpg,.jpeg,.png,.webp,.heic,.heif"
                    @change="handleFiles($event)"
                    :disabled="isProcessing"
                    class="block w-full text-sm text-slate-500 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-1 cursor-pointer bg-white rounded-xl border border-slate-300 p-1.5"
                >
                <p class="mt-2 text-xs text-slate-500">
                    JPG, PNG, WEBP, atau HEIC. Maksimal 5 foto dan 5 MB per foto.
                </p>

                <div x-show="isProcessing" x-cloak class="mt-3 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700">
                    <span x-text="statusText"></span>
                </div>

                <div x-show="clientError" x-cloak class="mt-2 text-xs font-bold text-rose-600" x-text="clientError"></div>

                @error('photos')
                    <p class="mt-2 text-xs font-bold text-rose-600">{{ $message }}</p>
                @enderror
                @error('photos.*')
                    <p class="mt-2 text-xs font-bold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            @if(! empty($photos))
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-1">
                    @foreach($photos as $idx => $photo)
                        <div class="relative rounded-xl overflow-hidden border border-slate-200 bg-slate-50 aspect-video">
                            <img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau foto" class="w-full h-full object-cover">
                            <button
                                type="button"
                                wire:click="removeTempPhoto({{ $idx }})"
                                aria-label="Hapus pratinjau foto"
                                class="absolute top-1.5 right-1.5 w-9 h-9 sm:w-7 sm:h-7 rounded-lg bg-slate-900/75 text-white flex items-center justify-center text-sm sm:text-xs hover:bg-rose-600 transition cursor-pointer"
                            >
                                &times;
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="savePhotos"
                class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-primary-600 hover:bg-primary-700 disabled:opacity-50 px-5 text-sm font-bold text-white shadow-sm transition cursor-pointer"
            >
                <span wire:loading.remove wire:target="savePhotos">Upload Foto</span>
                <span wire:loading wire:target="savePhotos">Mengupload...</span>
            </button>
        </form>
    @endif
</div>
