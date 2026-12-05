<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'code', 'discount_type', 'discount_value',
        'max_uses', 'used_count', 'valid_until', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'valid_until' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function isUsable(): bool
    {
        return $this->is_active
            && ($this->max_uses === null || $this->used_count < $this->max_uses)
            && ($this->valid_until === null || ! $this->valid_until->isPast());
    }

    public function discountFor(float $price): float
    {
        $discount = $this->discount_type === 'percent'
            ? $price * (float) $this->discount_value / 100
            : (float) $this->discount_value;

        return round(min($discount, $price), 2);
    }

    public function discountLabel(): string
    {
        return $this->discount_type === 'percent'
            ? rtrim(rtrim(number_format((float) $this->discount_value, 1, ',', '.'), '0'), ',').'%'
            : rupiah($this->discount_value);
    }
}
