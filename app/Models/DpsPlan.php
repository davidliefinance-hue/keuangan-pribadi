<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DpsPlan extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id', 'checkup_session_id', 'monthly_cost_now',
        'current_age', 'retirement_age', 'life_expectancy',
        'current_savings', 'inflation_pct', 'return_pct', 'cost_reduction_pct',
    ];

    protected function casts(): array
    {
        return [
            'monthly_cost_now' => 'decimal:2',
            'current_savings' => 'decimal:2',
            'inflation_pct' => 'decimal:2',
            'return_pct' => 'decimal:2',
            'cost_reduction_pct' => 'decimal:2',
        ];
    }

    public function checkupSession(): BelongsTo
    {
        return $this->belongsTo(CheckupSession::class);
    }
}
