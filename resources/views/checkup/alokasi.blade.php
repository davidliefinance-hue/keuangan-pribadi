@extends('layouts.app')

@section('title', 'Alokasi Aset '.$session->year)

@section('content')
    @include('checkup._subnav')

    {{-- Tab varian --}}
    <div class="mb-4 flex gap-1 rounded-lg bg-slate-200/70 p-1 w-fit">
        @foreach (\App\Models\AssetAllocation::VARIANTS as $key => $label)
            <a href="{{ route('checkup.alokasi.edit', ['checkup' => $session, 'variant' => $key]) }}"
               class="rounded-md px-3.5 py-1.5 text-sm font-medium transition {{ $variant === $key ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    {{-- Ringkasan --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Total Diinvestasikan</p>
            <p class="mt-1 text-lg font-semibold text-slate-800">{{ rupiah($totals['invested']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Ekspektasi (Teori)</p>
            <p class="mt-1 text-lg font-semibold text-sky-600">{{ rupiah($totals['expected']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Nilai Sekarang (Riil)</p>
            <p class="mt-1 text-lg font-semibold text-slate-800">{{ rupiah($totals['current']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Pertumbuhan</p>
            <p class="mt-1 text-lg font-semibold {{ $totals['growth'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                {{ rupiah($totals['growth']) }}
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('checkup.alokasi.update', ['checkup' => $session, 'variant' => $variant]) }}">
        @csrf
        @method('PUT')

        <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <table class="w-full min-w-[64rem] text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="px-2 py-2">Aset</th>
                        <th class="w-32 px-2 py-2 text-right">{{ $variant === 'tahun_ini' ? 'Nilai Awal Tahun' : 'Investasi Awal' }}</th>
                        <th class="w-32 px-2 py-2 text-right">Top Up</th>
                        @if ($variant === 'sejak_awal')
                            <th class="w-20 px-2 py-2 text-right">Thn Beli</th>
                        @endif
                        <th class="w-20 px-2 py-2 text-right">% Teori</th>
                        <th class="w-32 px-2 py-2 text-right">Ekspektasi Rp</th>
                        <th class="w-32 px-2 py-2 text-right">Nilai Sekarang</th>
                        <th class="w-28 px-2 py-2 text-right">Pertumbuhan</th>
                        <th class="w-24 px-2 py-2 text-right">CAGR</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr class="border-t border-slate-100">
                            <td class="px-2 py-1.5 text-slate-600">{{ $row->asset_name }}</td>
                            <td class="px-2 py-1.5">
                                <input type="text" inputmode="numeric" name="rows[{{ $row->id }}][initial_amount]"
                                       value="{{ (int) $row->initial_amount ?: '' }}" placeholder="0"
                                       class="money-input w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </td>
                            <td class="px-2 py-1.5">
                                <input type="text" inputmode="numeric" name="rows[{{ $row->id }}][top_up_amount]"
                                       value="{{ (int) $row->top_up_amount ?: '' }}" placeholder="0"
                                       class="money-input w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </td>
                            @if ($variant === 'sejak_awal')
                                <td class="px-2 py-1.5">
                                    <input type="number" name="rows[{{ $row->id }}][purchase_year]"
                                           value="{{ $row->purchase_year }}" min="1950" max="2100" placeholder="—"
                                           class="w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                </td>
                            @endif
                            <td class="px-2 py-1.5">
                                <input type="number" step="0.1" name="rows[{{ $row->id }}][expected_return_pct]"
                                       value="{{ (float) $row->expected_return_pct ?: '' }}" min="0" max="100"
                                       class="w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </td>
                            <td class="px-2 py-1.5 text-right text-sky-700">{{ rupiah($row->calc['expected_value']) }}</td>
                            <td class="px-2 py-1.5">
                                <input type="text" inputmode="numeric" name="rows[{{ $row->id }}][current_value]"
                                       value="{{ (int) $row->current_value ?: '' }}" placeholder="0"
                                       class="money-input w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </td>
                            <td class="px-2 py-1.5 text-right {{ $row->calc['growth'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ rupiah($row->calc['growth']) }}
                            </td>
                            <td class="px-2 py-1.5 text-right text-slate-600">
                                {{ $row->calc['cagr'] !== null ? pct($row->calc['cagr']) : '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="mt-2 text-xs text-slate-400">
            {{ $variant === 'sejak_awal'
                ? 'Lama investasi dihitung otomatis dari tahun beli sampai tahun check-up. Ekspektasi = (investasi awal + top up) × (1 + % teori) ^ lama investasi.'
                : 'Varian tahun ini menghitung pertumbuhan selama 1 tahun terakhir: nilai awal tahun + top up vs nilai sekarang.' }}
        </p>

        <div class="sticky bottom-0 mt-4 flex justify-end border-t border-slate-200 bg-slate-100/90 py-3 backdrop-blur">
            <button type="submit"
                    class="rounded-md bg-brand-600 px-6 py-2.5 text-sm font-semibold text-white shadow transition hover:bg-brand-700">
                Simpan Alokasi Aset
            </button>
        </div>
    </form>
@endsection
