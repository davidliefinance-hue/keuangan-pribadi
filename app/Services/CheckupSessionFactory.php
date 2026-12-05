<?php

namespace App\Services;

use App\Models\AssetAllocation;
use App\Models\InvestmentReturn;
use App\Models\NeracaItem;
use App\Models\CheckupSession;
use App\Models\User;
use App\Support\AssetTemplate;
use App\Support\NeracaTemplate;
use Illuminate\Support\Facades\DB;

/**
 * Membuat Sesi Check-Up baru lengkap dengan baris prefill Neraca,
 * Alokasi Aset (2 varian), dan Imbal Hasil sesuai template workbook keuangan.
 */
class CheckupSessionFactory
{
    public function create(User $user, int $year, ?string $label = null): CheckupSession
    {
        return DB::transaction(function () use ($user, $year, $label) {
            $session = CheckupSession::withoutGlobalScopes()->create([
                'user_id' => $user->id,
                'year' => $year,
                'label' => $label,
            ]);

            foreach (NeracaTemplate::rows() as $i => $row) {
                NeracaItem::withoutGlobalScopes()->create([
                    'user_id' => $user->id,
                    'checkup_session_id' => $session->id,
                    'side' => $row['side'],
                    'bucket' => $row['bucket'],
                    'name' => $row['name'],
                    'amount' => 0,
                    'sort_order' => $i,
                ]);
            }

            foreach (AssetTemplate::rows() as $i => $asset) {
                foreach (['sejak_awal', 'tahun_ini'] as $variant) {
                    AssetAllocation::withoutGlobalScopes()->create([
                        'user_id' => $user->id,
                        'checkup_session_id' => $session->id,
                        'variant' => $variant,
                        'asset_name' => $asset['name'],
                        'expected_return_pct' => $asset['expected_return_pct'],
                        'sort_order' => $i,
                    ]);
                }

                InvestmentReturn::withoutGlobalScopes()->create([
                    'user_id' => $user->id,
                    'checkup_session_id' => $session->id,
                    'asset_name' => $asset['name'],
                    'return_type' => $asset['return_type'],
                    'sort_order' => $i,
                ]);
            }

            return $session;
        });
    }
}
