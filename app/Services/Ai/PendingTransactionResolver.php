<?php

namespace App\Services\Ai;

use App\Models\AiPendingTransaction;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Gerbang antara usulan AI dan buku transaksi sungguhan.
 *
 * AI tidak pernah menulis ke tabel transactions; ia hanya membuat baris
 * ai_pending_transactions. Baris itu baru menjadi transaksi setelah pemilik
 * akun menekan tombol setuju — dan pemeriksaan kepemilikan diulang di sini,
 * bukan dipercayakan pada apa yang dikirim model.
 */
class PendingTransactionResolver
{
    public function pending(User $user, int $id): ?AiPendingTransaction
    {
        return AiPendingTransaction::withoutGlobalScopes()
            ->with('category')
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->find($id);
    }

    /**
     * @return array{ok: bool, message: string, transaction: ?Transaction}
     */
    public function approve(User $user, int $id): array
    {
        $pending = $this->pending($user, $id);

        if (! $pending) {
            return ['ok' => false, 'message' => 'Usulan tidak ditemukan atau sudah diproses.', 'transaction' => null];
        }

        $category = Category::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('is_group', false)
            ->where('is_active', true)
            ->find($pending->category_id);

        if (! $category) {
            $pending->update(['status' => 'rejected']);

            return ['ok' => false, 'message' => 'Kategori pada usulan sudah tidak berlaku. Usulan dibatalkan.', 'transaction' => null];
        }

        $transaction = DB::transaction(function () use ($user, $pending, $category) {
            $transaction = Transaction::create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'date' => $pending->date->toDateString(),
                'amount' => $pending->amount,
                'note' => $pending->note ?: 'Dicatat lewat asisten AI',
            ]);

            $pending->update(['status' => 'approved', 'transaction_id' => $transaction->id]);

            return $transaction;
        });

        return [
            'ok' => true,
            'message' => 'Tersimpan: '.rupiah($transaction->amount).' — '.$category->name.
                ' pada '.$transaction->date->format('d/m/Y').'.',
            'transaction' => $transaction,
        ];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function reject(User $user, int $id): array
    {
        $pending = $this->pending($user, $id);

        if (! $pending) {
            return ['ok' => false, 'message' => 'Usulan tidak ditemukan atau sudah diproses.'];
        }

        $pending->update(['status' => 'rejected']);

        return ['ok' => true, 'message' => 'Usulan dibatalkan — tidak ada yang dicatat.'];
    }

    /** Label ringkas untuk ditampilkan pada tombol konfirmasi. */
    public function describe(AiPendingTransaction $pending): string
    {
        $category = $pending->category;
        $pos = $category?->parent_id
            ? Category::withoutGlobalScopes()->find($category->parent_id)?->name.' › '
            : '';

        return rupiah($pending->amount).' — '.$pos.($category?->name ?? 'Tanpa kategori').
            ' pada '.$pending->date->format('d/m/Y').
            ($pending->note ? ' ('.$pending->note.')' : '');
    }
}
