@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">
            Ringkasan
            <span class="font-semibold text-slate-700">
                {{ $mode === 'year' ? 'Tahun '.$year : nama_bulan($month).' '.$year }}
            </span>
            — halo, <span class="font-medium text-slate-700">{{ auth()->user()->name }}</span> 👋
        </p>

        <div class="flex flex-wrap items-center gap-2">
            {{-- Toggle mode bulanan / tahunan --}}
            <div class="flex rounded-lg bg-slate-200/70 p-0.5 text-sm font-medium">
                <a href="{{ route('dashboard', ['mode' => 'month', 'year' => $year, 'month' => $month]) }}"
                   class="rounded-md px-3 py-1 transition {{ $mode === 'month' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                    Bulanan
                </a>
                <a href="{{ route('dashboard', ['mode' => 'year', 'year' => $year]) }}"
                   class="rounded-md px-3 py-1 transition {{ $mode === 'year' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                    Tahunan
                </a>
            </div>

            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                <input type="hidden" name="mode" value="{{ $mode }}">
                @if ($mode === 'month')
                    <select name="month" onchange="this.form.submit()"
                            class="rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        @for ($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" @selected($m === $month)>{{ nama_bulan($m) }}</option>
                        @endfor
                    </select>
                @endif
                <select name="year" onchange="this.form.submit()"
                        class="rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @for ($y = now()->year + 1; $y >= now()->year - 5; $y--)
                        <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                    @endfor
                </select>
                @if ($mode === 'year' ? $year !== now()->year : ($year !== now()->year || $month !== now()->month))
                    <a href="{{ route('dashboard', ['mode' => $mode]) }}"
                       class="rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100">
                        {{ $mode === 'year' ? 'Tahun ini' : 'Bulan ini' }}
                    </a>
                @endif
            </form>
        </div>
    </div>

    {{-- Peringatan kesehatan keuangan --}}
    @if (count($healthWarnings))
        <div class="mb-5 overflow-hidden rounded-xl border-l-4 {{ collect($healthWarnings)->contains('severity', 'danger') ? 'border-l-rose-500' : 'border-l-amber-500' }} bg-white shadow-sm ring-1 ring-slate-200">
            <div class="flex items-center gap-2.5 border-b border-slate-100 bg-slate-50/60 px-5 py-3">
                <svg class="h-5 w-5 shrink-0 {{ collect($healthWarnings)->contains('severity', 'danger') ? 'text-rose-500' : 'text-amber-500' }}"
                     fill="currentColor" viewBox="0 0 24 24">
                    <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003ZM12 8.25a.75.75 0 0 1 .75.75v3.75a.75.75 0 0 1-1.5 0V9a.75.75 0 0 1 .75-.75Zm0 8.25a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Z" clip-rule="evenodd"/>
                </svg>
                <h3 class="text-sm font-semibold text-slate-800">Peringatan Kesehatan Keuangan</h3>
                <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-bold text-rose-700">{{ count($healthWarnings) }}</span>
                <span class="ml-auto text-xs text-slate-400">{{ $mode === 'year' ? 'Tahun '.$year : nama_bulan($month).' '.$year }}</span>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($healthWarnings as $warning)
                    <li class="flex items-start gap-3 px-5 py-3">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 {{ $warning['severity'] === 'danger' ? 'text-rose-500' : 'text-amber-500' }}"
                             fill="currentColor" viewBox="0 0 24 24">
                            <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003ZM12 8.25a.75.75 0 0 1 .75.75v3.75a.75.75 0 0 1-1.5 0V9a.75.75 0 0 1 .75-.75Zm0 8.25a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Z" clip-rule="evenodd"/>
                        </svg>
                        <div>
                            <p class="text-sm font-semibold {{ $warning['severity'] === 'danger' ? 'text-rose-700' : 'text-amber-700' }}">
                                {{ $warning['title'] }}
                            </p>
                            <p class="mt-0.5 text-sm text-slate-600">{{ $warning['message'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @elseif ($totals['income_actual'] > 0 || $totals['outflow_actual'] > 0)
        <div class="mb-5 flex items-center gap-2 rounded-xl bg-emerald-50 px-5 py-3 text-sm font-medium text-emerald-700 ring-1 ring-emerald-200">
            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm13.36-1.814a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd"/>
            </svg>
            Tidak ada peringatan — keuangan {{ $mode === 'year' ? 'tahun '.$year : 'bulan '.nama_bulan($month) }} dalam kondisi sehat.
        </div>
    @endif

    {{-- Kartu ringkasan --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Pemasukan</p>
            <p class="mt-1 text-lg font-semibold text-emerald-600">{{ rupiah($totals['income_actual']) }}</p>
            <p class="text-xs text-slate-400">Anggaran {{ rupiah($totals['income_budget']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Pengeluaran</p>
            <p class="mt-1 text-lg font-semibold text-amber-600">{{ rupiah($totals['outflow_actual']) }}</p>
            <p class="text-xs text-slate-400">Anggaran {{ rupiah($totals['outflow_budget']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Investasi</p>
            <p class="mt-1 text-lg font-semibold text-sky-600">{{ rupiah($totals['investment_actual']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Saldo +/−</p>
            <p class="mt-1 text-lg font-semibold {{ $totals['balance_actual'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                {{ rupiah($totals['balance_actual']) }}
            </p>
            <a href="{{ route('laporan.rasio', ['year' => $year, 'month' => $month]) }}" class="text-xs font-medium text-brand-600 hover:text-brand-700">
                Lihat analisa rasio →
            </a>
        </div>
    </div>

    {{-- Status rasio ringkas --}}
    <div class="mb-5 flex flex-wrap gap-2">
        @foreach ($ratios as $ratio)
            @php
                $chip = match ($ratio['status']) {
                    'ok' => 'bg-emerald-100 text-emerald-700 ring-emerald-200',
                    'warn' => 'bg-amber-100 text-amber-700 ring-amber-200',
                    'danger' => 'bg-rose-100 text-rose-700 ring-rose-200',
                    default => 'bg-slate-100 text-slate-500 ring-slate-200',
                };
            @endphp
            <span class="rounded-full px-3 py-1 text-xs font-medium ring-1 {{ $chip }}">
                {{ $ratio['label'] }}: {{ $ratio['value'] !== null ? pct($ratio['value']) : '—' }}
            </span>
        @endforeach
    </div>

    @if ($mode === 'year' && $monthlyTrend)
        {{-- Trend bulanan sepanjang tahun --}}
        <div class="mb-4 rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-600">
                Trend Bulanan {{ $year }} — Pemasukan vs Pengeluaran
            </h3>
            @if (collect($monthlyTrend)->sum(fn ($t) => $t['income'] + $t['outflow']) == 0)
                <p class="py-8 text-center text-sm text-slate-400">Belum ada transaksi pada tahun {{ $year }}.</p>
            @else
                <div class="h-72"><canvas id="chart-trend-bulanan"></canvas></div>
            @endif
        </div>
    @endif

    <div class="grid gap-4 xl:grid-cols-2">
        {{-- Anggaran vs aktual --}}
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">
                    Anggaran vs Aktual per Pos {{ $mode === 'year' ? '(Setahun)' : '' }}
                </h3>
                <a href="{{ route('laporan.anggaran', ['year' => $year, 'month' => $month]) }}" class="text-xs font-medium text-brand-600">Detail →</a>
            </div>
            @if ($groupChart->isEmpty())
                <p class="py-10 text-center text-sm text-slate-400">
                    Belum ada anggaran/transaksi bulan ini.
                    <a href="{{ route('anggaran.index', ['year' => $year, 'month' => $month]) }}" class="font-medium text-brand-600">Isi anggaran</a>
                </p>
            @else
                <div class="h-64"><canvas id="chart-anggaran"></canvas></div>
            @endif
        </div>

        {{-- Komposisi pengeluaran --}}
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-600">
                Komposisi Pengeluaran {{ $mode === 'year' ? 'Tahun '.$year : 'Bulan Ini' }}
            </h3>
            @if ($expenseChart->isEmpty())
                <p class="py-10 text-center text-sm text-slate-400">
                    Belum ada pengeluaran pada periode ini.
                    <a href="{{ route('transaksi.create') }}" class="font-medium text-brand-600">Catat transaksi</a>
                </p>
            @else
                <div class="h-64"><canvas id="chart-pengeluaran"></canvas></div>
            @endif
        </div>

        {{-- Trend kekayaan bersih --}}
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Trend Kekayaan Bersih (Check-Up Tahunan)</h3>
                <a href="{{ route('checkup.index') }}" class="text-xs font-medium text-brand-600">Kelola Check-Up →</a>
            </div>
            @if ($netWorthTrend->count() < 1)
                <p class="py-10 text-center text-sm text-slate-400">
                    Belum ada Check-Up Tahunan. <a href="{{ route('checkup.index') }}" class="font-medium text-brand-600">Buat sekarang</a>
                </p>
            @else
                <div class="h-64"><canvas id="chart-networth"></canvas></div>
            @endif
        </div>

        {{-- Tujuan keuangan --}}
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Tujuan Keuangan </h3>
                <a href="{{ route('tujuan.index') }}" class="text-xs font-medium text-brand-600">Semua →</a>
            </div>
            @if ($goals->isEmpty())
                <p class="py-10 text-center text-sm text-slate-400">
                    Belum ada tujuan aktif. <a href="{{ route('tujuan.create') }}" class="font-medium text-brand-600">Tambah tujuan</a>
                </p>
            @else
                <div class="space-y-4">
                    @foreach ($goals as $goal)
                        <div>
                            <div class="mb-1 flex items-center justify-between text-sm">
                                <span class="font-medium text-slate-700">{{ $goal->description }}</span>
                                <span class="text-xs text-slate-400">
                                    {{ rupiah($goal->calc['monthly_saving']) }}/bln × {{ $goal->target_months }} bln
                                </span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-brand-500" style="width: {{ round($goal->progress * 100) }}%"></div>
                            </div>
                            <p class="mt-0.5 text-right text-[11px] text-slate-400">
                                {{ pct($goal->progress) }} dari target {{ rupiah($goal->calc['future_value']) }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const groupData = @json($groupChart);
            const expenseData = @json($expenseChart);
            const netWorthData = @json($netWorthTrend);
            const monthlyTrendData = @json($monthlyTrend);
            const palette = ['#0d9488', '#f59e0b', '#6366f1', '#ec4899', '#10b981', '#f43f5e', '#0ea5e9', '#8b5cf6', '#84cc16', '#f97316', '#14b8a6', '#e11d48'];

            if (monthlyTrendData && document.getElementById('chart-trend-bulanan')) {
                new Chart(document.getElementById('chart-trend-bulanan'), {
                    type: 'bar',
                    data: {
                        labels: monthlyTrendData.map(t => t.label),
                        datasets: [
                            { label: 'Pemasukan', data: monthlyTrendData.map(t => t.income), backgroundColor: '#10b981', borderRadius: 4 },
                            { label: 'Pengeluaran', data: monthlyTrendData.map(t => t.outflow), backgroundColor: '#f59e0b', borderRadius: 4 },
                            {
                                label: 'Saldo',
                                data: monthlyTrendData.map(t => t.balance),
                                type: 'line',
                                borderColor: '#0d9488',
                                backgroundColor: 'rgba(13, 148, 136, .1)',
                                tension: 0.3,
                                pointRadius: 4,
                            },
                        ],
                    },
                    options: {
                        maintainAspectRatio: false,
                        scales: { y: { ticks: { callback: (v) => (v / 1e6) + ' jt' } } },
                    },
                });
            }

            if (groupData.length && document.getElementById('chart-anggaran')) {
                new Chart(document.getElementById('chart-anggaran'), {
                    type: 'bar',
                    data: {
                        labels: groupData.map(g => g.name),
                        datasets: [
                            { label: 'Anggaran', data: groupData.map(g => g.budget), backgroundColor: '#cbd5e1', borderRadius: 4 },
                            { label: 'Aktual', data: groupData.map(g => g.actual), backgroundColor: '#0d9488', borderRadius: 4 },
                        ],
                    },
                    options: {
                        maintainAspectRatio: false,
                        scales: { y: { ticks: { callback: (v) => (v / 1e6) + ' jt' } } },
                    },
                });
            }

            if (expenseData.length && document.getElementById('chart-pengeluaran')) {
                new Chart(document.getElementById('chart-pengeluaran'), {
                    type: 'doughnut',
                    data: {
                        labels: expenseData.map(e => e.name),
                        datasets: [{ data: expenseData.map(e => e.value), backgroundColor: palette, borderWidth: 2, borderColor: '#fff' }],
                    },
                    options: { maintainAspectRatio: false, plugins: { legend: { position: 'right' } } },
                });
            }

            if (netWorthData.length && document.getElementById('chart-networth')) {
                new Chart(document.getElementById('chart-networth'), {
                    type: 'line',
                    data: {
                        labels: netWorthData.map(n => n.year),
                        datasets: [{
                            label: 'Kekayaan Bersih',
                            data: netWorthData.map(n => n.net_worth),
                            borderColor: '#0d9488',
                            backgroundColor: 'rgba(13, 148, 136, .1)',
                            fill: true,
                            tension: 0.3,
                            pointRadius: 5,
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        scales: { y: { ticks: { callback: (v) => (v / 1e6) + ' jt' } } },
                    },
                });
            }
        });
    </script>
@endpush
