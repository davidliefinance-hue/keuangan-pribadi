<?php

namespace App\Mcp\Tools;

use App\Mcp\OAuth\FinancialOAuth;
use App\Services\KprCalculator;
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
final class EstimateMortgage extends Tool
{
    protected string $name = 'kalkulator_kpr';

    protected string $title = 'Hitung kemampuan KPR';

    protected string $description = 'Hitung plafon pinjaman, cicilan bulanan, dan uang muka berdasarkan angka yang diberikan pengguna. Hasilnya adalah estimasi.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'penghasilan_bulanan' => $schema->number()->min(1)->max(1e15)->description('Penghasilan per bulan dalam Rupiah.')->required(),
            'cicilan_berjalan' => $schema->number()->min(0)->max(1e15)->description('Cicilan lain per bulan dalam Rupiah. Default 0.'),
            'tenor_tahun' => $schema->integer()->min(1)->max(35)->required(),
            'bunga_tahunan_persen' => $schema->number()->min(0)->max(50)->description('Persentase bunga efektif tahunan, misalnya 6 untuk 6%.')->required(),
            'harga_rumah' => $schema->number()->min(1)->max(1e15)->description('Harga rumah dalam Rupiah, jika diketahui.'),
            'dp_persen' => $schema->number()->min(0)->max(95)->description('Persentase uang muka, jika diketahui.'),
        ];
    }

    public function toArray(): array
    {
        $tool = parent::toArray();
        $tool['securitySchemes'] = $tool['_meta']['securitySchemes'] = [
            ['type' => 'oauth2', 'scopes' => [FinancialOAuth::SCOPE]],
        ];

        return $tool;
    }

    public function handle(Request $request, KprCalculator $calculator): ResponseFactory
    {
        $input = $request->validate([
            'penghasilan_bulanan' => ['required', 'numeric', 'between:1,1000000000000000'],
            'cicilan_berjalan' => ['sometimes', 'numeric', 'between:0,1000000000000000'],
            'tenor_tahun' => ['required', 'integer', 'between:1,35'],
            'bunga_tahunan_persen' => ['required', 'numeric', 'between:0,50'],
            'harga_rumah' => ['required_with:dp_persen', 'numeric', 'between:1,1000000000000000'],
            'dp_persen' => ['sometimes', 'numeric', 'between:0,95'],
        ]);

        return Response::structured(['mata_uang' => 'IDR', ...$calculator->analyze(
            (float) $input['penghasilan_bulanan'],
            (float) ($input['cicilan_berjalan'] ?? 0),
            (int) $input['tenor_tahun'],
            (float) $input['bunga_tahunan_persen'],
            isset($input['harga_rumah']) ? (float) $input['harga_rumah'] : null,
            isset($input['dp_persen']) ? (float) $input['dp_persen'] : null,
        )]);
    }
}
