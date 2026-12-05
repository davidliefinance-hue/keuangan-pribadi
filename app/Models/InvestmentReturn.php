<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestmentReturn extends Model
{
    use BelongsToUser;

    public const RETURN_TYPES = [
        'bunga' => 'Bunga',
        'kupon' => 'Kupon',
        'kenaikan_nab' => 'Kenaikan NAB',
        'capital_gain' => 'Capital Gain',
        'hasil_sewa' => 'Hasil Sewa',
        'laba_bersih' => 'Laba Bersih',
        'lainnya' => 'Lainnya',
    ];

    public const SUGGESTIONS = ['jual' => 'Jual', 'beli' => 'Beli', 'tahan' => 'Tahan'];

    protected $fillable = [
        'user_id', 'checkup_session_id', 'asset_name', 'asset_value',
        'yearly_return_amount', 'return_type', 'suggestion', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'asset_value' => 'decimal:2',
            'yearly_return_amount' => 'decimal:2',
        ];
    }

    public function checkupSession(): BelongsTo
    {
        return $this->belongsTo(CheckupSession::class);
    }
}
