<?php

namespace App\Livewire\Forms;

use App\Models\Opd;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Form;

class LoginForm extends Form
{
    #[Validate('required|string')]
    public string $nip = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $nip = trim($this->nip);
        $password = $this->password;

        $baseUrl = config('services.simpeg.url', 'https://apps.sinjaikab.go.id/api/pegawai');
        $timeout = config('services.simpeg.timeout', 10);

        $apiConnectionError = false;

        // 1. Try API Kepegawaian Authentication
        try {
            $authResponse = \Illuminate\Support\Facades\Http::timeout(min(6, $timeout))->get("{$baseUrl}/user_auth/", [
                'username' => $nip,
                'password' => $password
            ]);

            $authBody = trim($authResponse->body());
            $isHtml = str_contains($authBody, '<html') || str_contains($authBody, '<!DOCTYPE') || str_contains($authBody, '<br') || str_contains($authBody, '<h1>');
            $authPassed = (!$isHtml && $authResponse->successful() && !empty($authBody) && $authBody !== '0' && $authBody !== 'false');

            // Fallback: Jika endpoint user_auth tidak mengembalikan '1', verifikasi langsung via hash MD5 data_pegawai
            if (!$authPassed && !$authResponse->serverError()) {
                $pegawaiCheck = \Illuminate\Support\Facades\Http::timeout(min(5, $timeout))->get("{$baseUrl}/data_pegawai/", [
                    'nip' => $nip
                ]);
                if ($pegawaiCheck->successful()) {
                    $pCheckData = $pegawaiCheck->json();
                    $pc = isset($pCheckData['data']) ? $pCheckData['data'] : (isset($pCheckData[0]) ? $pCheckData[0] : $pCheckData);
                    if (is_array($pc) && !empty($pc['password']) && strtolower($pc['password']) === md5($password)) {
                        $authPassed = true;
                    }
                }
            }

            if (($authResponse->serverError() || $authResponse->status() === 429) && !$authPassed) {
                $apiConnectionError = true;
            } else {
                if ($authPassed) {
                    // API Auth Succeeded -> Fetch full employee details
                    $pegawaiResponse = \Illuminate\Support\Facades\Http::timeout(min(5, $timeout))->get("{$baseUrl}/data_pegawai/", [
                        'nip' => $nip
                    ]);

                    $pegawaiData = $pegawaiResponse->json();
                    $pData = isset($pegawaiData['data']) ? $pegawaiData['data'] : (isset($pegawaiData[0]) ? $pegawaiData[0] : $pegawaiData);

                    // Validasi ketat: Jangan membuat/mengizinkan login akun stub jika data SIMPEG tidak mengembalikan nama valid
                    if (!$pegawaiResponse->successful() || !is_array($pData) || empty($pData['nama'] ?? $pData['nama_pegawai'] ?? null)) {
                        throw ValidationException::withMessages([
                            'form.nip' => 'Data pegawai tidak ditemukan di SIMPEG Sinjai.',
                        ]);
                    }

                    $name = \App\Support\NameFormatter::normalize($pData['nama_pegawai'] ?? $pData['nama']);
                    $unit_id = $pData['unit_id'] ?? $pData['id_unit'] ?? null;
                    $rawJabatan = $pData['jabatan_nama'] ?? $pData['jabatan'] ?? null;
                    $pangkat = $pData['pangkat_nama'] ?? $pData['pangkat'] ?? null;
                    $childUnit = trim((string)($pData['jabatan_grup'] ?? ''));
                    $parentUnit = null;

                    if ($unit_id) {
                        $unitResponse = \Illuminate\Support\Facades\Http::timeout(min(4, $timeout))->get("{$baseUrl}/get_unit/", [
                            'unit_id' => $unit_id
                        ]);
                        $unitData = $unitResponse->json();
                        $uData = isset($unitData['data']) ? $unitData['data'] : (isset($unitData[0]) ? $unitData[0] : $unitData);
                        $parentUnit = $uData['unit_nama'] ?? $uData['nama_unit'] ?? $uData['unit_kerja'] ?? null;
                    }

                    // Discover all positions for this employee (cross-OPD aware via cached index)
                    $allPnsMap = \Illuminate\Support\Facades\Cache::get('simpeg_all_pns_by_nip', []);
                    $roles = [];

                    if (!empty($allPnsMap[$nip]) && is_array($allPnsMap[$nip])) {
                        foreach ($allPnsMap[$nip] as $item) {
                            $pUnit = $item['parent_unit'] ?? $parentUnit;
                            $cUnit = trim((string)($item['jabatan_grup'] ?? ''));
                            $rJabatan = $item['jabatan_nama'] ?? $rawJabatan;
                            $norm = $this->normalizePosition($pUnit, $cUnit, $rJabatan);

                            $exists = false;
                            foreach ($roles as $existingRole) {
                                if ($existingRole['jabatan'] === $norm['jabatan'] && $existingRole['unit'] === $norm['unit']) {
                                    $exists = true;
                                    break;
                                }
                            }
                            if (!$exists) {
                                $roles[] = $norm;
                            }
                        }
                    }

                    // If not in cross-OPD cache, discover positions in the employee's unit
                    if (empty($roles) && $unit_id) {
                        $listArray = \Illuminate\Support\Facades\Cache::remember("simpeg_unit_pegawai_{$unit_id}", 600, function () use ($baseUrl, $unit_id) {
                            try {
                                $listResponse = \Illuminate\Support\Facades\Http::timeout(5)->get("{$baseUrl}/get_pegawai/", [
                                    'unit_id' => $unit_id
                                ]);
                                $listData = $listResponse->json();
                                return isset($listData['data']) ? $listData['data'] : (isset($listData[0]) ? $listData[0] : $listData);
                            } catch (\Throwable $e) {
                                return [];
                            }
                        });

                        if (is_array($listArray)) {
                            foreach ($listArray as $item) {
                                if (($item['nip'] ?? '') === $nip) {
                                    $cUnit = trim((string)($item['jabatan_grup'] ?? ''));
                                    $rJabatan = $item['jabatan_nama'] ?? $rawJabatan;
                                    $norm = $this->normalizePosition($parentUnit, $cUnit, $rJabatan);

                                    $exists = false;
                                    foreach ($roles as $existingRole) {
                                        if ($existingRole['jabatan'] === $norm['jabatan'] && $existingRole['unit'] === $norm['unit']) {
                                            $exists = true;
                                            break;
                                        }
                                    }
                                    if (!$exists) {
                                        $roles[] = $norm;
                                    }
                                }
                            }
                        }
                    }

                    if (empty($roles)) {
                        $roles[] = $this->normalizePosition($parentUnit, $childUnit, $rawJabatan);
                    }

                    // Prioritaskan jabatan definitif di posisi pertama
                    usort($roles, function ($a, $b) {
                        if ($a['is_plt'] === $b['is_plt']) {
                            return 0;
                        }
                        return $a['is_plt'] ? 1 : -1;
                    });

                    $jabatan = $roles[0]['jabatan'];
                    $unit_name = $parentUnit ?: ($roles[0]['unit'] ?? 'Pemerintah Kabupaten Sinjai');

                    $userData = [
                        'name' => $name,
                        'jabatan' => $jabatan,
                        'unit_name' => $unit_name,
                    ];

                    if (!empty($pangkat)) {
                        $userData['pangkat'] = trim((string)$pangkat);
                    }

                    $user = \App\Models\User::updateOrCreate(
                        ['nip' => $nip],
                        $userData
                    );

                    \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'pegawai']);

                    if ($user->wasRecentlyCreated || $user->roles()->count() === 0) {
                        $user->assignRole('pegawai');
                    }

                    // Tautkan presensi lama jika tercatat sebelum akun dibuat
                    \App\Models\MeetingAttendance::whereNull('user_id')
                        ->where('guest_nip', $nip)
                        ->update(['user_id' => $user->id]);

                    \Illuminate\Support\Facades\Auth::login($user, $this->remember);
                    $user->currentRole(); // Inisialisasi session active_role berdasarkan prioritas tertinggi
                    \Illuminate\Support\Facades\RateLimiter::clear($this->throttleKey());
                    \App\Services\AuditLogger::log('login', 'Login SIMPEG', $user);
                    return;
                }
            }
        } catch (\Exception $e) {
            $apiConnectionError = true;
            $maskedNip = strlen($nip) >= 8 ? substr($nip, 0, 4) . '****' . substr($nip, -4) : '****';
            \Illuminate\Support\Facades\Log::warning("SIMPEG Auth Error for NIP {$maskedNip}: " . $e->getMessage());
            // If external API fails, continue to fallback to local DB check
        }

        // 2. Fallback to local authentication (for default admin 'kalamangna' or users with local password)
        if (\Illuminate\Support\Facades\Auth::attempt(['nip' => $nip, 'password' => $password], $this->remember)) {
            $localUser = \Illuminate\Support\Facades\Auth::user();
            \App\Models\MeetingAttendance::whereNull('user_id')
                ->where('guest_nip', $nip)
                ->update(['user_id' => $localUser->id]);
            $localUser->currentRole(); // Inisialisasi session active_role
            \Illuminate\Support\Facades\RateLimiter::clear($this->throttleKey());
            \App\Services\AuditLogger::log('login', 'Login Akun Lokal', $localUser);
            return;
        }

        \Illuminate\Support\Facades\RateLimiter::hit($this->throttleKey());

        // Check if user exists locally or in API Kepegawaian
        $userExistsLocally = \App\Models\User::where('nip', $nip)->exists();
        $userExistsInApi = false;

        if (!$userExistsLocally && !$apiConnectionError) {
            try {
                $checkPegawai = \Illuminate\Support\Facades\Http::timeout(3)->get("{$baseUrl}/data_pegawai/", [
                    'nip' => $nip
                ]);
                if ($checkPegawai->successful()) {
                    $checkData = $checkPegawai->json();
                    $cData = isset($checkData['data']) ? $checkData['data'] : (isset($checkData[0]) ? $checkData[0] : $checkData);
                    if (!empty($cData['nama'] ?? $cData['nama_pegawai'] ?? null)) {
                        $userExistsInApi = true;
                    }
                } elseif ($checkPegawai->serverError() || $checkPegawai->status() === 429) {
                    $apiConnectionError = true;
                }
            } catch (\Exception $e) {
                // Abaikan masalah koneksi saat pengecekan keberadaan NIP
            }
        }

        if (!$userExistsLocally && !$userExistsInApi && !$apiConnectionError) {
            throw ValidationException::withMessages([
                'form.nip' => 'NIP tidak terdaftar.',
            ]);
        }

        if ($apiConnectionError && !$userExistsLocally) {
            throw ValidationException::withMessages([
                'form.nip' => 'Koneksi SIMPEG gagal.',
            ]);
        }

        throw ValidationException::withMessages([
            'form.password' => 'Kata sandi salah.',
        ]);
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'form.nip' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->nip).'|'.request()->ip());
    }

    protected function normalizePosition(?string $parentUnit, ?string $childUnit, ?string $rawJabatan): array
    {
        return Opd::normalizePosition($parentUnit, $childUnit, $rawJabatan);
    }
}


