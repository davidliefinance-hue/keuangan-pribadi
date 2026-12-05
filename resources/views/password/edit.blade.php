@extends('layouts.app')

@section('title', 'Ubah Kata Sandi')

@section('content')
    <div class="mx-auto max-w-md rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
        <h2 class="text-lg font-semibold text-slate-800">Ubah Kata Sandi</h2>
        <p class="mt-1 text-sm text-slate-500">
            Gunakan kata sandi minimal 8 karakter dan jangan bagikan ke siapa pun.
        </p>

        <form method="POST" action="{{ route('kata-sandi.update') }}" class="mt-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="mb-1 block text-sm font-medium text-slate-700">Kata Sandi Saat Ini</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                @error('current_password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Kata Sandi Baru</label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Ulangi Kata Sandi Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>

            <button type="submit"
                    class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </div>
@endsection
