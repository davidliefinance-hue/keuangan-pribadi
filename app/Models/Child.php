<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Child extends Model
{
    use BelongsToUser;

    protected $table = 'children';

    protected $fillable = [
        'user_id', 'family_profile_id', 'name', 'birth_date',
        'tk_entry_age_years', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['birth_date' => 'date'];
    }

    public function familyProfile(): BelongsTo
    {
        return $this->belongsTo(FamilyProfile::class);
    }

    public function ageInMonths(?Carbon $at = null): int
    {
        return (int) $this->birth_date->diffInMonths($at ?? now());
    }

    public function ageInYears(?Carbon $at = null): int
    {
        return (int) $this->birth_date->diffInYears($at ?? now());
    }
}
