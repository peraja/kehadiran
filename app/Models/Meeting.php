<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Meeting extends Model
{
    use HasFactory;

    public const TYPES = [
        'rapat_koordinasi' => 'Rapat Koordinasi',
        'rapat_internal' => 'Rapat Internal',
        'bimbingan_teknis' => 'Bimbingan Teknis',
        'sosialisasi' => 'Sosialisasi',
        'monev' => 'Monitoring dan Evaluasi',
        'rapat_teknis' => 'Rapat Teknis / Konsultasi',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'opd_id',
        'created_by',
        'title',
        'meeting_type',
        'agenda',
        'date',
        'start_time',
        'end_time',
        'location',
        'status',
        'signer_title',
        'signer_name',
        'signer_nip',
        'signer_rank',
        'minutes_signed_at',
        'minutes_signed_by',
        'minutes_signed_path',
        'attendance_signed_at',
        'attendance_signed_by',
        'attendance_signed_path',
        'photos_signed_at',
        'photos_signed_by',
        'photos_signed_path',
        'documentation_token',
    ];

    protected $hidden = [
        'documentation_token',
    ];

    protected $casts = [
        'date' => 'date',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'minutes_signed_at' => 'datetime',
        'attendance_signed_at' => 'datetime',
        'photos_signed_at' => 'datetime',
    ];

    public static function typeLabel(?string $type): ?string
    {
        return $type ? (self::TYPES[$type] ?? null) : null;
    }

    public static function documentHeading(string $prefix, ?string $type): string
    {
        $suffix = match ($type) {
            'rapat_koordinasi' => 'RAPAT KOORDINASI',
            'rapat_internal' => 'RAPAT INTERNAL',
            'bimbingan_teknis' => 'BIMBINGAN TEKNIS',
            'sosialisasi' => 'SOSIALISASI',
            'monev' => 'MONITORING DAN EVALUASI',
            'rapat_teknis' => 'RAPAT TEKNIS',
            default => 'RAPAT',
        };

        return strtoupper(trim($prefix)) . ' ' . $suffix;
    }

    public function minutesSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'minutes_signed_by');
    }

    public function attendanceSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attendance_signed_by');
    }

    public function photosSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'photos_signed_by');
    }

    public function minutes(): HasOne
    {
        return $this->hasOne(MeetingMinute::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(MeetingAttendance::class)->orderBy('check_in', 'asc')->orderBy('id', 'asc');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(MeetingPhoto::class);
    }

    public function documentations(): HasMany
    {
        return $this->photos();
    }

    /**
     * Memastikan rapat memiliki token unik untuk tautan upload dokumentasi publik.
     */
    public function ensureDocumentationToken(): string
    {
        if (empty($this->documentation_token)) {
            $this->documentation_token = \Illuminate\Support\Str::random(40);
            $this->saveQuietly();
        }

        return $this->documentation_token;
    }

    /**
     * Membuat ulang token upload dokumentasi publik dan membatalkan tautan sebelumnya.
     */
    public function regenerateDocumentationToken(): string
    {
        $this->documentation_token = \Illuminate\Support\Str::random(40);
        $this->saveQuietly();

        return $this->documentation_token;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }

    /**
     * Check if a specific document type has been electronically signed.
     */
    public function isSigned(string $type): bool
    {
        return match ($type) {
            'minutes' => !empty($this->minutes_signed_at),
            'attendance' => !empty($this->attendance_signed_at),
            'photos', 'documentation' => !empty($this->photos_signed_at),
            default => false,
        };
    }

    /**
     * Check if all 3 documents for this meeting are signed.
     */
    public function isFullySigned(): bool
    {
        return !empty($this->minutes_signed_at)
            && !empty($this->attendance_signed_at)
            && !empty($this->photos_signed_at);
    }

    /**
     * Scope to filter meetings where the given user is the designated signer.
     */
    public function scopeForSigner($query, ?User $user = null)
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return $query->whereRaw('0 = 1');
        }

        $userNip = preg_replace('/\D/', '', (string) $user->nip);
        $userName = trim((string) $user->name);

        return $query->where(function ($q) use ($userNip, $userName) {
            // 1. Direct match: meeting has designated signer matching user NIP or name
            $q->where(function ($sq) use ($userNip, $userName) {
                if (!empty($userNip)) {
                    $sq->where(function ($nipQ) use ($userNip) {
                        $nipQ->where('signer_nip', $userNip)
                            ->orWhereRaw("REPLACE(REPLACE(signer_nip, ' ', ''), '-', '') = ?", [$userNip]);
                    })->orWhere(function ($nameFallbackQ) use ($userName) {
                        $nameFallbackQ->where(function ($emptyQ) {
                            $emptyQ->whereNull('signer_nip')->orWhere('signer_nip', '');
                        })->where('signer_name', $userName);
                    });
                } else {
                    $sq->where('signer_name', $userName);
                }
            })
            // 2. Fallback: meeting has NO designated signer, but user is Kepala OPD of the meeting's OPD
            ->orWhere(function ($fallbackQ) use ($userNip, $userName) {
                $fallbackQ->where(function ($emptyQ) {
                    $emptyQ->whereNull('signer_nip')->orWhere('signer_nip', '');
                })
                ->where(function ($emptyQ) {
                    $emptyQ->whereNull('signer_name')->orWhere('signer_name', '');
                })
                ->whereHas('opd', function ($oq) use ($userNip, $userName) {
                    if (!empty($userNip)) {
                        $oq->where(function ($nipQ) use ($userNip) {
                            $nipQ->where('leader_nip', $userNip)
                                ->orWhereRaw("REPLACE(REPLACE(leader_nip, ' ', ''), '-', '') = ?", [$userNip]);
                        })->orWhere(function ($nameFallbackQ) use ($userName) {
                            $nameFallbackQ->where(function ($emptyQ) {
                                $emptyQ->whereNull('leader_nip')->orWhere('leader_nip', '');
                            })->where('leader_name', $userName);
                        });
                    } else {
                        $oq->where('leader_name', $userName);
                    }
                });
            });
        });
    }

    /**
     * Dapatkan peran partisipasi pengguna dalam rapat ini:
     * - 'penyelenggara' (Admin global, Admin OPD terkait, atau pembuat rapat)
     * - 'penandatangan' (Pejabat penandatangan dokumen rapat)
     * - 'peserta' (Tercatat dalam daftar hadir/presensi)
     * - null (Tidak terkait)
     */
    public function userParticipationRole(?User $user = null): ?string
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return null;
        }

        // 1. Penyelenggara
        if ($user->hasActiveRole('admin') || $this->created_by === $user->id) {
            return 'penyelenggara';
        }

        if ($user->hasActiveRole('admin_opd')) {
            $userUnit = trim((string) $user->unit_name);
            if ($userUnit && ($userUnit === ($this->opd?->name ?? '') || $userUnit === ($this->creator?->unit_name ?? ''))) {
                return 'penyelenggara';
            }
        }

        // 2. Penandatangan
        if ($this->isSigner($user)) {
            return 'penandatangan';
        }

        // 3. Peserta (hadir)
        // Cek melalui relation attendances yang telah di-load atau query
        if ($this->relationLoaded('attendances')) {
            $hasAttended = $this->attendances->contains('user_id', $user->id);
        } else {
            $hasAttended = $this->attendances()->where('user_id', $user->id)->exists();
        }

        if ($hasAttended) {
            return 'peserta';
        }

        return null;
    }

    /**
     * Check if the given user is the designated signer for this meeting.
     */
    public function isSigner(?User $user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return false;
        }

        // TTE is exclusively for users with role 'pimpinan'
        if (!$user->hasRole('pimpinan') && !$user->hasActiveRole('pimpinan')) {
            return false;
        }

        $userNip = preg_replace('/\D/', '', (string) $user->nip);
        $signerNip = preg_replace('/\D/', '', (string) $this->signer_nip);

        // 1. Jika rapat memiliki pejabat penandatangan tertentu, cocokkan NIP terlebih dahulu.
        if (!empty($signerNip) || !empty($this->signer_name)) {
            if (!empty($signerNip)) {
                return !empty($userNip) && $userNip === $signerNip;
            }
            if (!empty($user->name) && !empty($this->signer_name) && strcasecmp(trim($user->name), trim($this->signer_name)) === 0) {
                return true;
            }
            return false;
        }

        // 2. Fallback: jika rapat belum menunjuk penandatangan khusus, cocokkan Kepala OPD.
        $opd = $this->opd;
        if ($opd) {
            $opdLeaderNip = preg_replace('/\D/', '', (string) $opd->leader_nip);
            if (!empty($opdLeaderNip)) {
                return !empty($userNip) && $userNip === $opdLeaderNip;
            }
            if (!empty($user->name) && !empty($opd->leader_name) && strcasecmp(trim($user->name), trim($opd->leader_name)) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Count how many documents are currently waiting for TTE.
     */
    public function pendingTteCount(): int
    {
        $count = 0;
        if (empty($this->minutes_signed_at)) $count++;
        if (empty($this->attendance_signed_at)) $count++;
        if (empty($this->photos_signed_at)) $count++;
        return $count;
    }

    /**
     * Check if a specific document type has actual content.
     */
    public function hasDocumentContent(string $type): bool
    {
        return match ($type) {
            'minutes' => !empty(trim((string)($this->minutes?->content ?? ''))),
            'attendance' => $this->relationLoaded('attendances')
                ? $this->attendances->isNotEmpty()
                : $this->attendances()->exists(),
            'photos', 'documentation' => $this->relationLoaded('photos')
                ? $this->photos->isNotEmpty()
                : $this->photos()->exists(),
            default => false,
        };
    }

    /**
     * Check if at least one document has actual content.
     */
    public function hasAnyDocumentContent(): bool
    {
        return $this->hasDocumentContent('minutes')
            || $this->hasDocumentContent('attendance')
            || $this->hasDocumentContent('photos');
    }

    /**
     * Count how many documents have content and are eligible for TTE.
     */
    public function readyForTteCount(): int
    {
        $count = 0;
        if (empty($this->attendance_signed_at) && $this->hasDocumentContent('attendance')) $count++;
        if (empty($this->photos_signed_at) && $this->hasDocumentContent('photos')) $count++;
        if (empty($this->minutes_signed_at) && $this->hasDocumentContent('minutes')) $count++;
        return $count;
    }

    /**
     * Count how many documents have already been signed with TTE.
     */
    public function signedTteCount(): int
    {
        $count = 0;
        if (!empty($this->attendance_signed_at)) $count++;
        if (!empty($this->photos_signed_at)) $count++;
        if (!empty($this->minutes_signed_at)) $count++;
        return $count;
    }
}
