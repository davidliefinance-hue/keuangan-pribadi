<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const STATUSES = [
        'pending' => 'Menunggu Verifikasi',
        'active' => 'Aktif',
        'rejected' => 'Ditolak',
        'suspended' => 'Ditangguhkan',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'status',
        'active_until',
        'telegram_chat_id',
        'telegram_link_code',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'active_until' => 'date',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isSubscriptionExpired(): bool
    {
        return $this->active_until !== null && $this->active_until->endOfDay()->isPast();
    }

    public function hasActiveSubscription(): bool
    {
        if ($this->is_admin) {
            return true;
        }

        return $this->status === 'active' && ! $this->isSubscriptionExpired();
    }

    public function statusLabel(): string
    {
        if ($this->status === 'active' && $this->isSubscriptionExpired()) {
            return 'Langganan Berakhir';
        }

        return self::STATUSES[$this->status] ?? $this->status;
    }
}
