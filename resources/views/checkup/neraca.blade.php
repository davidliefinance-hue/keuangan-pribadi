@extends('layouts.app')

@section('title', 'Neraca '.$session->year)

@section('content')
    @include('checkup._subnav')

    {{-- Ringkasan --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Total Aktiva</p>
            <p class="mt-1 text-lg font-semibold text-slate-800">{{ rupiah($summary['total_assets']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Total Kewajiban</p>
            <p class="mt-1 text-lg font-semibold text-rose-600">{{ rupiah($summary['total_liabilities']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Kekayaan Bersih</p>
            <p class="mt-1 text-lg font-semibold {{ $summary['net_worth'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                {{ rupiah($summary['net_worth']) }}
            </p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Aset Likuid (P3K)</p>
            <p class="mt-1 text-lg font-semibold text-sky-600">{{ rupiah($summary['buckets']['likuid']) }}</p>
        </div>
    </div>

    {{-- Health check --}}
    @if ($summary['check'])
        <div class="mb-5 rounded-xl p-4 ring-1 {{ $summary['check']['status'] === 'ok' ? 'bg-emerald-50 ring-emerald-200' : 'bg-amber-50 ring-amber-200' }}">
            <p class="text-sm font-semibold {{ $summary['check']['status'] === 'ok' ? 'text-emerald-700' : 'text-amber-700' }}">
                Check Kekayaan Bersih: target {{ rupiah($summary['check']['target']) }}
                (usia {{ $summary['check']['age'] }} × income setahun {{ rupiah($summary['check']['annual_income']) }} ÷ 10)
                — selisih {{ rupiah($summary['check']['diff']) }}
            </p>
            <p class="mt-0.5 text-sm {{ $summary['check']['status'] === 'ok' ? 'text-emerald-600' : 'text-amber-600' }}">
                {{ $summary['check']['verdict'] }}
            </p>
        </div>
    @else
        <div class="mb-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-500 ring-1 ring-slate-200">
            Isi umur dan income di <a href="{{ route('profil-keluarga.edit') }}" class="font-medium text-brand-600">Profil Keluarga</a>
            untuk mengaktifkan health check kekayaan bersih (rule: usia × income setahun ÷ 10).
        </div>
    @endif

    <form method="POST" action="{{ route('checkup.neraca.update', $session) }}">
        @csrf
        @method('PUT')

        <div class="grid gap-4 lg:grid-cols-2">
            {{-- ASET --}}
            <div class="space-y-4">
                @foreach ($assetBuckets as $bucket => $items)
                    <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">
                                {{ \App\Models\NeracaItem::BUCKETS[$bucket] }}
                            </h3>
                            <button type="button" data-add-row="asset:{{ $bucket }}"
                                    class="rounded-md border border-brand-200 bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-100">
                                + Baris
                            </button>
                        </div>
                        <div class="space-y-2" data-rows="asset:{{ $bucket }}">
                            @foreach ($items as $item)
                                <div class="flex items-center gap-2">
                                    <label class="w-1/2 truncate text-sm text-slate-600" title="{{ $item->name }}">{{ $item->name }}</label>
                                    <input type="text" inputmode="numeric" name="items[{{ $item->id }}][amount]"
                                           value="{{ (int) $item->amount ?: '' }}" placeholder="0"
                                           class="money-input flex-1 rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                    @if ($item->sort_order >= $customSortBase)
                                        <button type="button" class="hapus-baris rounded-md border border-rose-200 px-2 py-1.5 text-xs text-rose-600 hover:bg-rose-50" title="Hapus baris">✕</button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- KEWAJIBAN --}}
            <div class="space-y-4">
                <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Kewajiban / Utang</h3>
                        <button type="button" data-add-row="liability"
                                class="rounded-md border border-brand-200 bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-100">
                            + Baris
                        </button>
                    </div>
                    <div class="space-y-2" data-rows="liability">
                        @foreach ($liabilities as $item)
                            <div class="flex items-center gap-2">
                                <label class="w-1/2 truncate text-sm text-slate-600" title="{{ $item->name }}">{{ $item->name }}</label>
                                <input type="text" inputmode="numeric" name="items[{{ $item->id }}][amount]"
                                       value="{{ (int) $item->amount ?: '' }}" placeholder="0"
                                       class="money-input flex-1 rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                                @if ($item->sort_order >= $customSortBase)
                                    <button type="button" class="hapus-baris rounded-md border border-rose-200 px-2 py-1.5 text-xs text-rose-600 hover:bg-rose-50" title="Hapus baris">✕</button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-xl bg-slate-50 p-4 text-xs text-slate-500 ring-1 ring-slate-200">
                    <p class="font-semibold text-slate-600">Panduan pengisian (sesuai panduan):</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        <li><b>Likuid</b>: dana darurat / kotak P3K — tabungan, deposito 1 bulan, RD pasar uang.</li>
                        <li><b>Arus kas (+)</b>: aset yang menghasilkan — investasi, properti sewaan, bisnis.</li>
                        <li><b>Arus kas (−)</b>: aset yang dipakai sendiri — rumah dihuni, kendaraan.</li>
                        <li>Isi dengan <b>nilai pasar saat ini</b>, bukan harga beli.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="sticky bottom-0 mt-5 flex justify-end border-t border-slate-200 bg-slate-100/90 py-3 backdrop-blur">
            <button type="submit"
                    class="rounded-md bg-brand-600 px-6 py-2.5 text-sm font-semibold text-white shadow transition hover:bg-brand-700">
                Simpan Neraca {{ $session->year }}
            </button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            let counter = 0;

            document.querySelectorAll('[data-add-row]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const section = btn.dataset.addRow;
                    const container = document.querySelector(`[data-rows="${section}"]`);
                    const idx = counter++;
                    const row = document.createElement('div');
                    row.className = 'flex items-center gap-2';
                    row.innerHTML = `
                        <input type="text" name="new[${section}][${idx}][name]" placeholder="Nama aset/utang baru"
                               class="w-1/2 rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <input type="text" inputmode="numeric" name="new[${section}][${idx}][amount]" placeholder="0"
                               class="money-input flex-1 rounded-md border-slate-300 text-right text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <button type="button" class="hapus-baris rounded-md border border-rose-200 px-2 py-1.5 text-xs text-rose-600 hover:bg-rose-50" title="Hapus baris">✕</button>
                    `;
                    container.appendChild(row);
                });
            });

            document.addEventListener('click', (e) => {
                if (e.target.matches('.hapus-baris')) {
                    e.target.closest('div').remove();
                }
            });
        });
    </script>
@endpush
