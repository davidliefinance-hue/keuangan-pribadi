@extends('layouts.app')

@section('title', 'Laporan Anggaran vs Aktual')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        @include('partials.month-nav', ['routeName' => 'laporan.anggaran'])

        <div class="flex items-center gap-2">
            <a href="{{ route('anggaran.index', ['year' => $year, 'month' => $month]) }}"
               class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Ubah Anggaran</a>
            <a href="{{ route('cetak.anggaran', ['year' => $year, 'month' => $month]) }}"
               class="rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">Cetak Anggaran</a>
        </div>
    </div>

    @php $t = $report['totals']; @endphp

    {{-- Ringkasan --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Pemasukan</p>
            <p class="mt-1 text-lg font-semibold text-emerald-600">{{ rupiah($t['income_actual']) }}</p>
            <p class="text-xs text-slate-400">Anggaran: {{ rupiah($t['income_budget']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Total Pengeluaran</p>
            <p class="mt-1 text-lg font-semibold text-amber-600">{{ rupiah($t['outflow_actual']) }}</p>
            <p class="text-xs text-slate-400">Anggaran: {{ rupiah($t['outflow_budget']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Saldo Aktual</p>
            <p class="mt-1 text-lg font-semibold {{ $t['balance_actual'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                {{ rupiah($t['balance_actual']) }}
            </p>
            <p class="text-xs text-slate-400">Rencana: {{ rupiah($t['balance_budget']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Investasi</p>
            <p class="mt-1 text-lg font-semibold text-sky-600">{{ rupiah($t['investment_actual']) }}</p>
            <p class="text-xs text-slate-400">Anggaran: {{ rupiah($t['investment_budget']) }}</p>
        </div>
    </div>

    {{-- Pemasukan --}}
    <div class="mb-4 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-4 py-2.5">Pemasukan</th>
                    <th class="w-36 px-4 py-2.5 text-right">Anggaran</th>
                    <th class="w-36 px-4 py-2.5 text-right">Aktual</th>
                    <th class="w-36 px-4 py-2.5 text-right">Selisih</th>
                    <th class="w-24 px-4 py-2.5 text-right">%</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['income']['rows'] as $row)
                    @continue($row['budget'] == 0 && $row['actual'] == 0)
                    <tr class="border-t border-slate-100">
                        <td class="px-4 py-2">{{ $row['category']->name }}</td>
                        <td class="px-4 py-2 text-right text-slate-500">{{ rupiah($row['budget']) }}</td>
                        <td class="px-4 py-2 text-right font-medium">{{ rupiah($row['actual']) }}</td>
                        <td class="px-4 py-2 text-right {{ $row['actual'] >= $row['budget'] ? 'text-emerald-600' : 'text-slate-500' }}">
                            {{ rupiah($row['actual'] - $row['budget']) }}
                        </td>
                        <td class="px-4 py-2 text-right text-slate-500">{{ $row['pct'] !== null ? pct($row['pct']) : '—' }}</td>
                    </tr>
                @endforeach
                <tr class="border-t-2 border-slate-200 bg-emerald-50/50 font-semibold">
                    <td class="px-4 py-2.5">Total Pemasukan</td>
                    <td class="px-4 py-2.5 text-right">{{ rupiah($report['income']['budget']) }}</td>
                    <td class="px-4 py-2.5 text-right">{{ rupiah($report['income']['actual']) }}</td>
                    <td class="px-4 py-2.5 text-right" colspan="2"></td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Per pos pengeluaran --}}
    @foreach ($report['groups'] as $group)
        @continue($group['budget'] == 0 && $group['actual'] == 0)
        @php
            $over = $group['type'] !== 'income' && $group['actual'] > $group['budget'] && $group['budget'] > 0;
        @endphp
        <div class="mb-4 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="px-4 py-2.5">{{ $group['name'] }}</th>
                        <th class="w-36 px-4 py-2.5 text-right">Anggaran</th>
                        <th class="w-36 px-4 py-2.5 text-right">Aktual</th>
                        <th class="w-36 px-4 py-2.5 text-right">Sisa Anggaran</th>
                        <th class="w-24 px-4 py-2.5 text-right">Terpakai</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($group['rows'] as $row)
                        @continue($row['budget'] == 0 && $row['actual'] == 0)
                        <tr class="border-t border-slate-100">
                            <td class="px-4 py-2">
                                {{ $row['category']->name }}
                                @if ($row['frequency'] === 'yearly')
                                    <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500">tahunan</span>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-right text-slate-500">{{ rupiah($row['budget']) }}</td>
                            <td class="px-4 py-2 text-right font-medium">{{ rupiah($row['actual']) }}</td>
                            <td class="px-4 py-2 text-right {{ $row['diff'] < 0 ? 'text-rose-600 font-medium' : 'text-slate-500' }}">
                                {{ rupiah($row['diff']) }}
                            </td>
                            <td class="px-4 py-2 text-right {{ $row['pct'] !== null && $row['pct'] > 1 ? 'text-rose-600 font-medium' : 'text-slate-500' }}">
                                {{ $row['pct'] !== null ? pct($row['pct']) : '—' }}
                            </td>
                        </tr>
                    @endforeach
                    <tr class="border-t-2 border-slate-200 font-semibold {{ $over ? 'bg-rose-50/60' : 'bg-slate-50/60' }}">
                        <td class="px-4 py-2.5">Total {{ $group['name'] }} @if ($over)<span class="ml-1 text-xs font-medium text-rose-600">melebihi anggaran</span>@endif</td>
                        <td class="px-4 py-2.5 text-right">{{ rupiah($group['budget']) }}</td>
                        <td class="px-4 py-2.5 text-right">{{ rupiah($group['actual']) }}</td>
                        <td class="px-4 py-2.5 text-right {{ $group['budget'] - $group['actual'] < 0 ? 'text-rose-600' : '' }}">
                            {{ rupiah($group['budget'] - $group['actual']) }}
                        </td>
                        <td class="px-4 py-2.5 text-right">
                            {{ $group['budget'] > 0 ? pct($group['actual'] / $group['budget']) : '—' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endforeach

    @if ($t['income_budget'] == 0 && $t['income_actual'] == 0 && $t['outflow_budget'] == 0 && $t['outflow_actual'] == 0)
        <div class="rounded-xl bg-white p-8 text-center text-sm text-slate-500 shadow-sm ring-1 ring-slate-200">
            Belum ada anggaran maupun transaksi pada {{ nama_bulan($month) }} {{ $year }}.
            <a href="{{ route('anggaran.index', ['year' => $year, 'month' => $month]) }}" class="font-medium text-brand-600">Isi anggaran</a>
            atau
            <a href="{{ route('transaksi.create') }}" class="font-medium text-brand-600">catat transaksi</a> dulu.
        </div>
    @endif
@endsection
