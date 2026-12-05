@extends('layouts.print')

@section('title', 'Cetak Anggaran '.nama_bulan($month).' '.$year)

@section('content')
    @php $t = $report['totals']; @endphp

    <div class="mb-6 border-b-2 border-slate-800 pb-3 text-center">
        <h1 class="text-xl font-bold uppercase tracking-wide">Anggaran: Pemasukan vs Pengeluaran</h1>
        <p class="mt-1 text-sm text-slate-600">{{ auth()->user()->name }} — {{ nama_bulan($month) }} {{ $year }}</p>
    </div>

    {{-- Ringkasan --}}
    <table class="mb-6 w-full border border-slate-300 text-sm">
        <tbody>
            <tr class="border-b border-slate-200">
                <td class="px-3 py-1.5 font-medium">Total Pemasukan (aktual)</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($t['income_actual']) }}</td>
                <td class="px-3 py-1.5 font-medium">Kebutuhan Hidup Riil</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($t['expense_actual']) }}</td>
            </tr>
            <tr class="border-b border-slate-200">
                <td class="px-3 py-1.5 font-medium">Total Pengeluaran</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($t['outflow_actual']) }}</td>
                <td class="px-3 py-1.5 font-medium">Cicilan Utang</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($t['debt_actual']) }}</td>
            </tr>
            <tr>
                <td class="px-3 py-1.5 font-semibold">Saldo +/−</td>
                <td class="px-3 py-1.5 text-right font-semibold {{ $t['balance_actual'] < 0 ? 'text-rose-600' : '' }}">
                    {{ rupiah($t['balance_actual']) }}
                </td>
                <td class="px-3 py-1.5 font-medium">Investasi</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($t['investment_actual']) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- Analisa rasio --}}
    <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-700">Analisa Rasio</h2>
    <table class="mb-6 w-full border border-slate-300 text-sm">
        <thead>
            <tr class="bg-slate-100 text-left text-xs uppercase">
                <th class="px-3 py-1.5">Rasio</th>
                <th class="px-3 py-1.5 text-right">Nilai</th>
                <th class="px-3 py-1.5">Target</th>
                <th class="px-3 py-1.5">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($ratios as $ratio)
                <tr class="border-t border-slate-200">
                    <td class="px-3 py-1.5">{{ $ratio['label'] }}</td>
                    <td class="px-3 py-1.5 text-right font-medium">{{ $ratio['value'] !== null ? pct($ratio['value']) : '—' }}</td>
                    <td class="px-3 py-1.5 text-slate-600">{{ $ratio['target'] }}</td>
                    <td class="px-3 py-1.5">
                        {{ match ($ratio['status']) { 'ok' => 'Sehat', 'warn' => 'Perhatian', 'danger' => 'Bahaya', default => '—' } }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Pemasukan --}}
    <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-700">Pemasukan</h2>
    <table class="mb-5 w-full border border-slate-300 text-sm">
        <thead>
            <tr class="bg-slate-100 text-left text-xs uppercase">
                <th class="px-3 py-1.5">Sumber</th>
                <th class="w-32 px-3 py-1.5 text-right">Anggaran</th>
                <th class="w-32 px-3 py-1.5 text-right">Aktual</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['income']['rows'] as $row)
                @continue($row['budget'] == 0 && $row['actual'] == 0)
                <tr class="border-t border-slate-200">
                    <td class="px-3 py-1">{{ $row['category']->name }}</td>
                    <td class="px-3 py-1 text-right">{{ rupiah($row['budget']) }}</td>
                    <td class="px-3 py-1 text-right">{{ rupiah($row['actual']) }}</td>
                </tr>
            @endforeach
            <tr class="border-t-2 border-slate-400 bg-slate-50 font-semibold">
                <td class="px-3 py-1.5">Total</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($report['income']['budget']) }}</td>
                <td class="px-3 py-1.5 text-right">{{ rupiah($report['income']['actual']) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- Pengeluaran per pos --}}
    <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-700">Pengeluaran per Pos</h2>
    <div class="grid grid-cols-2 gap-4">
        @foreach ($report['groups'] as $group)
            @continue($group['budget'] == 0 && $group['actual'] == 0)
            <table class="w-full border border-slate-300 text-sm" style="break-inside: avoid;">
                <thead>
                    <tr class="bg-slate-100 text-left text-xs uppercase">
                        <th class="px-3 py-1.5">{{ $group['name'] }}</th>
                        <th class="w-28 px-3 py-1.5 text-right">Anggaran</th>
                        <th class="w-28 px-3 py-1.5 text-right">Aktual</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['rows'] as $row)
                        @continue($row['budget'] == 0 && $row['actual'] == 0)
                        <tr class="border-t border-slate-200">
                            <td class="px-3 py-1">{{ $row['category']->name }}</td>
                            <td class="px-3 py-1 text-right">{{ rupiah($row['budget']) }}</td>
                            <td class="px-3 py-1 text-right">{{ rupiah($row['actual']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="border-t-2 border-slate-400 bg-slate-50 font-semibold">
                        <td class="px-3 py-1.5">Total</td>
                        <td class="px-3 py-1.5 text-right">{{ rupiah($group['budget']) }}</td>
                        <td class="px-3 py-1.5 text-right">{{ rupiah($group['actual']) }}</td>
                    </tr>
                </tbody>
            </table>
        @endforeach
    </div>

    <p class="mt-8 text-xs text-slate-400">
        Dicetak dari aplikasi Keuangan Pribadi (Metode Check-Up Keuangan) — {{ now()->format('d/m/Y H:i') }}
    </p>
@endsection
