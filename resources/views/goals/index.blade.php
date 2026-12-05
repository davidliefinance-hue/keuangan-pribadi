@extends('layouts.app')

@section('title', 'Tujuan Keuangan')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="rounded-xl bg-white px-4 py-3 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Total Cicilan Investasi per Bulan (semua tujuan aktif)</p>
            <p class="mt-0.5 text-lg font-semibold text-brand-700">{{ rupiah($totalMonthlySaving) }}</p>
        </div>
        <a href="{{ route('tujuan.create') }}"
           class="rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
            + Tambah Tujuan
        </a>
    </div>

    @if ($goals->isEmpty())
        <div class="rounded-xl bg-white p-10 text-center shadow-sm ring-1 ring-slate-200">
            <p class="font-medium text-slate-600">Belum ada tujuan keuangan.</p>
            <p class="mt-1 text-sm text-slate-400">
                Mulai dari mimpi Anda: NEED atau WANT, jangka pendek sampai panjang — seperti modul Tujuan Keuangan di workbook keuangan.
            </p>
        </div>
    @else
        <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <table id="tabel-tujuan" class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                        <th class="px-3 py-2">Tujuan</th>
                        <th class="px-3 py-2">Kelompok</th>
                        <th class="px-3 py-2">Jangka</th>
                        <th class="px-3 py-2 text-right">Nilai Saat Ini</th>
                        <th class="px-3 py-2 text-right">Nilai Masa Depan</th>
                        <th class="px-3 py-2 text-right">Cicilan / Bulan</th>
                        <th class="px-3 py-2">Produk</th>
                        <th class="px-3 py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($goals as $goal)
                        <tr class="border-t border-slate-100 {{ $goal->is_achieved ? 'opacity-50' : '' }}">
                            <td class="px-3 py-2">
                                <span class="font-medium">{{ $goal->description }}</span>
                                @if ($goal->is_achieved)
                                    <span class="ml-1 rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">TERCAPAI</span>
                                @endif
                                <p class="text-xs text-slate-400">{{ \App\Models\FinancialGoal::NATURES[$goal->nature] }}</p>
                            </td>
                            <td class="px-3 py-2">
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $goal->need_type === 'kebutuhan' ? 'bg-indigo-100 text-indigo-700' : 'bg-pink-100 text-pink-700' }}">
                                    {{ $goal->need_type === 'kebutuhan' ? 'NEED' : 'WANT' }}
                                </span>
                            </td>
                            <td class="px-3 py-2 text-xs text-slate-600" data-order="{{ $goal->target_months }}">
                                {{ \App\Models\FinancialGoal::HORIZONS[$goal->horizon] }}
                                <p class="text-slate-400">{{ $goal->target_months }} bulan</p>
                            </td>
                            <td class="px-3 py-2 text-right" data-order="{{ $goal->amount_today }}">{{ rupiah($goal->amount_today) }}</td>
                            <td class="px-3 py-2 text-right font-medium" data-order="{{ $goal->calc['future_value'] }}">
                                {{ rupiah($goal->calc['future_value']) }}
                            </td>
                            <td class="px-3 py-2 text-right font-semibold text-brand-700" data-order="{{ $goal->calc['monthly_saving'] }}">
                                {{ rupiah($goal->calc['monthly_saving']) }}
                            </td>
                            <td class="px-3 py-2 text-xs text-slate-600">
                                {{ $goal->product ?: '—' }}
                                <p class="text-slate-400">{{ pct($goal->expected_return_pct / 100) }} p.a.</p>
                            </td>
                            <td class="px-3 py-2">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('tujuan.edit', $goal) }}"
                                       class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50">Ubah</a>
                                    <form method="POST" action="{{ route('tujuan.destroy', $goal) }}"
                                          data-confirm="Tujuan '{{ $goal->description }}' akan dihapus.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-slate-400">
            Nilai masa depan dihitung dengan asumsi inflasi {{ pct(\App\Services\GoalCalculator::DEFAULT_INFLATION) }} per tahun;
            cicilan bulanan memakai asumsi imbal hasil otomatis sesuai produk yang disarankan per jangka waktu
            (pendek 4%, menengah 6%, panjang 10% — rumus PMT, sama dengan workbook keuangan).
        </p>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.initDataTable?.('#tabel-tujuan', {
                columnDefs: [{ orderable: false, targets: [7] }],
            });
        });
    </script>
@endpush
