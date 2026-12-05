@extends('layouts.app')

@section('title', 'Ubah Kategori')

@section('content')
    <div class="mx-auto max-w-xl rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <form method="POST" action="{{ route('kategori.update', $category) }}">
            @csrf
            @method('PUT')
            @include('categories._form')

            <div class="mt-6 flex items-center justify-end gap-2">
                <a href="{{ route('kategori.index') }}"
                   class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Batal</a>
                <button type="submit"
                        class="rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection
