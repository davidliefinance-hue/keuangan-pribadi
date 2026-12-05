@extends('layouts.app')

@section('title', 'Anggaran Bulanan')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        @include('partials.month-nav', ['routeName' => 'anggaran.index'])

        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('anggaran.salin', ['year' => $year, 'month' => $month]) }}"
                  data-confirm="Anggaran {{ nama_bulan($previousMonth->month) }} {{ $previousMonth->year }} akan disalin ke {{ nama_bulan($month) }} {{ $year }} (menimpa nilai yang sama).">
                @csrf
                <button type="submit" @disabled(! $hasPreviousBudget)
                        class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50">
                    Salin dari {{ nama_bulan($previousMonth->month) }}
                </button>
            </form>
            <a href="{{ route('laporan.anggaran', ['year' => $year, 'month' => $month]) }}"
               class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                Lihat Laporan
            </a>
        </div>
    </div>

    <div class="mb-4 rounded-lg bg-sky-50 px-4 py-2.5 text-xs text-sky-700 ring-1 ring-sky-200">
        <b>Bulanan</b> = anggaran untuk {{ nama_bulan($month) }} {{ $year }} saja.
        <b>Tahunan</b> = isi <u>total setahun</u> — otomatis dibagi 12 dan diterapkan ke seluruh bulan Januari–Desember {{ $year }},
        jadi tidak perlu mengisi ulang di bulan lain. Contoh: gaji tahunan 240 juta → 20 juta/bulan.
    </div>

    <form method="POST" action="{{ route('anggaran.upsert', ['year' => $year, 'month' => $month]) }}">
        @csrf
        @method('PUT')

        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($sections as $section)
                @php
                    $accent = [
                        'income' => 'border-l-emerald-500',
                        'expense' => 'border-l-amber-500',
                        'investment' => 'border-l-sky-500',
                        'debt' => 'border-l-rose-500',
                    ][$section['type']] ?? 'border-l-slate-300';
                @endphp
                <div class="rounded-xl border-l-4 {{ $accent }} bg-white p-4 shadow-sm ring-1 ring-slate-200">
                    <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-600">{{ $section['name'] }}</h3>
                    <div class="space-y-2">
                        @foreach ($section['leaves'] as $leaf)
                            @php
                                $existing = $budgets->get($leaf->id);
                                $isYearly = ($existing->frequency ?? '') === 'yearly';
                                $displayAmount = ! $existing
                                    ? ''
                                    : ($isYearly
                                        ? (int) round($yearSums[$leaf->id] ?? ((float) $existing->amount * 12))
                                        : (int) $existing->amount);
                            @endphp
                            <div class="flex items-center gap-2">
                                <label for="row-{{ $leaf->id }}" class="w-2/5 truncate text-sm text-slate-600" title="{{ $leaf->name }}">
                                    {{ $leaf->name }}
                                    @if ($isYearly)
                                        <span class="block text-[10px] text-sky-600">≈ {{ rupiah(($yearSums[$leaf->id] ?? 0) / 12) }}/bln</span>
                                    @endif
                                </label>
                                <select name="rows[{{ $leaf->id }}][frequency]"
                                        class="freq-select w-28 rounded-md border-slate-300 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    <option value="monthly" @selected(! $isYearly)>Bulanan</option>
                                    <option value="yearly" @selected($isYearly)>Tahunan</option>
                                </select>
                                <input id="row-{{ $leaf->id }}" type="text" inputmode="numeric"
                                       name="rows[{{ $leaf->id }}][amount]"
                                       value="{{ $displayAmount }}"
                                       placeholder="0"
                                       title="{{ $isYearly ? 'Total setahun — otomatis dibagi 12 ke seluruh bulan' : '' }}"
                                       class="money-input flex-1 rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="sticky bottom-0 mt-5 flex justify-end border-t border-slate-200 bg-slate-100/90 py-3 backdrop-blur">
            <button type="submit"
                    class="rounded-md bg-brand-600 px-6 py-2.5 text-sm font-semibold text-white shadow transition hover:bg-brand-700">
                Simpan Anggaran {{ nama_bulan($month) }} {{ $year }}
            </button>
        </div>
    </form>
@endsection
