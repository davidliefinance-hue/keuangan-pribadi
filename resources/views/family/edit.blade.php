@extends('layouts.app')

@section('title', 'Profil Keluarga (Data Isi)')

@section('content')
    <form method="POST" action="{{ route('profil-keluarga.update') }}" class="mx-auto max-w-3xl space-y-5">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="rounded-md bg-rose-50 px-4 py-3 text-sm text-rose-700 ring-1 ring-rose-200">
                Periksa kembali isian Anda: {{ $errors->first() }}
            </div>
        @endif

        {{-- Data suami & istri --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-600">Data Suami &amp; Istri</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Nama Suami</label>
                    <input type="text" name="husband_name" value="{{ old('husband_name', $profile->husband_name) }}"
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Umur Suami</label>
                    <input type="number" name="husband_age" value="{{ old('husband_age', $profile->husband_age) }}" min="17" max="100"
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Nama Istri</label>
                    <input type="text" name="wife_name" value="{{ old('wife_name', $profile->wife_name) }}"
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Umur Istri</label>
                    <input type="number" name="wife_age" value="{{ old('wife_age', $profile->wife_age) }}" min="17" max="100"
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Income Suami / bulan</label>
                    <input type="text" inputmode="numeric" name="husband_income_monthly"
                           value="{{ old('husband_income_monthly', (int) $profile->husband_income_monthly) ?: '' }}"
                           class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Income Istri / bulan</label>
                    <input type="text" inputmode="numeric" name="wife_income_monthly"
                           value="{{ old('wife_income_monthly', (int) $profile->wife_income_monthly) ?: '' }}"
                           class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Income Lainnya / bulan</label>
                    <input type="text" inputmode="numeric" name="other_income_monthly"
                           value="{{ old('other_income_monthly', (int) $profile->other_income_monthly) ?: '' }}"
                           class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
            </div>
        </div>

        {{-- Asumsi pensiun --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-600">Asumsi Pensiun &amp; Rencana Investasi</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Usia Saat Pensiun</label>
                    <input type="number" name="retirement_age" value="{{ old('retirement_age', $profile->retirement_age) }}" min="40" max="80" required
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Ekspektasi Umur Maksimum</label>
                    <input type="number" name="life_expectancy" value="{{ old('life_expectancy', $profile->life_expectancy) }}" min="50" max="110" required
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Rencana Mulai Investasi DPS (Pensiun)</label>
                    <input type="date" name="dps_start_date" value="{{ old('dps_start_date', $profile->dps_start_date?->toDateString()) }}"
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Rencana Mulai Investasi DPA (Pendidikan)</label>
                    <input type="date" name="dpa_start_date" value="{{ old('dpa_start_date', $profile->dpa_start_date?->toDateString()) }}"
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
            </div>
        </div>

        {{-- Anak --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Data Anak (maks. 4)</h3>
                <button type="button" id="tambah-anak"
                        class="rounded-md border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100">
                    + Tambah Anak
                </button>
            </div>
            <p class="mb-3 text-xs text-slate-400">
                Menghapus baris anak juga menghapus rencana Dana Pendidikan (DPA) anak tersebut saat disimpan.
            </p>

            <div id="daftar-anak" class="space-y-3">
                @foreach (old('children', $profile->children->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'birth_date' => $c->birth_date->toDateString(),
                    'tk_entry_age_years' => $c->tk_entry_age_years,
                ])->all()) as $i => $child)
                    <div class="anak-row grid items-end gap-3 rounded-lg border border-slate-200 p-3 sm:grid-cols-[1fr_11rem_8rem_auto]">
                        <input type="hidden" name="children[{{ $i }}][id]" value="{{ $child['id'] ?? '' }}">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">Nama Anak</label>
                            <input type="text" name="children[{{ $i }}][name]" value="{{ $child['name'] }}" required
                                   class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">Tanggal Lahir</label>
                            <input type="date" name="children[{{ $i }}][birth_date]" value="{{ $child['birth_date'] }}" required
                                   class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-500">Umur Masuk TK</label>
                            <input type="number" name="children[{{ $i }}][tk_entry_age_years]" value="{{ $child['tk_entry_age_years'] }}" min="3" max="8" required
                                   class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        </div>
                        <button type="button"
                                class="hapus-anak mb-0.5 rounded-md border border-rose-200 px-3 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50">
                            Hapus
                        </button>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit"
                    class="rounded-md bg-brand-600 px-6 py-2.5 text-sm font-semibold text-white shadow transition hover:bg-brand-700">
                Simpan Profil
            </button>
        </div>
    </form>

    <template id="template-anak">
        <div class="anak-row grid items-end gap-3 rounded-lg border border-slate-200 p-3 sm:grid-cols-[1fr_11rem_8rem_auto]">
            <input type="hidden" data-name="id" value="">
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Nama Anak</label>
                <input type="text" data-name="name" required
                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Tanggal Lahir</label>
                <input type="date" data-name="birth_date" required
                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium text-slate-500">Umur Masuk TK</label>
                <input type="number" data-name="tk_entry_age_years" value="5" min="3" max="8" required
                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
            <button type="button"
                    class="hapus-anak mb-0.5 rounded-md border border-rose-200 px-3 py-2 text-xs font-medium text-rose-600 hover:bg-rose-50">
                Hapus
            </button>
        </div>
    </template>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const list = document.getElementById('daftar-anak');
            const template = document.getElementById('template-anak');
            const addButton = document.getElementById('tambah-anak');

            const reindex = () => {
                [...list.querySelectorAll('.anak-row')].forEach((row, i) => {
                    row.querySelectorAll('[data-name], [name^="children["]').forEach((input) => {
                        const key = input.dataset.name
                            ?? input.getAttribute('name').match(/\[(\w+)\]$/)[1];
                        input.setAttribute('name', `children[${i}][${key}]`);
                    });
                });
                addButton.disabled = list.querySelectorAll('.anak-row').length >= 4;
                addButton.classList.toggle('opacity-50', addButton.disabled);
            };

            addButton.addEventListener('click', () => {
                if (list.querySelectorAll('.anak-row').length >= 4) return;
                list.appendChild(template.content.cloneNode(true));
                reindex();
            });

            list.addEventListener('click', (e) => {
                if (!e.target.matches('.hapus-anak')) return;
                Swal.fire({
                    title: 'Hapus baris anak ini?',
                    text: 'Rencana Dana Pendidikan (DPA) anak ini ikut terhapus saat profil disimpan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                }).then((result) => {
                    if (result.isConfirmed) {
                        e.target.closest('.anak-row').remove();
                        reindex();
                    }
                });
            });

            reindex();
        });
    </script>
@endpush
