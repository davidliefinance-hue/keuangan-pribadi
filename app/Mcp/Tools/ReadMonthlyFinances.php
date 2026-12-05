<?php

namespace App\Mcp\Tools;

use App\Mcp\OAuth\FinancialOAuth;
use App\Models\User;
use App\Services\BudgetReportService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
final class ReadMonthlyFinances extends Tool
{
    protected string $name = 'ringkasan_keuangan';

    protected string $title = 'Baca ringkasan keuangan bulanan';

    protected string $description = 'Baca total pemasukan, pengeluaran, saldo, dan anggaran serta realisasi per pos untuk satu bulan dari akun Laravel yang memberi izin.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'tahun' => $schema->integer()->min(1900)->max(2100)->required(),
            'bulan' => $schema->integer()->min(1)->max(12)->required(),
        ];
    }

    public function toArray(): array
    {
        $tool = parent::toArray();
        $tool['securitySchemes'] = $tool['_meta']['securitySchemes'] = [
            ['type' => 'oauth2', 'scopes' => FinancialOAuth::SCOPES],
        ];

        return $tool;
    }

    public function handle(Request $request, BudgetReportService $reports): Response|ResponseFactory
    {
        $user = $request->user('financial-mcp');

        if (! $user instanceof User || ! $user->hasActiveSubscription()) {
            return Response::error('Akun Keuangan Pribadi yang aktif diperlukan.');
        }

        if (! $user->tokenCan(FinancialOAuth::READ_SCOPE)) {
            return (new ResponseFactory(Response::error('Hubungkan ulang akun dan izinkan akses baca ringkasan.')))
                ->withMeta('mcp/www_authenticate', [
                    'Bearer error="insufficient_scope", resource_metadata="'.FinancialOAuth::metadataUrl().'", scope="'.implode(' ', FinancialOAuth::SCOPES).'"',
                ]);
        }

        $input = $request->validate([
            'tahun' => ['required', 'integer', 'between:1900,2100'],
            'bulan' => ['required', 'integer', 'between:1,12'],
        ]);

        $year = (int) $input['tahun'];
        $month = (int) $input['bulan'];
        $report = $reports->monthReport($year, $month, $user);
        $totals = $report['totals'];

        $income = $report['income']['rows']->map(fn ($row) => [
            'pos' => $row['category']->name,
            'jenis' => 'income',
            'anggaran' => round($row['budget'], 2),
            'realisasi' => round($row['actual'], 2),
        ]);

        $outflows = $report['groups']->where('type', '!=', 'income')->map(fn ($group) => [
            'pos' => $group['name'],
            'jenis' => $group['type'],
            'anggaran' => round($group['budget'], 2),
            'realisasi' => round($group['actual'], 2),
        ]);

        return Response::structured([
            'tahun' => $year,
            'bulan' => $month,
            'mata_uang' => 'IDR',
            'pemasukan' => round($totals['income_actual'], 2),
            'pengeluaran' => round($totals['outflow_actual'], 2),
            'saldo' => round($totals['balance_actual'], 2),
            'anggaran_per_pos' => $income->concat($outflows)
                ->filter(fn ($pos) => $pos['anggaran'] != 0 || $pos['realisasi'] != 0)
                ->values()->all(),
        ]);
    }
}
