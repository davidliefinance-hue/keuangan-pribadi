<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NeracaItem extends Model
{
    use BelongsToUser;

    public const BUCKETS = [
        'likuid' => 'Aset Likuid (Kotak P3K)',
        'arus_kas_plus' => 'Aset Arus Kas (+)',
        'arus_kas_minus' => 'Aset Arus Kas (−)',
    ];

    protected $fillable = [
        'user_id', 'checkup_session_id', 'side', 'bucket', 'name', 'amount', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function checkupSession(): BelongsTo
    {
        return $this->belongsTo(CheckupSession::class);
    }
}
