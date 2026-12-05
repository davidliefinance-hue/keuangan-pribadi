@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <h2 class="text-lg font-semibold text-slate-800">Masuk ke Akun Anda</h2>
    <p class="mt-1 text-sm text-slate-500">Kelola pencatatan dan analisa keuangan keluarga Anda.</p>

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            @error('email')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Kata Sandi</label>
            <input id="password" type="password" name="password" required
                   class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            @error('password')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            Ingat saya
        </label>

        <button type="submit"
                class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
            Masuk
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-medium text-brand-600 hover:text-brand-700">Daftar sekarang</a>
    </p>
    <p class="mt-2 text-center text-xs text-slate-400">
        Lupa kata sandi? Hubungi admin untuk direset — setelah masuk, Anda bisa menggantinya sendiri di menu <b>Ubah Kata Sandi</b>.
    </p>
@endsection
