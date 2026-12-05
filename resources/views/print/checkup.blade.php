@extends('layouts.print')

@section('title', 'Financial Check-Up Keluarga '.$session->year)

@section('content')
    {{-- Header --}}
    <div class="mb-6 border-b-2 border-slate-800 pb-3 text-center">
        <h1 class="text-xl font-bold uppercase tracking-wide">Financial Check-Up Keluarga — {{ $session->year }}</h1>
        <p class="mt-1 text-sm text-slate-600">
            {{ $profile?->husband_name ?: auth()->user()->name }}
            @if ($profile?->wife_name) &amp; {{ $profile->wife_name }} @endif
            — dicetak {{ now()->format('d/m/Y') }}
        </p>
    </div>

    {{-- I. Neraca --}}
    <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-700">I. Neraca (Kekayaan Bersih)</h2>
    <table class="mb-2 w-full border border-slate-300 text-sm">
        <tbody>
            <tr class="border-b border-slate-200">
                <td class="px-3 py-1.5">Aset Likuid (P3K)</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($neracaSummary['buckets']['likuid']) }}</td>
                <td class="px-3 py-1.5">Total Aktiva</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($neracaSummary['total_assets']) }}</td>
            </tr>
            <tr class="border-b border-slate-200">
                <td class="px-3 py-1.5">Aset Arus Kas (+)</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($neracaSummary['buckets']['arus_kas_plus']) }}</td>
                <td class="px-3 py-1.5">Total Kewajiban</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($neracaSummary['total_liabilities']) }}</td>
            </tr>
            <tr>
                <td class="px-3 py-1.5">Aset Arus Kas (−)</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($neracaSummary['buckets']['arus_kas_minus']) }}</td>
                <td class="px-3 py-1.5 font-bold">KEKAYAAN BERSIH</td>
                <td class="px-3 py-1.5 text-right font-bold">{{ rupiah($neracaSummary['net_worth']) }}</td>
            </tr>
        </tbody>
    </table>
    @if ($neracaSummary['check'])
        <p class="mb-5 text-xs {{ $neracaSummary['check']['status'] === 'ok' ? 'text-emerald-700' : 'text-amber-700' }}">
            Check: target kekayaan bersih {{ rupiah($neracaSummary['check']['target']) }} (usia × income setahun ÷ 10) —
            {{ $neracaSummary['check']['verdict'] }}
        </p>
    @endif

    {{-- Detail neraca (hanya baris berisi) --}}
    @php $filled = $neracaItems->filter(fn ($i) => (float) $i->amount > 0); @endphp
    @if ($filled->isNotEmpty())
        <div class="mb-6 grid grid-cols-2 gap-4">
            <table class="w-full border border-slate-300 text-xs" style="break-inside: avoid;">
                <thead><tr class="bg-slate-100 text-left uppercase"><th class="px-2 py-1" colspan="2">Aset</th></tr></thead>
                <tbody>
                    @foreach ($filled->where('side', 'asset') as $item)
                        <tr class="border-t border-slate-200">
                            <td class="px-2 py-1">{{ $item->name }}</td>
                            <td class="px-2 py-1 text-right">{{ rupiah($item->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <table class="w-full border border-slate-300 text-xs" style="break-inside: avoid;">
                <thead><tr class="bg-slate-100 text-left uppercase"><th class="px-2 py-1" colspan="2">Kewajiban</th></tr></thead>
                <tbody>
                    @foreach ($filled->where('side', 'liability') as $item)
                        <tr class="border-t border-slate-200">
                            <td class="px-2 py-1">{{ $item->name }}</td>
                            <td class="px-2 py-1 text-right">{{ rupiah($item->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- II. Alokasi Aset --}}
    <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-700">II. Alokasi Aset</h2>
    @foreach (\App\Models\AssetAllocation::VARIANTS as $variantKey => $variantLabel)
        @php $rows = ($allocations[$variantKey] ?? collect())->filter(fn ($r) => $r->calc['invested'] > 0 || (float) $r->current_value > 0); @endphp
        @if ($rows->isNotEmpty())
            <p class="mb-1 text-xs font-semibold uppercase text-slate-500">{{ $variantLabel }}</p>
            <table class="mb-4 w-full border border-slate-300 text-xs" style="break-inside: avoid;">
                <thead>
                    <tr class="bg-slate-100 text-left uppercase">
                        <th class="px-2 py-1">Aset</th>
                        <th class="px-2 py-1 text-right">Diinvestasikan</th>
                        <th class="px-2 py-1 text-right">% Teori</th>
                        <th class="px-2 py-1 text-right">Ekspektasi</th>
                        <th class="px-2 py-1 text-right">Riil Sekarang</th>
                        <th class="px-2 py-1 text-right">Pertumbuhan</th>
                        <th class="px-2 py-1 text-right">CAGR</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-t border-slate-200">
                            <td class="px-2 py-1">{{ $row->asset_name }}</td>
                            <td class="px-2 py-1 text-right">{{ rupiah($row->calc['invested']) }}</td>
                            <td class="px-2 py-1 text-right">{{ (float) $row->expected_return_pct }}%</td>
                            <td class="px-2 py-1 text-right">{{ rupiah($row->calc['expected_value']) }}</td>
                            <td class="px-2 py-1 text-right">{{ rupiah($row->current_value) }}</td>
                            <td class="px-2 py-1 text-right">{{ rupiah($row->calc['growth']) }}</td>
                            <td class="px-2 py-1 text-right">{{ $row->calc['cagr'] !== null ? pct($row->calc['cagr']) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach

    {{-- III. DPS --}}
    <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-700">III. Dana Pensiun (DPS)</h2>
    @if (! $dpsResult)
        <p class="mb-5 text-xs text-slate-400">Belum dihitung.</p>
    @else
        <p class="mb-2 text-xs text-slate-600">
            Biaya bulanan {{ rupiah($dpsPlan->monthly_cost_now) }} → saat pensiun {{ rupiah($dpsResult['cost_at_retirement']) }}
            (inflasi {{ (float) $dpsPlan->inflation_pct }}%/thn, return {{ (float) $dpsPlan->return_pct }}%/thn,
            pensiun umur {{ $dpsPlan->retirement_age }}, ekspektasi umur {{ $dpsPlan->life_expectancy }}).
        </p>
        <table class="mb-6 w-full border border-slate-300 text-xs" style="break-inside: avoid;">
            <thead>
                <tr class="bg-slate-100 text-left uppercase">
                    <th class="px-2 py-1">Skenario</th>
                    <th class="px-2 py-1 text-right">Uang Pensiun/bln</th>
                    <th class="px-2 py-1 text-right">Dana Disiapkan</th>
                    <th class="px-2 py-1 text-right">Investasi/bln</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($dpsResult['scenarios'] as $scenario)
                    <tr class="border-t border-slate-200">
                        <td class="px-2 py-1">{{ $scenario['title'] }}</td>
                        <td class="px-2 py-1 text-right">{{ rupiah($scenario['monthly_pension']) }}</td>
                        <td class="px-2 py-1 text-right">{{ rupiah($scenario['corpus']) }}</td>
                        <td class="px-2 py-1 text-right font-semibold">{{ $scenario['monthly_saving'] !== null ? rupiah($scenario['monthly_saving']) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- IV. DPA --}}
    <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-700">IV. Dana Pendidikan Anak (DPA)</h2>
    @if ($dpaResults->isEmpty())
        <p class="mb-5 text-xs text-slate-400">Belum dihitung.</p>
    @else
        @foreach ($dpaResults as $dpa)
            <p class="mb-1 text-xs font-semibold uppercase text-slate-500">
                {{ $dpa['child']->name }} (usia {{ $dpa['child']->ageInYears() }} th)
            </p>
            <table class="mb-4 w-full border border-slate-300 text-xs" style="break-inside: avoid;">
                <thead>
                    <tr class="bg-slate-100 text-left uppercase">
                        <th class="px-2 py-1">Jenjang</th>
                        <th class="px-2 py-1 text-right">Biaya Kini</th>
                        <th class="px-2 py-1 text-right">Biaya YAD</th>
                        <th class="px-2 py-1">Produk</th>
                        <th class="px-2 py-1 text-right">Cicilan/bln</th>
                        <th class="px-2 py-1 text-right">Jml</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dpa['result']['levels'] as $row)
                        <tr class="border-t border-slate-200">
                            <td class="px-2 py-1">{{ $row['level_label'] }} (umur {{ $row['entry_age_years'] }})</td>
                            <td class="px-2 py-1 text-right">{{ rupiah($row['uang_pangkal']) }}</td>
                            <td class="px-2 py-1 text-right">{{ rupiah($row['future_cost']) }}</td>
                            <td class="px-2 py-1">{{ $row['product'] }} ({{ (float) $row['return_pct'] }}%)</td>
                            <td class="px-2 py-1 text-right">{{ rupiah($row['monthly_installment']) }}</td>
                            <td class="px-2 py-1 text-right">{{ $row['installment_count'] }}</td>
                        </tr>
                    @endforeach
                    <tr class="border-t-2 border-slate-400 bg-slate-50 font-semibold">
                        <td class="px-2 py-1">TOTAL</td>
                        <td class="px-2 py-1 text-right">{{ rupiah($dpa['result']['totals']['uang_pangkal']) }}</td>
                        <td class="px-2 py-1 text-right">{{ rupiah($dpa['result']['totals']['future_cost']) }}</td>
                        <td class="px-2 py-1"></td>
                        <td class="px-2 py-1 text-right">{{ rupiah($dpa['result']['totals']['monthly_installment']) }}</td>
                        <td class="px-2 py-1"></td>
                    </tr>
                </tbody>
            </table>
        @endforeach
    @endif

    {{-- V. Imbal Hasil --}}
    <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-700">V. Imbal Hasil Aset</h2>
    @php $filledReturns = $returns->filter(fn ($r) => (float) $r->asset_value > 0 || (float) $r->yearly_return_amount != 0); @endphp
    @if ($filledReturns->isEmpty())
        <p class="mb-5 text-xs text-slate-400">Belum diisi.</p>
    @else
        <table class="mb-2 w-full border border-slate-300 text-xs" style="break-inside: avoid;">
            <thead>
                <tr class="bg-slate-100 text-left uppercase">
                    <th class="px-2 py-1">Produk</th>
                    <th class="px-2 py-1 text-right">Nilai Aset</th>
                    <th class="px-2 py-1 text-right">Hasil Setahun</th>
                    <th class="px-2 py-1 text-right">% Hasil</th>
                    <th class="px-2 py-1">Strategi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($filledReturns as $row)
                    <tr class="border-t border-slate-200">
                        <td class="px-2 py-1">{{ $row->asset_name }}</td>
                        <td class="px-2 py-1 text-right">{{ rupiah($row->asset_value) }}</td>
                        <td class="px-2 py-1 text-right">{{ rupiah($row->yearly_return_amount) }}</td>
                        <td class="px-2 py-1 text-right">
                            {{ (float) $row->asset_value > 0 ? pct((float) $row->yearly_return_amount / (float) $row->asset_value) : '—' }}
                        </td>
                        <td class="px-2 py-1">{{ $row->suggestion ? \App\Models\InvestmentReturn::SUGGESTIONS[$row->suggestion] : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="mb-6 text-xs {{ $roi !== null && $roi >= 0.10 ? 'text-emerald-700' : 'text-amber-700' }}">
            ROI portofolio: {{ $roi !== null ? pct($roi) : '—' }} vs target 10% —
            {{ $roi !== null && $roi >= 0.10 ? 'di atas target.' : 'di bawah target, evaluasi strategi Jual/Beli di atas.' }}
        </p>
    @endif

    <p class="mt-8 text-xs text-slate-400">
        Dicetak dari aplikasi Keuangan Pribadi (Metode Check-Up Keuangan) — {{ now()->format('d/m/Y H:i') }}
    </p>
@endsection
