@extends('layouts.app')

@section('title', 'Kalkulator KPR')

@section('content')
    <div class="grid gap-5 lg:grid-cols-2">
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Beli Rumah dengan KPR</h3>
            <p class="mt-1 text-xs text-slate-400">
                Aturan umum: total cicilan maksimal sepertiga penghasilan bulanan.
            </p>

            <form method="GET" action="{{ route('kalkulator.kpr') }}" class="mt-4 space-y-4">
                <input type="hidden" name="hitung" value="1">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Penghasilan Bulanan (Rp)</label>
                    <input type="text" inputmode="numeric" name="monthly_income"
                           value="{{ old('monthly_income', $input['monthly_income'] ? (int) $input['monthly_income'] : '') }}" required
                           class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('monthly_income')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Cicilan Berjalan Saat Ini (Rp)</label>
                    <input type="text" inputmode="numeric" name="existing_installment"
                           value="{{ old('existing_installment', $input['existing_installment'] ? (int) $input['existing_installment'] : '') }}"
                           class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Jangka Waktu (tahun)</label>
                        <input type="number" name="tenor_years" value="{{ old('tenor_years', $input['tenor_years']) }}" min="1" max="35" required
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Suku Bunga (% p.a.)</label>
                        <input type="number" step="0.1" name="annual_rate_pct" value="{{ old('annual_rate_pct', $input['annual_rate_pct']) }}" min="0" max="50" required
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                </div>
                <div class="grid grid-cols-[1fr_7rem] gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Harga Rumah Incaran (Rp) <span class="text-slate-400">(opsional)</span></label>
                        <input type="text" inputmode="numeric" name="house_price"
                               value="{{ old('house_price', $input['house_price'] ? (int) $input['house_price'] : '') }}"
                               class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">DP (%)</label>
                        <input type="number" step="0.5" min="0" max="95" name="dp_percent"
                               value="{{ old('dp_percent', $input['dp_percent']) }}" placeholder="mis. 20"
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    </div>
                </div>
                <p class="text-xs text-slate-400 -mt-2">
                    Isi DP dalam persen dari harga rumah (mis. 20 = uang muka 20%). Kosongkan untuk otomatis memakai DP minimal yang aman.
                </p>
                <button type="submit"
                        class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                    Hitung
                </button>
            </form>
        </div>

        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Hasil Perhitungan</h3>

            @if (! $result)
                <p class="mt-6 text-sm text-slate-400">Isi formulir di samping lalu klik <b>Hitung</b>.</p>
            @else
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <dt class="text-slate-500">Cicilan maksimal (⅓ penghasilan)</dt>
                        <dd class="font-semibold">{{ rupiah($result['max_installment']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <dt class="text-slate-500">Sisa kemampuan cicilan KPR baru</dt>
                        <dd class="font-semibold">{{ rupiah($result['available_installment']) }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                        <dt class="text-slate-500">Plafon KPR maksimal</dt>
                        <dd class="text-lg font-bold text-brand-700">{{ rupiah($result['max_loan']) }}</dd>
                    </div>

                    @if ($result['house_price'])
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <dt class="text-slate-500">Harga rumah incaran</dt>
                            <dd class="font-semibold">{{ rupiah($result['house_price']) }}</dd>
                        </div>
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <dt class="text-slate-500">
                                Uang muka (DP)
                                @if ($result['dp_percent'] !== null)
                                    — {{ (float) $result['dp_percent'] }}%
                                @else
                                    — otomatis (minimal aman)
                                @endif
                            </dt>
                            <dd class="font-semibold">{{ rupiah($result['required_dp']) }}</dd>
                        </div>
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <dt class="text-slate-500">Nominal KPR (pokok pinjaman)</dt>
                            <dd class="font-semibold">{{ rupiah($result['actual_loan']) }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">Estimasi cicilan per bulan</dt>
                            <dd class="font-semibold {{ $result['fits'] ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ rupiah($result['actual_installment']) }}
                            </dd>
                        </div>
                    @endif
                </dl>

                @if ($result['house_price'])
                    @if ($result['fits'])
                        <div class="mt-4 rounded-md bg-emerald-50 px-3 py-2 text-xs text-emerald-700 ring-1 ring-emerald-200">
                            ✓ Cicilan masih dalam batas kemampuan (maksimal {{ rupiah($result['available_installment']) }}/bulan).
                        </div>
                    @else
                        <div class="mt-4 rounded-md bg-rose-50 px-3 py-2 text-xs text-rose-700 ring-1 ring-rose-200">
                            ✗ Cicilan {{ rupiah($result['actual_installment']) }}/bulan <b>melebihi kemampuan</b>
                            ({{ rupiah($result['available_installment']) }}/bulan).
                            Agar aman, DP minimal {{ rupiah($result['min_dp']) }}
                            (≈ {{ number_format($result['min_dp_percent'], 1, ',', '.') }}% dari harga rumah) —
                            atau pilih rumah dengan harga lebih rendah / tenor lebih panjang.
                        </div>
                    @endif
                @endif

                @if ($result['available_installment'] <= 0)
                    <div class="mt-4 rounded-md bg-rose-50 px-3 py-2 text-xs text-rose-700 ring-1 ring-rose-200">
                        Cicilan berjalan sudah melebihi sepertiga penghasilan — belum aman menambah KPR baru.
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
