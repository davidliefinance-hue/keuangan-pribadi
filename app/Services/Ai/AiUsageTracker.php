<?php

namespace App\Services\Ai;

use App\Models\AiUsage;
use App\Models\Setting;
use App\Models\User;

/**
 * Pencatatan pemakaian token, perhitungan biaya, dan penegakan kuota bulanan.
 *
 * Harga per 1 juta token (USD, harga resmi Anthropic). Cache read ≈ 0,1× harga
 * input dan cache write ≈ 1,25× harga input — itulah sebabnya prompt caching
 * menekan biaya percakapan panjang secara signifikan.
 */
class AiUsageTracker
{
    /** Pilihan model yang boleh dipakai admin, dari termurah ke paling cermat. */
    public const MODELS = [
        'claude-haiku-4-5' => 'Haiku 4.5 — paling hemat, cocok untuk tanya-jawab harian',
        'claude-sonnet-5' => 'Sonnet 5 — seimbang antara biaya dan ketelitian',
        'claude-opus-5' => 'Opus 5 — paling cermat, untuk analisa mendalam',
    ];

    private const PRICING = [
        'claude-opus-5' => ['in' => 5.00, 'out' => 25.00],
        'claude-sonnet-5' => ['in' => 3.00, 'out' => 15.00],
        'claude-haiku-4-5' => ['in' => 1.00, 'out' => 5.00],
    ];

    private const DEFAULT_QUOTA = 30;

    public function quotaPerMonth(): int
    {
        return max((int) Setting::get('ai_monthly_quota', self::DEFAULT_QUOTA), 0);
    }

    /** Pemakaian chat bulan berjalan (analisa terjadwal tidak memotong kuota user). */
    public function usedThisMonth(User $user): int
    {
        return AiUsage::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->whereIn('feature', ['chat_telegram', 'chat_web'])
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();
    }

    public function remaining(User $user): int
    {
        $quota = $this->quotaPerMonth();

        if ($quota === 0) {
            return PHP_INT_MAX; // 0 = tanpa batas
        }

        return max($quota - $this->usedThisMonth($user), 0);
    }

    public function hasQuota(User $user): bool
    {
        return $this->remaining($user) > 0;
    }

    /**
     * @param  array<string, int>  $usage  input/output/cache_read/cache_write
     */
    public function record(User $user, string $feature, string $model, array $usage): AiUsage
    {
        $input = (int) ($usage['input'] ?? 0);
        $output = (int) ($usage['output'] ?? 0);
        $cacheRead = (int) ($usage['cache_read'] ?? 0);
        $cacheWrite = (int) ($usage['cache_write'] ?? 0);

        return AiUsage::withoutGlobalScopes()->create([
            'user_id' => $user->id,
            'feature' => $feature,
            'model' => $model,
            'input_tokens' => $input,
            'output_tokens' => $output,
            'cache_read_tokens' => $cacheRead,
            'cache_write_tokens' => $cacheWrite,
            'cost_usd' => $this->cost($model, $input, $output, $cacheRead, $cacheWrite),
        ]);
    }

    /**
     * Rekap pemakaian seluruh user pada satu bulan — untuk laporan admin.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    public function monthlyReport(int $year, int $month): \Illuminate\Support\Collection
    {
        return AiUsage::withoutGlobalScopes()
            ->selectRaw('user_id, COUNT(*) as calls, SUM(input_tokens) as input_tokens, '.
                'SUM(output_tokens) as output_tokens, SUM(cache_read_tokens) as cache_read_tokens, '.
                'SUM(cache_write_tokens) as cache_write_tokens, SUM(cost_usd) as cost_usd')
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->groupBy('user_id')
            ->with('user:id,name,email')
            ->orderByDesc('cost_usd')
            ->get();
    }

    public function cost(string $model, int $input, int $output, int $cacheRead = 0, int $cacheWrite = 0): float
    {
        $price = self::PRICING[$model] ?? self::PRICING['claude-opus-5'];

        return round(
            ($input * $price['in']
                + $output * $price['out']
                + $cacheRead * $price['in'] * 0.1
                + $cacheWrite * $price['in'] * 1.25
            ) / 1_000_000,
            6,
        );
    }
}
