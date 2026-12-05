@extends('layouts.app')

@section('title', 'Analisa Rasio Keuangan')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        @include('partials.month-nav', ['routeName' => 'laporan.rasio'])
        <a href="{{ route('laporan.anggaran', ['year' => $year, 'month' => $month]) }}"
           class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
            Laporan Anggaran vs Aktual
        </a>
    </div>

    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Pemasukan</p>
            <p class="mt-1 text-lg font-semibold text-emerald-600">{{ rupiah($totals['income_actual']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Kebutuhan Hidup</p>
            <p class="mt-1 text-lg font-semibold text-amber-600">{{ rupiah($totals['expense_actual']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Cicilan Utang</p>
            <p class="mt-1 text-lg font-semibold text-rose-600">{{ rupiah($totals['debt_actual']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Investasi</p>
            <p class="mt-1 text-lg font-semibold text-sky-600">{{ rupiah($totals['investment_actual']) }}</p>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        @foreach ($ratios as $ratio)
            @php
                [$badge, $bar] = match ($ratio['status']) {
                    'ok' => ['bg-emerald-100 text-emerald-700', 'bg-emerald-500'],
                    'warn' => ['bg-amber-100 text-amber-700', 'bg-amber-500'],
                    'danger' => ['bg-rose-100 text-rose-700', 'bg-rose-500'],
                    default => ['bg-slate-100 text-slate-500', 'bg-slate-300'],
                };
                $statusLabel = match ($ratio['status']) {
                    'ok' => 'Sehat', 'warn' => 'Perhatian', 'danger' => 'Bahaya', default => 'Belum ada data',
                };
                $width = $ratio['value'] !== null ? min(abs($ratio['value']) * 100, 100) : 0;
            @endphp
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-slate-800">{{ $ratio['label'] }}</h3>
                        <p class="mt-0.5 text-xs text-slate-400">{{ $ratio['formula'] }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $badge }}">{{ $statusLabel }}</span>
                </div>

                <p class="mt-3 text-2xl font-bold text-slate-800">
                    {{ $ratio['value'] !== null ? pct($ratio['value']) : '—' }}
                </p>

                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full {{ $bar }}" style="width: {{ $width }}%"></div>
                </div>

                <p class="mt-3 text-xs font-medium text-slate-500">Target: {{ $ratio['target'] }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ $ratio['advice'] }}</p>
            </div>
        @endforeach
    </div>
@endsection
