<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DpaPlan extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id', 'checkup_session_id', 'child_id',
        'inflation_pct', 'return_short_pct', 'return_medium_pct', 'return_long_pct',
        'months_ahead_ready', 'existing_fund',
    ];

    protected function casts(): array
    {
        return [
            'inflation_pct' => 'decimal:2',
            'return_short_pct' => 'decimal:2',
            'return_medium_pct' => 'decimal:2',
            'return_long_pct' => 'decimal:2',
            'existing_fund' => 'decimal:2',
        ];
    }

    public function checkupSession(): BelongsTo
    {
        return $this->belongsTo(CheckupSession::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(DpaLevel::class);
    }
}
