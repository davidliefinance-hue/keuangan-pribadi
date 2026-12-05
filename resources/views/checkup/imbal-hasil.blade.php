@extends('layouts.app')

@section('title', 'Imbal Hasil Aset '.$session->year)

@section('content')
    @include('checkup._subnav')

    {{-- Ringkasan ROI --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Total Nilai Aset</p>
            <p class="mt-1 text-lg font-semibold text-slate-800">{{ rupiah($totalValue) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Imbal Hasil Setahun</p>
            <p class="mt-1 text-lg font-semibold {{ $totalReturn >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ rupiah($totalReturn) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">ROI Portofolio</p>
            <p class="mt-1 text-lg font-semibold text-slate-800">{{ $roi !== null ? pct($roi) : '—' }}</p>
        </div>
        <div class="rounded-xl p-4 shadow-sm ring-1 {{ $roi === null ? 'bg-white ring-slate-200' : ($roi >= $targetRoi ? 'bg-emerald-50 ring-emerald-200' : 'bg-amber-50 ring-amber-200') }}">
            <p class="text-xs font-medium uppercase tracking-wide {{ $roi === null ? 'text-slate-400' : ($roi >= $targetRoi ? 'text-emerald-600' : 'text-amber-600') }}">
                vs Target {{ pct($targetRoi) }}
            </p>
            <p class="mt-1 text-sm font-semibold {{ $roi === null ? 'text-slate-500' : ($roi >= $targetRoi ? 'text-emerald-700' : 'text-amber-700') }}">
                @if ($roi === null)
                    Belum ada data
                @elseif ($roi >= $targetRoi)
                    Di Atas Target — pertahankan strategi
                @else
                    Di Bawah Target — evaluasi produk yang ROI-nya rendah (saran: Jual), tambah yang berkinerja baik (Beli)
                @endif
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('checkup.imbal-hasil.update', $session) }}">
        @csrf
        @method('PUT')

        <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <table class="w-full min-w-[56rem] text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="px-2 py-2">Produk / Aset</th>
                        <th class="w-40 px-2 py-2 text-right">Nilai Aset (Rp)</th>
                        <th class="w-40 px-2 py-2 text-right">Imbal Hasil Setahun (Rp)</th>
                        <th class="w-36 px-2 py-2">Jenis Hasil</th>
                        <th class="w-24 px-2 py-2 text-right">% Hasil</th>
                        <th class="w-32 px-2 py-2">Strategi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php
                            $pctReturn = (float) $row->asset_value > 0
                                ? (float) $row->yearly_return_amount / (float) $row->asset_value
                                : null;
                        @endphp
                        <tr class="border-t border-slate-100">
                            <td class="px-2 py-1.5 text-slate-600">{{ $row->asset_name }}</td>
                            <td class="px-2 py-1.5">
                                <input type="text" inputmode="numeric" name="rows[{{ $row->id }}][asset_value]"
                                       value="{{ (int) $row->asset_value ?: '' }}" placeholder="0"
                                       class="money-input w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </td>
                            <td class="px-2 py-1.5">
                                <input type="text" inputmode="numeric" name="rows[{{ $row->id }}][yearly_return_amount]"
                                       value="{{ (int) $row->yearly_return_amount ?: '' }}" placeholder="0"
                                       class="money-input w-full rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </td>
                            <td class="px-2 py-1.5">
                                <select name="rows[{{ $row->id }}][return_type]"
                                        class="w-full rounded-md border-slate-300 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    @foreach (\App\Models\InvestmentReturn::RETURN_TYPES as $key => $label)
                                        <option value="{{ $key }}" @selected($row->return_type === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2 py-1.5 text-right font-medium {{ $pctReturn === null ? 'text-slate-400' : ($pctReturn >= 0.10 ? 'text-emerald-600' : ($pctReturn >= 0 ? 'text-amber-600' : 'text-rose-600')) }}">
                                {{ $pctReturn !== null ? pct($pctReturn) : '—' }}
                            </td>
                            <td class="px-2 py-1.5">
                                <select name="rows[{{ $row->id }}][suggestion]"
                                        class="w-full rounded-md border-slate-300 text-xs shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    <option value="">—</option>
                                    @foreach (\App\Models\InvestmentReturn::SUGGESTIONS as $key => $label)
                                        <option value="{{ $key }}" @selected($row->suggestion === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="sticky bottom-0 mt-4 flex justify-end border-t border-slate-200 bg-slate-100/90 py-3 backdrop-blur">
            <button type="submit"
                    class="rounded-md bg-brand-600 px-6 py-2.5 text-sm font-semibold text-white shadow transition hover:bg-brand-700">
                Simpan Imbal Hasil
            </button>
        </div>
    </form>
@endsection
