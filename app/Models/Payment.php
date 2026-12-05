<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const TYPES = ['registration' => 'Pendaftaran', 'renewal' => 'Perpanjangan'];

    public const STATUSES = ['pending' => 'Menunggu Verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];

    protected $fillable = [
        'user_id', 'type', 'amount_due', 'voucher_id', 'voucher_code',
        'discount_amount', 'amount_final', 'proof_path', 'status',
        'admin_note', 'approved_at', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_due' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'amount_final' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
