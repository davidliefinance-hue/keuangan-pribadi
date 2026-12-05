<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class AiUsage extends Model
{
    use BelongsToUser;

    public const FEATURES = [
        'chat_telegram' => 'Chat Telegram',
        'chat_web' => 'Chat Web',
        'analisa_bulanan' => 'Analisa Bulanan',
    ];

    protected $fillable = [
        'user_id', 'feature', 'model',
        'input_tokens', 'output_tokens', 'cache_read_tokens', 'cache_write_tokens',
        'cost_usd',
    ];

    protected function casts(): array
    {
        return ['cost_usd' => 'decimal:6'];
    }
}
