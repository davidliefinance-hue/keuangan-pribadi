<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DpaLevel extends Model
{
    public const LEVELS = [
        'tk' => 'TK',
        'sd' => 'SD',
        'smp' => 'SMP',
        'smu' => 'SMU',
        's1' => 'S1',
        's2' => 'S2',
    ];

    public const DEFAULT_ENTRY_AGES = [
        'tk' => 5, 'sd' => 6, 'smp' => 12, 'smu' => 15, 's1' => 18, 's2' => 22,
    ];

    protected $fillable = [
        'dpa_plan_id', 'level', 'entry_age_years', 'uang_pangkal', 'insurance_value',
    ];

    protected function casts(): array
    {
        return [
            'uang_pangkal' => 'decimal:2',
            'insurance_value' => 'decimal:2',
        ];
    }

    public function dpaPlan(): BelongsTo
    {
        return $this->belongsTo(DpaPlan::class);
    }
}
