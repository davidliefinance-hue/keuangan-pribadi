@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')
    <h2 class="text-lg font-semibold text-slate-800">Buat Akun Baru</h2>
    <p class="mt-1 text-sm text-slate-500">
        Kategori pos keuangan standar metode check-up keuangan akan otomatis disiapkan untuk akun Anda.
    </p>

    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="name" class="mb-1 block text-sm font-medium text-slate-700">Nama</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                   class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                   class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Kata Sandi</label>
                <input id="password" type="password" name="password" required
                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-slate-700">Ulangi Kata Sandi</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                       class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
            </div>
        </div>

        @if ($price > 0)
            {{-- Ringkasan biaya + voucher --}}
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                <p class="text-sm font-semibold text-slate-700">Ringkasan Biaya Langganan ({{ $months }} bulan)</p>

                <dl class="mt-2 space-y-1 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Harga langganan</dt>
                        <dd id="ringkasan-harga" data-price="{{ (int) $price }}" class="font-medium">{{ rupiah($price) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-500">Diskon voucher</dt>
                        <dd id="ringkasan-diskon" class="font-medium text-emerald-600">− Rp 0</dd>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-200 pt-1.5">
                        <dt class="font-semibold text-slate-700">Total transfer</dt>
                        <dd id="ringkasan-total" class="text-base font-bold text-brand-700">{{ rupiah($price) }}</dd>
                    </div>
                </dl>

                <div class="mt-3">
                    <label for="voucher_code" class="mb-1 block text-xs font-medium text-slate-500">Kode Voucher (opsional)</label>
                    <div class="flex gap-2">
                        <input id="voucher_code" type="text" name="voucher_code" value="{{ old('voucher_code') }}"
                               placeholder="cth: HEMAT50"
                               class="w-full rounded-md border-slate-300 text-sm uppercase shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <button type="button" id="cek-voucher"
                                class="shrink-0 rounded-md border border-brand-200 bg-brand-50 px-4 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-100">
                            Cek
                        </button>
                    </div>
                    <p id="voucher-pesan" class="mt-1 text-xs"></p>
                    @error('voucher_code')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                @if (trim($bankInfo) !== '')
                    <div class="mt-3 rounded-md bg-white p-3 text-xs leading-relaxed text-slate-600 ring-1 ring-slate-200">
                        <p class="mb-1 font-semibold text-slate-700">Transfer pembayaran ke:</p>
                        {!! nl2br(e($bankInfo)) !!}
                    </div>
                @endif
            </div>

            <div>
                <label for="proof" class="mb-1 block text-sm font-medium text-slate-700">Bukti Pembayaran</label>
                <input id="proof" type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" required
                       class="w-full rounded-md border border-slate-300 text-sm text-slate-500 shadow-sm file:mr-3 file:rounded-l-md file:border-0 file:bg-slate-100 file:px-3 file:py-2.5 file:text-sm file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                <p class="mt-1 text-xs text-slate-400">Foto/screenshot bukti transfer (JPG, PNG, WebP, atau PDF — maks 4 MB). Akun aktif setelah diverifikasi admin.</p>
                @error('proof')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        @endif

        <button type="submit"
                class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
            {{ $price > 0 ? 'Daftar & Kirim Bukti Pembayaran' : 'Daftar' }}
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:text-brand-700">Masuk</a>
    </p>

    @if ($price > 0)
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const tombol = document.getElementById('cek-voucher');
                const input = document.getElementById('voucher_code');
                const pesan = document.getElementById('voucher-pesan');
                const diskonEl = document.getElementById('ringkasan-diskon');
                const totalEl = document.getElementById('ringkasan-total');
                const harga = parseInt(document.getElementById('ringkasan-harga').dataset.price, 10);

                const fmt = (n) => 'Rp ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');

                const reset = () => {
                    diskonEl.textContent = '− Rp 0';
                    totalEl.textContent = fmt(harga);
                };

                tombol.addEventListener('click', async () => {
                    const code = input.value.trim();
                    if (!code) { pesan.textContent = ''; reset(); return; }

                    pesan.textContent = 'Memeriksa…';
                    pesan.className = 'mt-1 text-xs text-slate-400';

                    try {
                        const res = await fetch(@json(route('voucher.cek')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ code }),
                        });
                        const data = await res.json();

                        if (data.valid) {
                            pesan.textContent = '✓ ' + data.message;
                            pesan.className = 'mt-1 text-xs font-medium text-emerald-600';
                            diskonEl.textContent = '− ' + fmt(data.discount);
                            totalEl.textContent = fmt(data.final);
                        } else {
                            pesan.textContent = '✗ ' + (data.message || 'Voucher tidak valid.');
                            pesan.className = 'mt-1 text-xs font-medium text-rose-600';
                            reset();
                        }
                    } catch (e) {
                        pesan.textContent = 'Gagal memeriksa voucher — coba lagi.';
                        pesan.className = 'mt-1 text-xs text-rose-600';
                        reset();
                    }
                });
            });
        </script>
    @endif
@endsection
