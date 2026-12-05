@extends('layouts.app')

@section('title', 'Pemakaian AI')

@section('content')
<div class="mx-auto max-w-6xl space-y-6">

    {{-- Filter periode --}}
    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <div>
            <label for="bulan" class="mb-1 block text-xs font-medium text-slate-600">Bulan</label>
            <select id="bulan" name="bulan" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected($m === $month)>{{ nama_bulan($m) }}</option>
                @endfor
            </select>
        </div>
        <div>
            <label for="tahun" class="mb-1 block text-xs font-medium text-slate-600">Tahun</label>
            <select id="tahun" name="tahun" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                @foreach ($years as $y)
                    <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded-md bg-brand-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-700">
            Tampilkan
        </button>
    </form>

    {{-- Ringkasan --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Biaya</p>
            <p class="mt-1 text-2xl font-semibold text-slate-800">${{ number_format($totalCost, 2) }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ nama_bulan($month) }} {{ $year }}</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Jumlah Permintaan</p>
            <p class="mt-1 text-2xl font-semibold text-slate-800">{{ number_format($totalCalls) }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $rows->count() }} pengguna aktif</p>
        </div>
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Kuota per Pengguna</p>
            <p class="mt-1 text-2xl font-semibold text-slate-800">
                {{ $quota === 0 ? 'Tanpa batas' : number_format($quota) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Pertanyaan chat per bulan</p>
        </div>
    </div>

    {{-- Biaya per fitur --}}
    @if ($perFeature->isNotEmpty())
        <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Biaya per Fitur</h3>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                @foreach ($perFeature as $f)
                    <div class="rounded-lg bg-slate-50 p-3 ring-1 ring-slate-200">
                        <p class="text-sm font-medium text-slate-700">
                            {{ \App\Models\AiUsage::FEATURES[$f->feature] ?? $f->feature }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ number_format($f->calls) }} permintaan · ${{ number_format((float) $f->cost_usd, 2) }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Rincian per pengguna --}}
    <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
        <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Rincian per Pengguna</h3>

        @if ($rows->isEmpty())
            <p class="mt-4 rounded-lg bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                Belum ada pemakaian AI pada periode ini.
            </p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table id="tabel-ai" class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="px-3 py-2">Pengguna</th>
                            <th class="px-3 py-2 text-right">Permintaan</th>
                            <th class="px-3 py-2 text-right">Token Masuk</th>
                            <th class="px-3 py-2 text-right">Token Keluar</th>
                            <th class="px-3 py-2 text-right">Cache Baca</th>
                            <th class="px-3 py-2 text-right">Biaya (USD)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="border-b border-slate-100">
                                <td class="px-3 py-2">
                                    <p class="font-medium text-slate-800">{{ $row->user?->name ?? 'Pengguna dihapus' }}</p>
                                    <p class="text-xs text-slate-400">{{ $row->user?->email }}</p>
                                </td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format($row->calls) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-slate-500">{{ number_format($row->input_tokens) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-slate-500">{{ number_format($row->output_tokens) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-slate-500">{{ number_format($row->cache_read_tokens) }}</td>
                                <td class="px-3 py-2 text-right font-medium tabular-nums text-slate-800">
                                    ${{ number_format((float) $row->cost_usd, 4) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        if (!$('#tabel-ai tbody tr').length) return;

        $('#tabel-ai').DataTable({
            order: [[5, 'desc']],
            pageLength: 25,
            language: { url: 'https://cdn.datatables.net/plug-ins/2.3.2/i18n/id.json' },
        });
    });
</script>
@endpush
