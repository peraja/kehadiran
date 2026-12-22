<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use Prunable;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'user_name',
        'user_nip',
        'action',
        'description',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Get the prunable model query (hapus log yang berumur lebih dari 90 hari).
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<=', now()->subDays(90));
    }

    /**
     * Relation to the User who performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get user-friendly label for action.
     */
    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            'login' => 'Login',
            'logout' => 'Logout',
            'create_meeting' => 'Buat Rapat',
            'delete_meeting' => 'Hapus Rapat',
            'sign_tte' => 'TTE',
            'unlock_tte' => 'Buka Kunci TTE',
            'create_user' => 'Tambah Pengguna',
            'update_user' => 'Ubah Pengguna',
            'delete_user' => 'Hapus Pengguna',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }

    /**
     * Get semantic badge tone for action without coupling UI classes to the model.
     */
    public function getActionToneAttribute(): string
    {
        return match ($this->action) {
            'login', 'create_meeting', 'create_user' => 'success',
            'delete_meeting', 'delete_user' => 'danger',
            'update_user', 'unlock_tte' => 'warning',
            'sign_tte' => 'info',
            default => 'neutral',
        };
    }
}
