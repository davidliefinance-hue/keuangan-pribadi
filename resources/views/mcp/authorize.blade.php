@extends('layouts.guest')

@section('title', 'Hubungkan ChatGPT')

@section('content')
    <h1 class="text-xl font-semibold">Hubungkan ChatGPT</h1>
    <p class="mt-3 text-sm">Hubungkan akun <strong>{{ $user->email }}</strong> ke Keuangan Pribadi di ChatGPT.</p>

    @if (collect($scopes)->contains('id', \App\Mcp\OAuth\FinancialOAuth::READ_SCOPE))
        <p class="mt-2 text-sm">Izinkan ChatGPT membaca pemasukan, pengeluaran, saldo, dan anggaran per pos. Ringkasan yang Anda minta akan muncul di percakapan ChatGPT. Izin ini hanya memberi akses baca.</p>
    @else
        <p class="mt-2 text-sm">Kalkulator menggunakan angka yang diberikan saat dipanggil.</p>
    @endif

    <div class="mt-6 flex flex-wrap gap-3">
        <form method="post" action="{{ route('passport.authorizations.approve') }}">
            @csrf
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button class="rounded-md bg-brand-700 px-4 py-2 text-white">Izinkan</button>
        </form>

        <form method="post" action="{{ route('passport.authorizations.deny') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button class="rounded-md border border-slate-300 px-4 py-2">Tolak</button>
        </form>
    </div>
@endsection
