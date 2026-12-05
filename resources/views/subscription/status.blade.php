@extends('layouts.app')

@section('title', 'Status Langganan')

@section('content')
    <div class="mx-auto max-w-2xl space-y-5">
        {{-- Status akun --}}
        @php
            [$badgeClass, $panelClass] = match (true) {
                $user->hasActiveSubscription() => ['bg-emerald-100 text-emerald-700', 'ring-emerald-200'],
                $user->status === 'pending' => ['bg-amber-100 text-amber-700', 'ring-amber-200'],
                default => ['bg-rose-100 text-rose-700', 'ring-rose-200'],
            };
        @endphp

        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 {{ $panelClass }}">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-800">Status Langganan</h2>
                    <p class="text-sm text-slate-500">{{ $user->name }} — {{ $user->email }}</p>
                </div>
                <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $badgeClass }}">
                    {{ $user->statusLabel() }}
                </span>
            </div>

            <div class="mt-4 space-y-2 text-sm text-slate-600">
                @if ($user->status === 'pending')
                    <p>⏳ Pembayaran Anda sedang menunggu verifikasi admin. Akses aplikasi akan terbuka otomatis setelah disetujui — silakan cek kembali secara berkala.</p>
                @elseif ($user->status === 'rejected')
                    <p>Pendaftaran/pembayaran Anda <b>ditolak</b>.
                        @if ($latestPayment?->admin_note) Alasan: <i>{{ $latestPayment->admin_note }}</i>.@endif
                        Silakan unggah ulang bukti pembayaran yang benar di bawah.</p>
                @elseif ($user->status === 'suspended')
                    <p>Akun Anda sedang <b>ditangguhkan</b>. Hubungi admin untuk informasi lebih lanjut.</p>
                @elseif ($user->isSubscriptionExpired())
                    <p>Masa langganan Anda berakhir pada <b>{{ $user->active_until->format('d/m/Y') }}</b>. Perpanjang untuk kembali mengakses aplikasi — data Anda tetap tersimpan aman.</p>
                @else
                    <p>✅ Langganan aktif
                        @if ($user->active_until) sampai <b>{{ $user->active_until->format('d/m/Y') }}</b>@else tanpa batas waktu @endif.
                        <a href="{{ route('dashboard') }}" class="font-medium text-brand-600">Buka Dashboard →</a>
                    </p>
                @endif
            </div>
        </div>

        {{-- Riwayat pembayaran terakhir --}}
        @if ($latestPayment)
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Pembayaran Terakhir</h3>
                <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                    <div class="flex justify-between sm:block">
                        <dt class="text-slate-400">Jenis</dt>
                        <dd class="font-medium">{{ \App\Models\Payment::TYPES[$latestPayment->type] }}</dd>
                    </div>
                    <div class="flex justify-between sm:block">
                        <dt class="text-slate-400">Status</dt>
                        <dd class="font-medium">{{ \App\Models\Payment::STATUSES[$latestPayment->status] }}</dd>
                    </div>
                    <div class="flex justify-between sm:block">
                        <dt class="text-slate-400">Total</dt>
                        <dd class="font-medium">{{ rupiah($latestPayment->amount_final) }}
                            @if ($latestPayment->voucher_code)
                                <span class="text-xs text-emerald-600">(voucher {{ $latestPayment->voucher_code }})</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between sm:block">
                        <dt class="text-slate-400">Tanggal</dt>
                        <dd class="font-medium">{{ $latestPayment->created_at->format('d/m/Y H:i') }}</dd>
                    </div>
                </dl>
            </div>
        @endif

        {{-- Form bayar / perpanjang --}}
        @if ($canSubmit)
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">
                    {{ $user->status === 'rejected' ? 'Kirim Ulang Bukti Pembayaran' : 'Perpanjang Langganan' }}
                </h3>
                <p class="mt-1 text-sm text-slate-500">
                    Biaya {{ rupiah($price) }} untuk {{ $months }} bulan.
                    @if ($user->active_until && ! $user->isSubscriptionExpired())
                        Masa aktif baru ditambahkan setelah {{ $user->active_until->format('d/m/Y') }}.
                    @endif
                </p>

                @if (trim($bankInfo) !== '')
                    <div class="mt-3 rounded-md bg-slate-50 p-3 text-xs leading-relaxed text-slate-600 ring-1 ring-slate-200">
                        <p class="mb-1 font-semibold text-slate-700">Transfer pembayaran ke:</p>
                        {!! nl2br(e($bankInfo)) !!}
                    </div>
                @endif

                <form method="POST" action="{{ route('langganan.renew') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="voucher_code" class="mb-1 block text-sm font-medium text-slate-700">Kode Voucher <span class="text-slate-400">(opsional)</span></label>
                        <input id="voucher_code" type="text" name="voucher_code" value="{{ old('voucher_code') }}" placeholder="cth: HEMAT50"
                               class="w-full rounded-md border-slate-300 text-sm uppercase shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        @error('voucher_code')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="proof" class="mb-1 block text-sm font-medium text-slate-700">Bukti Pembayaran</label>
                        <input id="proof" type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" required
                               class="w-full rounded-md border border-slate-300 text-sm text-slate-500 shadow-sm file:mr-3 file:rounded-l-md file:border-0 file:bg-slate-100 file:px-3 file:py-2.5 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                        @error('proof')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit"
                            class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                        Kirim Bukti Pembayaran
                    </button>
                </form>
            </div>
        @elseif ($hasPendingPayment && $user->status !== 'pending')
            <div class="rounded-xl bg-amber-50 p-4 text-sm text-amber-700 ring-1 ring-amber-200">
                ⏳ Bukti pembayaran Anda sudah terkirim dan sedang menunggu verifikasi admin.
            </div>
        @endif
    </div>
@endsection
