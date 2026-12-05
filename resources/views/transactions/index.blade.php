@extends('layouts.app')

@section('title', 'Transaksi')

@section('content')
    {{-- Filter periode + tombol tambah --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('transaksi.index') }}" class="flex items-center gap-2">
                <select name="month" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected($filter['mode'] === 'month' && $m === $month)>{{ nama_bulan($m) }}</option>
                    @endfor
                </select>
                <select name="year" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @for ($y = now()->year + 1; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                    @endfor
                </select>
                <button type="submit"
                        class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Per Bulan
                </button>
            </form>

            <span class="text-xs text-slate-400">atau rentang:</span>

            <form method="GET" action="{{ route('transaksi.index') }}" class="flex items-center gap-2">
                <input type="date" name="from" value="{{ $filter['from'] }}"
                       class="rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <span class="text-xs text-slate-400">s/d</span>
                <input type="date" name="to" value="{{ $filter['to'] }}"
                       class="rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                <button type="submit"
                        class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Terapkan
                </button>
            </form>

            @if ($filter['mode'] === 'range')
                <a href="{{ route('transaksi.index') }}"
                   class="rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">
                    {{ $filter['label'] }} ✕
                </a>
            @endif
        </div>

        <a href="{{ route('transaksi.create') }}"
           class="rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
            + Catat Transaksi
        </a>
    </div>

    <p class="mb-3 text-sm text-slate-500">
        Menampilkan periode: <span class="font-semibold text-slate-700">{{ $filter['label'] }}</span>
    </p>

    {{-- Ringkasan bulan --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-5">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Pemasukan</p>
            <p class="mt-1 text-lg font-semibold text-emerald-600">{{ rupiah($totals['income']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Pengeluaran</p>
            <p class="mt-1 text-lg font-semibold text-amber-600">{{ rupiah($totals['expense']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Cicilan Utang</p>
            <p class="mt-1 text-lg font-semibold text-rose-600">{{ rupiah($totals['debt']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Investasi</p>
            <p class="mt-1 text-lg font-semibold text-sky-600">{{ rupiah($totals['investment']) }}</p>
        </div>
        <div class="col-span-2 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 lg:col-span-1">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Saldo +/−</p>
            <p class="mt-1 text-lg font-semibold {{ $totals['balance'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                {{ rupiah($totals['balance']) }}
            </p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <table id="tabel-transaksi" class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-3 py-2">Tanggal</th>
                    <th class="px-3 py-2">Kategori</th>
                    <th class="px-3 py-2">Tipe</th>
                    <th class="px-3 py-2 text-right">Nominal</th>
                    <th class="px-3 py-2">Catatan</th>
                    <th class="px-3 py-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transactions as $trx)
                    @php
                        $badge = [
                            'income' => 'bg-emerald-100 text-emerald-700',
                            'expense' => 'bg-amber-100 text-amber-700',
                            'investment' => 'bg-sky-100 text-sky-700',
                            'debt' => 'bg-rose-100 text-rose-700',
                        ][$trx->category->type] ?? 'bg-slate-100 text-slate-600';
                    @endphp
                    <tr class="border-t border-slate-100">
                        <td class="px-3 py-2 whitespace-nowrap" data-order="{{ $trx->date->format('Y-m-d') }}">
                            {{ $trx->date->format('d/m/Y') }}
                        </td>
                        <td class="px-3 py-2">
                            @if ($trx->category->parent)
                                <span class="text-slate-400">{{ $trx->category->parent->name }} ›</span>
                            @endif
                            {{ $trx->category->name }}
                        </td>
                        <td class="px-3 py-2">
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $badge }}">
                                {{ $trx->category->typeLabel() }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-right font-medium whitespace-nowrap" data-order="{{ $trx->amount }}">
                            {{ rupiah($trx->amount) }}
                        </td>
                        <td class="px-3 py-2 text-slate-500">
                            {{ $trx->note }}
                            @if ($trx->isRecurring())
                                @php $seriesTotal = (float) ($recurringTotals[$trx->recurring_group] ?? 0); @endphp
                                <span class="ml-1 inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-sky-100 px-2 py-0.5 text-[10px] font-semibold text-sky-700 ring-1 ring-sky-200"
                                      title="Biaya berulang {{ $trx->recurring_months }} bulan — ini cicilan ke-{{ $trx->recurring_index }}; total seri yang masih tercatat {{ rupiah($seriesTotal) }}">
                                    ↻ Recurring {{ $trx->recurring_index }}/{{ $trx->recurring_months }}
                                </span>
                                <p class="mt-0.5 text-[10px] text-slate-400">
                                    seri {{ $trx->recurring_months }} bln · total tercatat {{ rupiah($seriesTotal) }}
                                </p>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('transaksi.edit', $trx) }}"
                                   class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50">Ubah</a>
                                <form method="POST" action="{{ route('transaksi.destroy', $trx) }}"
                                      data-confirm="Transaksi {{ rupiah($trx->amount) }} ({{ $trx->category->name }}) bulan ini akan dihapus.{{ $trx->isRecurring() ? ' Baris lain dalam seri berulangnya tetap ada.' : '' }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">
                                        Hapus
                                    </button>
                                </form>
                                @if ($trx->isRecurring())
                                    <form method="POST" action="{{ route('transaksi.destroy-seri', $trx->recurring_group) }}"
                                          data-confirm="SELURUH seri berulang {{ $trx->category->name }} ({{ $trx->recurring_months }} transaksi bulanan) akan dihapus.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50"
                                                title="Hapus seluruh seri berulang">
                                            Hapus Seri
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.initDataTable?.('#tabel-transaksi', {
                order: [[0, 'desc']],
                columnDefs: [{ orderable: false, targets: [5] }],
            });
        });
    </script>
@endpush
