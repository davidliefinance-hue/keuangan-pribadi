@extends('layouts.app')

@section('title', 'Check-Up Tahunan')

@section('content')
    <div class="mb-5 grid gap-4 lg:grid-cols-3">
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200 lg:col-span-1">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Buat Check-Up Baru</h3>
            <p class="mt-1 text-xs text-slate-400">
                Satu Check-Up Tahunan per tahun: Neraca, Alokasi Aset, DPS, DPA, dan Imbal Hasil tersimpan sebagai potret tahun tersebut.
            </p>
            <form method="POST" action="{{ route('checkup.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="year" class="mb-1 block text-sm font-medium text-slate-700">Tahun</label>
                    <input id="year" type="number" name="year" value="{{ old('year', now()->year) }}" min="2000" max="2100" required
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('year')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="label" class="mb-1 block text-sm font-medium text-slate-700">Label <span class="text-slate-400">(opsional)</span></label>
                    <input id="label" type="text" name="label" value="{{ old('label') }}" placeholder="cth: Check-up awal tahun"
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <button type="submit"
                        class="w-full rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                    Mulai Check-Up Tahunan
                </button>
            </form>
        </div>

        <div class="lg:col-span-2">
            @if ($sessions->isEmpty())
                <div class="flex h-full items-center justify-center rounded-xl bg-white p-10 text-center shadow-sm ring-1 ring-slate-200">
                    <div>
                        <p class="font-medium text-slate-600">Belum ada Check-Up Tahunan.</p>
                        <p class="mt-1 text-sm text-slate-400">Buat check-up pertama Anda untuk mulai mengisi Neraca dan kalkulator perencanaan.</p>
                    </div>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($sessions as $session)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                            <div>
                                <p class="text-lg font-semibold text-slate-800">{{ $session->displayLabel() }}</p>
                                <p class="text-sm text-slate-500">
                                    Kekayaan bersih:
                                    <span class="font-semibold {{ $session->net_worth >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ rupiah($session->net_worth) }}
                                    </span>
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('checkup.neraca.edit', $session) }}"
                                   class="rounded-md bg-brand-600 px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">Buka</a>
                                <form method="POST" action="{{ route('checkup.destroy', $session) }}"
                                      data-confirm="Seluruh data check-up {{ $session->year }} (neraca, alokasi aset, DPS, DPA, imbal hasil) akan dihapus permanen.">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="rounded-md border border-rose-200 px-3 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
