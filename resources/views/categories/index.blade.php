@extends('layouts.app')

@section('title', 'Kategori / Pos Keuangan')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">
            Struktur pos mengikuti metode check-up keuangan — kategori bawaan bisa diganti nama atau dinonaktifkan, tapi tidak bisa dihapus.
        </p>
        <a href="{{ route('kategori.create') }}"
           class="rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
            + Tambah Kategori
        </a>
    </div>

    <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <table id="tabel-kategori" class="w-full text-sm">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <th class="px-3 py-2">Nama</th>
                    <th class="px-3 py-2">Tipe</th>
                    <th class="px-3 py-2">Status</th>
                    <th class="px-3 py-2 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                {{-- Pemasukan --}}
                {{-- Baris judul harus 4 sel (bukan colspan) agar valid bagi DataTables --}}
                <tr class="border-t border-slate-100 bg-slate-50/70">
                    <td class="px-3 py-2 font-semibold text-slate-700">Pemasukan</td>
                    <td class="px-3 py-2"></td>
                    <td class="px-3 py-2"></td>
                    <td class="px-3 py-2"></td>
                </tr>
                @foreach ($incomeLeaves as $cat)
                    @include('categories._row', ['cat' => $cat, 'isChild' => true])
                @endforeach

                {{-- Pos pengeluaran / utang / investasi --}}
                @foreach ($groups as $group)
                    @include('categories._row', ['cat' => $group, 'isChild' => false])
                    @foreach ($group->children as $child)
                        @include('categories._row', ['cat' => $child, 'isChild' => true])
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.initDataTable?.('#tabel-kategori', {
                paging: false,
                ordering: false,
                info: false,
            });
        });
    </script>
@endpush
