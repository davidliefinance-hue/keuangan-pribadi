<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class FinancialGoal extends Model
{
    use BelongsToUser;

    public const NEED_TYPES = ['kebutuhan' => 'NEED (Kebutuhan)', 'keinginan' => 'WANT (Keinginan)'];

    public const HORIZONS = [
        'pendek' => 'Jangka Pendek (1-2 thn)',
        'menengah' => 'Jangka Menengah (3-5 thn)',
        'panjang' => 'Jangka Panjang (>5 thn)',
    ];

    public const NATURES = ['produktif' => 'Produktif', 'konsumtif' => 'Konsumtif'];

    protected $fillable = [
        'user_id', 'description', 'need_type', 'horizon', 'nature',
        'amount_today', 'existing_fund', 'target_months',
        'expected_return_pct', 'product', 'notes', 'is_achieved',
    ];

    protected function casts(): array
    {
        return [
            'amount_today' => 'decimal:2',
            'existing_fund' => 'decimal:2',
            'expected_return_pct' => 'decimal:2',
            'is_achieved' => 'boolean',
        ];
    }
}
