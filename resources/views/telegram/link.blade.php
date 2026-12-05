@extends('layouts.app')

@section('title', 'Hubungkan Telegram')

@section('content')
    <div class="mx-auto max-w-2xl space-y-5">
        @if (! $botConfigured)
            <div class="rounded-xl bg-amber-50 p-4 text-sm text-amber-700 ring-1 ring-amber-200">
                ⚠️ Bot Telegram belum dikonfigurasi oleh admin. Hubungi admin untuk mengaktifkan fitur ini.
            </div>
        @endif

        {{-- Status koneksi --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-800">Catat Nota lewat Telegram</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Foto nota belanja, kirim ke bot, dan transaksinya otomatis masuk ke akun Anda.
                    </p>
                </div>
                @if ($user->telegram_chat_id)
                    <span class="shrink-0 rounded-full bg-emerald-100 px-3 py-1 text-sm font-semibold text-emerald-700">Terhubung</span>
                @else
                    <span class="shrink-0 rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold text-slate-500">Belum terhubung</span>
                @endif
            </div>

            @if ($user->telegram_chat_id)
                <div class="mt-4 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-700 ring-1 ring-emerald-200">
                    ✅ Akun Telegram Anda sudah terhubung. Kirim foto nota ke bot
                    @if ($botUsername)
                        <a href="https://t.me/{{ ltrim($botUsername, '@') }}" target="_blank" class="font-semibold underline">{{ '@'.ltrim($botUsername, '@') }}</a>
                    @endif
                    kapan saja.
                </div>

                <form method="POST" action="{{ route('telegram.disconnect') }}" class="mt-4"
                      data-confirm="Putuskan koneksi Telegram? Anda bisa menghubungkannya lagi kapan saja.">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="rounded-md border border-rose-200 px-4 py-2 text-sm font-medium text-rose-600 hover:bg-rose-50">
                        Putuskan Koneksi
                    </button>
                </form>
            @else
                <ol class="mt-4 space-y-3 text-sm text-slate-600">
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">1</span>
                        <span>
                            Buka bot
                            @if ($botUsername)
                                <a href="https://t.me/{{ ltrim($botUsername, '@') }}" target="_blank"
                                   class="font-semibold text-brand-600 underline">{{ '@'.ltrim($botUsername, '@') }}</a>
                            @else
                                Telegram milik layanan ini
                            @endif
                            di aplikasi Telegram, lalu tekan <b>START</b>.
                        </span>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">2</span>
                        <span>Kirim kode di bawah ini sebagai pesan ke bot tersebut.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">3</span>
                        <span>Bot akan membalas “Terhubung” — mulai kirim foto nota Anda 📸</span>
                    </li>
                </ol>

                @if ($user->telegram_link_code)
                    <div class="mt-5 rounded-lg border-2 border-dashed border-brand-300 bg-brand-50 p-5 text-center">
                        <p class="text-xs font-medium uppercase tracking-wide text-brand-600">Kode Hubung Anda</p>
                        <p class="mt-1 font-mono text-3xl font-bold tracking-[0.3em] text-brand-800">{{ $user->telegram_link_code }}</p>
                        @if ($botUsername)
                            <a href="https://t.me/{{ ltrim($botUsername, '@') }}?start={{ $user->telegram_link_code }}" target="_blank"
                               class="mt-3 inline-block rounded-md bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                                Buka Telegram &amp; Hubungkan Otomatis
                            </a>
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('telegram.generate') }}" class="mt-4">
                    @csrf
                    <button type="submit"
                            class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
                        {{ $user->telegram_link_code ? 'Buat Kode Baru' : 'Buat Kode Hubung' }}
                    </button>
                </form>
            @endif
        </div>

        {{-- Panduan pemakaian --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Cara Mencatat Nota</h3>
            <ol class="mt-3 space-y-2 text-sm text-slate-600">
                <li>📸 <b>Foto nota</b> belanja Anda, kirim ke bot.</li>
                <li>💡 Bot membaca <b>total</b>-nya. Balas <b>OK</b> bila benar, atau ketik nominal yang benar.</li>
                <li>📥📤 Pilih <b>Pemasukan</b> atau <b>Pengeluaran</b> lewat tombol.</li>
                <li>🗂 Pilih <b>pos</b> lalu <b>kategori</b>-nya (sama persis dengan pos di aplikasi).</li>
                <li>📅 Balas <b>OK</b> untuk tanggal hari ini, atau ketik DD-MM-YYYY.</li>
                <li>✅ Tekan <b>Simpan</b> — transaksi langsung muncul di menu Transaksi.</li>
            </ol>
            <p class="mt-3 text-xs text-slate-400">
                Perintah bot: <code>/status</code> cek koneksi · <code>/batal</code> batalkan input · <code>/bantuan</code> panduan.
            </p>
        </div>
    </div>
@endsection
