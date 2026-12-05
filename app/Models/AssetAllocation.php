<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetAllocation extends Model
{
    use BelongsToUser;

    public const VARIANTS = [
        'sejak_awal' => 'Alokasi Aset Sejak Awal',
        'tahun_ini' => 'Alokasi Aset Tahun Ini',
    ];

    protected $fillable = [
        'user_id', 'checkup_session_id', 'variant', 'asset_name',
        'initial_amount', 'top_up_amount', 'purchase_year', 'duration_years',
        'expected_return_pct', 'current_value', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'initial_amount' => 'decimal:2',
            'top_up_amount' => 'decimal:2',
            'duration_years' => 'decimal:2',
            'expected_return_pct' => 'decimal:2',
            'current_value' => 'decimal:2',
        ];
    }

    public function checkupSession(): BelongsTo
    {
        return $this->belongsTo(CheckupSession::class);
    }
}
