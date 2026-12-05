<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FamilyProfile extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id', 'husband_name', 'husband_age', 'wife_name', 'wife_age',
        'retirement_age', 'life_expectancy',
        'husband_income_monthly', 'wife_income_monthly', 'other_income_monthly',
        'dps_start_date', 'dpa_start_date',
    ];

    protected function casts(): array
    {
        return [
            'husband_income_monthly' => 'decimal:2',
            'wife_income_monthly' => 'decimal:2',
            'other_income_monthly' => 'decimal:2',
            'dps_start_date' => 'date',
            'dpa_start_date' => 'date',
        ];
    }

    public function children(): HasMany
    {
        return $this->hasMany(Child::class)->orderBy('sort_order');
    }

    public function totalMonthlyIncome(): float
    {
        return (float) $this->husband_income_monthly
            + (float) $this->wife_income_monthly
            + (float) $this->other_income_monthly;
    }
}
