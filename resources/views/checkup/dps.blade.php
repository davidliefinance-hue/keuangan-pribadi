@extends('layouts.app')

@section('title', 'Dana Pensiun (DPS) '.$session->year)

@section('content')
    @include('checkup._subnav')

    <div class="grid gap-5 xl:grid-cols-[24rem_1fr]">
        {{-- Form input --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200 h-fit">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Asumsi Perhitungan</h3>
            <form method="POST" action="{{ route('checkup.dps.update', $session) }}" class="mt-4 space-y-3.5">
                @csrf
                @method('PUT')

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Biaya Bulanan Sekarang (Rp)</label>
                    <input type="text" inputmode="numeric" name="monthly_cost_now"
                           value="{{ old('monthly_cost_now', (int) $plan->monthly_cost_now ?: '') }}" required
                           class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('monthly_cost_now')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Umur Sekarang</label>
                        <input type="number" name="current_age" value="{{ old('current_age', $plan->current_age) }}" min="17" max="90" required
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Usia Pensiun</label>
                        <input type="number" name="retirement_age" value="{{ old('retirement_age', $plan->retirement_age) }}" min="40" max="90" required
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Umur Maks.</label>
                        <input type="number" name="life_expectancy" value="{{ old('life_expectancy', $plan->life_expectancy) }}" min="50" max="110" required
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    @error('retirement_age')<p class="col-span-3 text-xs text-red-600">{{ $message }}</p>@enderror
                    @error('life_expectancy')<p class="col-span-3 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Tabungan / Investasi Saat Ini (Rp)</label>
                    <input type="text" inputmode="numeric" name="current_savings"
                           value="{{ old('current_savings', (int) $plan->current_savings ?: '') }}"
                           class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <p class="mt-1 text-xs text-slate-400">Nilai tunai di luar rumah yang dihuni & kendaraan yang dipakai.</p>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Inflasi %/thn</label>
                        <input type="number" step="0.1" name="inflation_pct" value="{{ old('inflation_pct', (float) $plan->inflation_pct) }}" min="0" max="50" required
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Return %/thn</label>
                        <input type="number" step="0.1" name="return_pct" value="{{ old('return_pct', (float) $plan->return_pct) }}" min="0.1" max="100" required
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-500">Pengurangan %</label>
                        <input type="number" step="1" name="cost_reduction_pct" value="{{ old('cost_reduction_pct', (float) $plan->cost_reduction_pct) }}" min="0" max="90" required
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                </div>
                <p class="text-xs text-slate-400">
                    % bunga/return harus lebih besar dari % inflasi. Pengurangan = asumsi biaya hidup pensiun lebih hemat
                    (anak mandiri, cicilan lunas).
                </p>

                <button type="submit"
                        class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                    Hitung &amp; Simpan
                </button>
            </form>
        </div>

        {{-- Hasil --}}
        <div>
            @if (! $result)
                <div class="flex h-full min-h-64 items-center justify-center rounded-xl bg-white p-10 text-center shadow-sm ring-1 ring-slate-200">
                    <p class="text-sm text-slate-400">Isi asumsi di samping lalu klik <b>Hitung &amp; Simpan</b> untuk melihat 4 skenario dana pensiun.</p>
                </div>
            @else
                <div class="mb-4 grid grid-cols-3 gap-3">
                    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Waktu ke Pensiun</p>
                        <p class="mt-1 text-lg font-semibold text-slate-800">{{ intdiv($result['months_to_retirement'], 12) }} tahun</p>
                    </div>
                    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Masa Pensiun</p>
                        <p class="mt-1 text-lg font-semibold text-slate-800">{{ intdiv($result['retirement_months'], 12) }} tahun</p>
                    </div>
                    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Biaya/bln saat Pensiun</p>
                        <p class="mt-1 text-lg font-semibold text-amber-600">{{ rupiah($result['cost_at_retirement']) }}</p>
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($result['scenarios'] as $scenario)
                        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200 {{ in_array($scenario['no'], [3, 4]) ? 'border-t-4 border-t-brand-500' : 'border-t-4 border-t-amber-400' }}">
                            <h4 class="font-semibold text-slate-800">{{ $scenario['title'] }}</h4>
                            <p class="mt-0.5 text-xs text-slate-400">{{ $scenario['description'] }}</p>

                            <dl class="mt-4 space-y-2 text-sm">
                                <div class="flex items-center justify-between">
                                    <dt class="text-slate-500">Uang pensiun / bulan</dt>
                                    <dd class="font-medium">{{ rupiah($scenario['monthly_pension']) }}</dd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <dt class="text-slate-500">Dana yang perlu disiapkan</dt>
                                    <dd class="font-bold text-slate-800">{{ rupiah($scenario['corpus']) }}</dd>
                                </div>
                                <div class="flex items-center justify-between border-t border-slate-100 pt-2">
                                    <dt class="text-slate-500">Investasi / bulan mulai sekarang</dt>
                                    <dd class="text-lg font-bold text-brand-700">
                                        {{ $scenario['monthly_saving'] !== null ? rupiah($scenario['monthly_saving']) : '—' }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    @endforeach
                </div>

                <p class="mt-3 text-xs text-slate-400">
                    Rumus identik workbook keuangan: biaya pensiun = biaya sekarang × (1 + inflasi/12)^bulan;
                    dana habis = PV anuitas; dana abadi = biaya setahun ÷ return; setoran = PMT dengan tabungan sekarang sebagai nilai awal.
                </p>
            @endif
        </div>
    </div>
@endsection
