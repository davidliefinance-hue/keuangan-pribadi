<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CheckupSession extends Model
{
    use BelongsToUser;

    protected $table = 'checkup_sessions';

    protected $fillable = ['user_id', 'year', 'label', 'notes'];

    public function neracaItems(): HasMany
    {
        return $this->hasMany(NeracaItem::class)->orderBy('sort_order');
    }

    public function assetAllocations(): HasMany
    {
        return $this->hasMany(AssetAllocation::class)->orderBy('sort_order');
    }

    public function dpsPlan(): HasOne
    {
        return $this->hasOne(DpsPlan::class);
    }

    public function dpaPlans(): HasMany
    {
        return $this->hasMany(DpaPlan::class);
    }

    public function investmentReturns(): HasMany
    {
        return $this->hasMany(InvestmentReturn::class)->orderBy('sort_order');
    }

    public function displayLabel(): string
    {
        return $this->label ?: ('Check-Up '.$this->year);
    }
}
