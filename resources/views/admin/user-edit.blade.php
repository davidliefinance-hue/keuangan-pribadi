@extends('layouts.app')

@section('title', 'Kelola Pengguna: '.$user->name)

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-slate-800">{{ $user->name }}</h2>
                    <p class="text-sm text-slate-500">{{ $user->email }} · terdaftar {{ $user->created_at->format('d/m/Y') }}</p>
                </div>
                <a href="{{ route('admin.pengguna') }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">← Semua Pengguna</a>
            </div>

            <form method="POST" action="{{ route('admin.pengguna.update', $user) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status Akun</label>
                        <select id="status" name="status"
                                class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            @foreach (\App\Models\User::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected($user->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('status')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="active_until" class="mb-1 block text-sm font-medium text-slate-700">
                            Aktif Sampai <span class="text-slate-400">(kosong = tanpa batas)</span>
                        </label>
                        <input id="active_until" type="date" name="active_until"
                               value="{{ old('active_until', $user->active_until?->toDateString()) }}"
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        @error('active_until')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-slate-700">
                        Kata Sandi Baru <span class="text-slate-400">(kosongkan bila tidak diganti)</span>
                    </label>
                    <input id="password" type="password" name="password" autocomplete="new-password"
                           placeholder="min. 8 karakter"
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    <p class="mt-1 text-xs text-slate-400">
                        Untuk membantu pengguna yang lupa kata sandi — sampaikan kata sandi barunya lewat jalur yang aman.
                    </p>
                    @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="hidden" name="is_admin" value="0">
                    <input type="checkbox" name="is_admin" value="1" @checked($user->is_admin)
                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    Jadikan admin (bisa memverifikasi pembayaran &amp; mengelola pengguna)
                </label>

                <div class="flex justify-end">
                    <button type="submit"
                            class="rounded-md bg-brand-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

        {{-- Riwayat pembayaran user --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-600">Riwayat Pembayaran</h3>
            @if ($payments->isEmpty())
                <p class="text-sm text-slate-400">Belum ada pembayaran.</p>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                            <th class="px-2 py-1.5">Tanggal</th>
                            <th class="px-2 py-1.5">Jenis</th>
                            <th class="px-2 py-1.5 text-right">Total</th>
                            <th class="px-2 py-1.5">Voucher</th>
                            <th class="px-2 py-1.5">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr class="border-t border-slate-100">
                                <td class="px-2 py-1.5">{{ $payment->created_at->format('d/m/Y') }}</td>
                                <td class="px-2 py-1.5">{{ \App\Models\Payment::TYPES[$payment->type] }}</td>
                                <td class="px-2 py-1.5 text-right">{{ rupiah($payment->amount_final) }}</td>
                                <td class="px-2 py-1.5">{{ $payment->voucher_code ?? '—' }}</td>
                                <td class="px-2 py-1.5">{{ \App\Models\Payment::STATUSES[$payment->status] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@endsection
