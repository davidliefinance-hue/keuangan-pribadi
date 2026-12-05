@extends('layouts.app')

@section('title', 'DPA '.$child->name.' — '.$session->year)

@section('content')
    @include('checkup._subnav')

    <div class="mb-4 flex items-center justify-between">
        <div>
            <h2 class="text-lg font-semibold text-slate-800">Dana Pendidikan: {{ $child->name }}</h2>
            <p class="text-sm text-slate-500">Usia {{ $child->ageInYears() }} tahun ({{ $child->ageInMonths() }} bulan)</p>
        </div>
        <a href="{{ route('checkup.dpa.index', $session) }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">← Semua Anak</a>
    </div>

    <form method="POST" action="{{ route('checkup.dpa.update', ['checkup' => $session, 'child' => $child]) }}">
        @csrf
        @method('PUT')

        <div class="grid gap-4 xl:grid-cols-[22rem_1fr]">
            {{-- Asumsi --}}
            <div class="space-y-4">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-600">Asumsi</h3>
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">Inflasi Pendidikan %/thn</label>
                                <input type="number" step="0.1" name="inflation_pct" value="{{ old('inflation_pct', (float) $plan->inflation_pct) }}" min="0" max="50" required
                                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">Uang Pangkal Siap (bln di depan)</label>
                                <input type="number" name="months_ahead_ready" value="{{ old('months_ahead_ready', $plan->months_ahead_ready) }}" min="1" max="12" required
                                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">Pendek &lt;2th %</label>
                                <input type="number" step="0.1" name="return_short_pct" value="{{ old('return_short_pct', (float) $plan->return_short_pct) }}" min="0" max="100" required
                                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">Menengah 2-4th %</label>
                                <input type="number" step="0.1" name="return_medium_pct" value="{{ old('return_medium_pct', (float) $plan->return_medium_pct) }}" min="0" max="100" required
                                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-500">Panjang ≥5th %</label>
                                <input type="number" step="0.1" name="return_long_pct" value="{{ old('return_long_pct', (float) $plan->return_long_pct) }}" min="0" max="100" required
                                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">Dana Pendidikan yang Sudah Dimiliki (Rp)</label>
                            <input type="text" inputmode="numeric" name="existing_fund"
                                   value="{{ old('existing_fund', (int) $plan->existing_fund ?: '') }}"
                                   class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            <p class="mt-1 text-xs text-slate-400">Dialokasikan otomatis ke jenjang yang jatuh tempo lebih dulu (waterfall).</p>
                        </div>
                    </div>
                </div>

                {{-- Uang pangkal per jenjang --}}
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-600">Uang Pangkal per Jenjang</h3>
                    <div class="space-y-2">
                        <div class="grid grid-cols-[3rem_4.5rem_1fr_1fr] gap-2 text-[11px] font-semibold uppercase text-slate-400">
                            <span>Jenjang</span><span>Umur Masuk</span><span class="text-right">Uang Pangkal</span><span class="text-right">Asuransi Pddk</span>
                        </div>
                        @foreach ($levels as $level)
                            <div class="grid grid-cols-[3rem_4.5rem_1fr_1fr] items-center gap-2">
                                <span class="text-sm font-medium text-slate-600">{{ $level['label'] }}</span>
                                <input type="number" name="levels[{{ $level['key'] }}][entry_age_years]"
                                       value="{{ old('levels.'.$level['key'].'.entry_age_years', $level['entry_age_years']) }}" min="1" max="40" required
                                       class="rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                <input type="text" inputmode="numeric" name="levels[{{ $level['key'] }}][uang_pangkal]"
                                       value="{{ old('levels.'.$level['key'].'.uang_pangkal', (int) $level['uang_pangkal'] ?: '') }}" placeholder="0"
                                       class="money-input rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                <input type="text" inputmode="numeric" name="levels[{{ $level['key'] }}][insurance_value]"
                                       value="{{ old('levels.'.$level['key'].'.insurance_value', (int) $level['insurance_value'] ?: '') }}" placeholder="0"
                                       class="money-input rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-slate-400">Isi 0 / kosongkan jenjang yang tidak direncanakan. Nilai dalam Rupiah penuh (bukan ribuan).</p>
                </div>

                <button type="submit"
                        class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                    Hitung &amp; Simpan
                </button>
            </div>

            {{-- Hasil --}}
            <div>
                @if (! $result)
                    <div class="flex h-full min-h-64 items-center justify-center rounded-xl bg-white p-10 text-center shadow-sm ring-1 ring-slate-200">
                        <p class="text-sm text-slate-400">Isi asumsi dan uang pangkal lalu klik <b>Hitung &amp; Simpan</b>.</p>
                    </div>
                @else
                    <div class="mb-4 grid grid-cols-3 gap-3">
                        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Total Biaya (nilai yad)</p>
                            <p class="mt-1 text-lg font-semibold text-slate-800">{{ rupiah($result['totals']['future_cost']) }}</p>
                        </div>
                        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Perlu Disiapkan</p>
                            <p class="mt-1 text-lg font-semibold text-amber-600">{{ rupiah($result['totals']['remaining_need']) }}</p>
                        </div>
                        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Total Cicilan / Bulan</p>
                            <p class="mt-1 text-lg font-semibold text-brand-700">{{ rupiah($result['totals']['monthly_installment']) }}</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                        <table class="w-full min-w-[52rem] text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                    <th class="px-2 py-2">Jenjang</th>
                                    <th class="px-2 py-2 text-right">Masuk (bln lagi)</th>
                                    <th class="px-2 py-2 text-right">Dana Siap (bln lagi)</th>
                                    <th class="px-2 py-2 text-right">Biaya Saat Ini</th>
                                    <th class="px-2 py-2 text-right">Biaya YAD</th>
                                    <th class="px-2 py-2">Produk Disarankan</th>
                                    <th class="px-2 py-2 text-right">Dari Dana Existing</th>
                                    <th class="px-2 py-2 text-right">Cicilan / Bulan</th>
                                    <th class="px-2 py-2 text-right">Jml Cicilan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($result['levels'] as $row)
                                    <tr class="border-t border-slate-100 {{ $row['months_to_pay'] === 0 && $row['remaining_need'] > 0 ? 'bg-rose-50/60' : '' }}">
                                        <td class="px-2 py-2 font-medium">{{ $row['level_label'] }}
                                            <span class="text-xs text-slate-400">(umur {{ $row['entry_age_years'] }})</span>
                                        </td>
                                        <td class="px-2 py-2 text-right">{{ $row['months_to_entry'] }}</td>
                                        <td class="px-2 py-2 text-right">{{ $row['months_to_pay'] }}</td>
                                        <td class="px-2 py-2 text-right text-slate-500">{{ rupiah($row['uang_pangkal']) }}</td>
                                        <td class="px-2 py-2 text-right font-medium">{{ rupiah($row['future_cost']) }}</td>
                                        <td class="px-2 py-2">
                                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ ['short' => 'bg-emerald-100 text-emerald-700', 'medium' => 'bg-amber-100 text-amber-700', 'long' => 'bg-sky-100 text-sky-700'][$row['horizon']] }}">
                                                {{ $row['product'] }} ({{ (float) $row['return_pct'] }}%)
                                            </span>
                                        </td>
                                        <td class="px-2 py-2 text-right text-slate-500">{{ rupiah($row['allocated_fund']) }}</td>
                                        <td class="px-2 py-2 text-right font-semibold text-brand-700">
                                            {{ rupiah($row['monthly_installment']) }}
                                            @if ($row['months_to_pay'] === 0 && $row['remaining_need'] > 0)
                                                <p class="text-[10px] font-medium text-rose-600">bayar sekarang</p>
                                            @endif
                                        </td>
                                        <td class="px-2 py-2 text-right">{{ $row['installment_count'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="border-t-2 border-slate-200 bg-slate-50 font-semibold">
                                    <td class="px-2 py-2.5" colspan="3">TOTAL</td>
                                    <td class="px-2 py-2.5 text-right">{{ rupiah($result['totals']['uang_pangkal']) }}</td>
                                    <td class="px-2 py-2.5 text-right">{{ rupiah($result['totals']['future_cost']) }}</td>
                                    <td class="px-2 py-2.5"></td>
                                    <td class="px-2 py-2.5"></td>
                                    <td class="px-2 py-2.5 text-right text-brand-700">{{ rupiah($result['totals']['monthly_installment']) }}</td>
                                    <td class="px-2 py-2.5"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    @if ($result['fund_left'] > 0.01)
                        <p class="mt-2 rounded-md bg-emerald-50 px-3 py-2 text-xs text-emerald-700 ring-1 ring-emerald-200">
                            Dana existing masih tersisa {{ rupiah($result['fund_left']) }} setelah menutup semua kebutuhan — bisa dialihkan ke tujuan lain.
                        </p>
                    @endif
                @endif
            </div>
        </div>
    </form>
@endsection
