@extends('layouts.app')

@section('title', 'Pengaturan Langganan')

@section('content')
    <div class="mx-auto max-w-4xl space-y-5">
        {{-- Harga langganan --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Harga Langganan</h3>
            <p class="mt-1 text-xs text-slate-400">
                Set harga 0 untuk mode gratis (pendaftar langsung aktif tanpa bukti pembayaran).
            </p>

            <form method="POST" action="{{ route('admin.pengaturan.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="subscription_price" class="mb-1 block text-sm font-medium text-slate-700">Harga (Rp)</label>
                        <input id="subscription_price" type="text" inputmode="numeric" name="subscription_price"
                               value="{{ old('subscription_price', (int) $price) }}"
                               class="money-input w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        @error('subscription_price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="subscription_months" class="mb-1 block text-sm font-medium text-slate-700">Durasi (bulan)</label>
                        <input id="subscription_months" type="number" name="subscription_months"
                               value="{{ old('subscription_months', $months) }}" min="1" max="60" required
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        @error('subscription_months')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="subscription_bank_info" class="mb-1 block text-sm font-medium text-slate-700">
                        Info Rekening Pembayaran <span class="text-slate-400">(tampil di form daftar &amp; perpanjangan)</span>
                    </label>
                    <textarea id="subscription_bank_info" name="subscription_bank_info" rows="3"
                              placeholder="cth:&#10;BCA 1234567890 a.n. Keuangan Pribadi&#10;Konfirmasi WA: 0812-xxxx-xxxx"
                              class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">{{ old('subscription_bank_info', $bankInfo) }}</textarea>
                    @error('subscription_bank_info')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="rounded-md bg-brand-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>

        {{-- Bot Telegram & OCR --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Bot Telegram &amp; OCR Nota</h3>
            <p class="mt-1 text-xs text-slate-400">
                Token bot didapat dari <b>@BotFather</b> di Telegram. API key OCR (opsional, gratis di ocr.space)
                membuat bot bisa membaca total nota otomatis — tanpa key, pengguna mengetik nominalnya manual.
            </p>

            <form method="POST" action="{{ route('admin.pengaturan.telegram') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="telegram_bot_token" class="mb-1 block text-sm font-medium text-slate-700">Token Bot Telegram</label>
                    <input id="telegram_bot_token" type="text" name="telegram_bot_token"
                           value="{{ old('telegram_bot_token', $telegramToken) }}"
                           placeholder="1234567890:AAExxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
                           class="w-full rounded-md border-slate-300 font-mono text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('telegram_bot_token')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="telegram_bot_username" class="mb-1 block text-sm font-medium text-slate-700">Username Bot</label>
                        <input id="telegram_bot_username" type="text" name="telegram_bot_username"
                               value="{{ old('telegram_bot_username', $telegramUsername) }}" placeholder="keuanganpribadi_bot"
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <p class="mt-1 text-xs text-slate-400">Tanpa tanda @ — dipakai untuk tombol “Buka Telegram” di halaman pengguna.</p>
                    </div>
                    <div>
                        <label for="ocr_api_key" class="mb-1 block text-sm font-medium text-slate-700">API Key OCR <span class="text-slate-400">(opsional)</span></label>
                        <input id="ocr_api_key" type="text" name="ocr_api_key"
                               value="{{ old('ocr_api_key', $ocrApiKey) }}" placeholder="K81234567890123"
                               class="w-full rounded-md border-slate-300 font-mono text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <p class="mt-1 text-xs text-slate-400">Daftar gratis di ocr.space/ocrapi.</p>
                    </div>
                </div>

                <div class="rounded-md bg-slate-50 p-3 text-xs leading-relaxed text-slate-600 ring-1 ring-slate-200">
                    <p class="font-semibold text-slate-700">Setelah token disimpan, aktifkan penerimaan pesan di server:</p>
                    <p class="mt-1 font-mono">php artisan telegram:webhook set</p>
                    <p class="mt-1">Cek status: <span class="font-mono">php artisan telegram:webhook info</span> ·
                        Tanpa HTTPS publik, gunakan mode polling: <span class="font-mono">php artisan telegram:poll</span></p>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="rounded-md bg-brand-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                        Simpan Pengaturan Telegram
                    </button>
                </div>
            </form>
        </div>

        {{-- Asisten AI --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Asisten AI</h3>
            <p class="mt-1 text-xs text-slate-400">
                API key didapat dari <b>console.anthropic.com</b> → API Keys. Satu key dipakai bersama seluruh pengguna,
                jadi biayanya ditanggung pengelola — batasi lewat kuota di bawah.
                Rincian biaya per pengguna ada di menu <a href="{{ route('admin.ai') }}" class="text-brand-600 underline">Pemakaian AI</a>.
            </p>

            <form method="POST" action="{{ route('admin.pengaturan.ai') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <label class="flex items-start gap-3">
                    <input type="checkbox" name="ai_enabled" value="1" @checked(old('ai_enabled', $aiEnabled))
                           class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span class="text-sm text-slate-700">
                        Aktifkan asisten AI
                        <span class="block text-xs text-slate-400">Bila dimatikan, chat web dan Telegram menolak permintaan baru tanpa menghapus API key.</span>
                    </span>
                </label>

                <div>
                    <label for="anthropic_api_key" class="mb-1 block text-sm font-medium text-slate-700">
                        API Key Anthropic
                        @if ($aiApiKey !== '')
                            <span class="ml-1 rounded bg-emerald-100 px-1.5 py-0.5 text-[11px] font-medium text-emerald-700">tersimpan</span>
                        @endif
                    </label>
                    <input id="anthropic_api_key" type="password" name="anthropic_api_key" autocomplete="off"
                           placeholder="{{ $aiApiKey !== '' ? 'Biarkan kosong agar key lama tetap dipakai' : 'sk-ant-api03-…' }}"
                           class="w-full rounded-md border-slate-300 font-mono text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                    @error('anthropic_api_key')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-slate-400">Key tidak pernah ditampilkan kembali setelah disimpan.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="ai_model_chat" class="mb-1 block text-sm font-medium text-slate-700">Model untuk chat</label>
                        <select id="ai_model_chat" name="ai_model_chat"
                                class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            @foreach ($aiModels as $id => $label)
                                <option value="{{ $id }}" @selected(old('ai_model_chat', $aiModelChat) === $id)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ai_model_analysis" class="mb-1 block text-sm font-medium text-slate-700">Model analisa bulanan</label>
                        <select id="ai_model_analysis" name="ai_model_analysis"
                                class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                            @foreach ($aiModels as $id => $label)
                                <option value="{{ $id }}" @selected(old('ai_model_analysis', $aiModelAnalysis) === $id)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ai_monthly_quota" class="mb-1 block text-sm font-medium text-slate-700">Kuota per pengguna / bulan</label>
                        <input id="ai_monthly_quota" type="number" name="ai_monthly_quota" min="0" max="10000"
                               value="{{ old('ai_monthly_quota', $aiQuota) }}"
                               class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        @error('ai_monthly_quota')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        <p class="mt-1 text-xs text-slate-400">Jumlah pertanyaan. Isi 0 untuk tanpa batas.</p>
                    </div>
                </div>

                <label class="flex items-start gap-3">
                    <input type="checkbox" name="ai_auto_monthly" value="1" @checked(old('ai_auto_monthly', $aiAutoMonthly))
                           class="mt-0.5 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span class="text-sm text-slate-700">
                        Kirim analisa bulanan otomatis
                        <span class="block text-xs text-slate-400">
                            Setiap tanggal 1 pukul 07.00, pengguna aktif yang sudah menghubungkan Telegram menerima analisa bulan sebelumnya.
                            Analisa ini memakai model yang dipilih di atas dan <b>tidak</b> memotong kuota pengguna.
                        </span>
                    </span>
                </label>

                <div class="rounded-md bg-slate-50 p-3 text-xs leading-relaxed text-slate-600 ring-1 ring-slate-200">
                    <p class="font-semibold text-slate-700">Agar penjadwalan berjalan, satu proses ini harus hidup di server:</p>
                    <p class="mt-1 font-mono">php artisan schedule:work</p>
                    <p class="mt-1">Uji kirim manual tanpa menunggu tanggal 1:
                        <span class="font-mono">php artisan ai:analisa-bulanan --user=1</span></p>
                </div>

                <div class="flex flex-wrap justify-end gap-2">
                    @if ($aiApiKey !== '')
                        <button type="submit" form="form-hapus-ai-key"
                                class="rounded-md border border-red-300 px-4 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50">
                            Hapus API Key
                        </button>
                    @endif
                    <button type="submit"
                            class="rounded-md bg-brand-600 px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                        Simpan Pengaturan AI
                    </button>
                </div>
            </form>

            @if ($aiApiKey !== '')
                <form method="POST" action="{{ route('admin.pengaturan.ai-key') }}" id="form-hapus-ai-key"
                      data-confirm="Hapus API key Anthropic? Asisten AI berhenti melayani permintaan baru.">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </div>

        {{-- Voucher --}}
        <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-600">Voucher Diskon</h3>

            {{-- Form tambah voucher --}}
            <form method="POST" action="{{ route('admin.voucher.store') }}"
                  class="mt-4 grid items-end gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:grid-cols-[1fr_8.5rem_8.5rem_7rem_9.5rem_auto]">
                @csrf
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Kode</label>
                    <input type="text" name="code" value="{{ old('code') }}" placeholder="HEMAT50" required
                           class="w-full rounded-md border-slate-300 text-sm uppercase shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Jenis</label>
                    <select name="discount_type"
                            class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                        <option value="percent" @selected(old('discount_type') === 'percent')>Persen (%)</option>
                        <option value="fixed" @selected(old('discount_type') === 'fixed')>Nominal (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Nilai</label>
                    <input type="number" step="0.01" name="discount_value" value="{{ old('discount_value') }}" placeholder="50" required
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Maks Pakai</label>
                    <input type="number" name="max_uses" value="{{ old('max_uses') }}" placeholder="∞" min="1"
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-500">Berlaku s/d</label>
                    <input type="date" name="valid_until" value="{{ old('valid_until') }}"
                           class="w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
                </div>
                <button type="submit"
                        class="rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">
                    + Buat
                </button>
                @error('code')<p class="col-span-full text-xs text-red-600">{{ $message }}</p>@enderror
                @error('discount_value')<p class="col-span-full text-xs text-red-600">{{ $message }}</p>@enderror
                @error('valid_until')<p class="col-span-full text-xs text-red-600">{{ $message }}</p>@enderror
            </form>

            {{-- Daftar voucher --}}
            @if ($vouchers->isEmpty())
                <p class="mt-4 text-sm text-slate-400">Belum ada voucher.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-slate-500">
                                <th class="px-2 py-1.5">Kode</th>
                                <th class="px-2 py-1.5">Diskon</th>
                                <th class="px-2 py-1.5 text-right">Terpakai</th>
                                <th class="px-2 py-1.5">Berlaku s/d</th>
                                <th class="px-2 py-1.5">Status</th>
                                <th class="px-2 py-1.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($vouchers as $voucher)
                                <tr class="border-t border-slate-100 {{ $voucher->is_active ? '' : 'opacity-50' }}">
                                    <td class="px-2 py-1.5 font-mono font-semibold">{{ $voucher->code }}</td>
                                    <td class="px-2 py-1.5">{{ $voucher->discountLabel() }}</td>
                                    <td class="px-2 py-1.5 text-right">
                                        {{ $voucher->used_count }}{{ $voucher->max_uses ? ' / '.$voucher->max_uses : '' }}
                                    </td>
                                    <td class="px-2 py-1.5">{{ $voucher->valid_until?->format('d/m/Y') ?? '∞' }}</td>
                                    <td class="px-2 py-1.5">
                                        @if ($voucher->isUsable())
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-700">Aktif</span>
                                        @else
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="px-2 py-1.5">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <form method="POST" action="{{ route('admin.voucher.toggle', $voucher) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-md border border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50">
                                                    {{ $voucher->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.voucher.destroy', $voucher) }}"
                                                  data-confirm="Voucher {{ $voucher->code }} akan dihapus permanen.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-md border border-rose-200 px-2.5 py-1 text-xs font-medium text-rose-600 hover:bg-rose-50">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
