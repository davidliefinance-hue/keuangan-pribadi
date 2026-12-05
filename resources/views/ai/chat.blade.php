@extends('layouts.app')

@section('title', 'Asisten Keuangan')

@section('content')
<div class="mx-auto flex h-[calc(100vh-9rem)] max-w-4xl flex-col">

    {{-- Kepala: status kuota + tombol mulai ulang --}}
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-white">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
            </span>
            <div class="leading-tight">
                <p class="text-sm font-semibold text-slate-800">Asisten Keuangan</p>
                <p class="text-xs text-slate-500">Menjawab berdasarkan data Anda sendiri</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if ($kuota > 0)
                <span id="badge-kuota"
                      class="rounded-full bg-slate-200 px-3 py-1 text-xs font-medium text-slate-600">
                    Sisa {{ $sisa }} dari {{ $kuota }} pertanyaan bulan ini
                </span>
            @endif

            <form method="POST" action="{{ route('asisten.reset') }}" id="form-reset">
                @csrf
                <button type="submit"
                        class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50">
                    Mulai obrolan baru
                </button>
            </form>
        </div>
    </div>

    @unless ($aktif)
        <div class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Asisten AI belum diaktifkan oleh pengelola aplikasi. Hubungi admin untuk mengaktifkannya.
        </div>
    @endunless

    {{-- Daftar pesan --}}
    <div id="chat-log"
         class="flex-1 space-y-4 overflow-y-auto rounded-xl border border-slate-200 bg-white p-4 shadow-sm">

        @if ($messages->isEmpty())
            <div id="chat-kosong" class="flex h-full flex-col items-center justify-center px-4 text-center">
                <p class="text-sm font-medium text-slate-700">Ada yang ingin ditanyakan soal keuangan Anda?</p>
                <p class="mt-1 max-w-md text-xs text-slate-500">
                    Asisten membaca transaksi, anggaran, neraca, dan rencana Anda — lalu menjawab dengan angka yang sebenarnya.
                </p>
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    @foreach ([
                        'Bagaimana kondisi keuangan saya bulan ini?',
                        'Pengeluaran saya paling besar di pos apa?',
                        'Apakah cicilan saya masih dalam batas aman?',
                        'Bandingkan pengeluaran 3 bulan terakhir',
                    ] as $contoh)
                        <button type="button"
                                class="contoh-tanya rounded-full border border-slate-300 px-3 py-1.5 text-xs text-slate-600 transition hover:border-brand-500 hover:bg-brand-50 hover:text-brand-700">
                            {{ $contoh }}
                        </button>
                    @endforeach
                </div>
            </div>
        @else
            @foreach ($messages as $message)
                <div class="flex {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[85%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed
                                {{ $message->role === 'user'
                                    ? 'bg-brand-600 text-white'
                                    : 'bg-slate-100 text-slate-800' }}">
                        {!! nl2br(e($message->display_text)) !!}
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    {{-- Kotak tulis --}}
    <form id="form-chat" class="mt-3 flex items-end gap-2">
        <textarea id="input-pesan" rows="1" maxlength="2000"
                  placeholder="Tanya apa saja soal keuangan Anda…"
                  @disabled(! $aktif)
                  class="max-h-40 flex-1 resize-none rounded-xl border-slate-300 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500 disabled:bg-slate-100"></textarea>
        <button type="submit" id="btn-kirim" @disabled(! $aktif)
                class="flex h-[42px] items-center gap-2 rounded-xl bg-brand-600 px-4 text-sm font-medium text-white transition hover:bg-brand-700 disabled:cursor-not-allowed disabled:bg-slate-300">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5"/></svg>
            Kirim
        </button>
    </form>

    <p class="mt-2 text-center text-[11px] text-slate-400">
        Asisten bisa keliru — periksa kembali angka penting sebelum mengambil keputusan besar.
    </p>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const log = document.getElementById('chat-log');
    const form = document.getElementById('form-chat');
    const input = document.getElementById('input-pesan');
    const tombol = document.getElementById('btn-kirim');
    const badge = document.getElementById('badge-kuota');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    const gulung = () => { log.scrollTop = log.scrollHeight; };

    // Escape dulu, baru pola markdown diubah jadi tag — urutan ini yang
    // mencegah teks dari model menyuntikkan HTML.
    function keHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks;

        return div.innerHTML
            .replace(/\*\*(.+?)\*\*/gs, '<strong>$1</strong>')
            .replace(/^#{1,6}\s*(.+)$/gm, '<strong>$1</strong>')
            .replace(/^\s*[-–]\s+/gm, '• ')
            .replace(/\n/g, '<br>');
    }

    function tambahPesan(peran, isiHtml) {
        document.getElementById('chat-kosong')?.remove();

        const baris = document.createElement('div');
        baris.className = 'flex ' + (peran === 'user' ? 'justify-end' : 'justify-start');

        const balon = document.createElement('div');
        balon.className = 'max-w-[85%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed ' +
            (peran === 'user' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-800');
        balon.innerHTML = isiHtml;

        baris.appendChild(balon);
        log.appendChild(baris);
        gulung();

        return baris;
    }

    function kartuUsulan(usulan) {
        const kartu = document.createElement('div');
        kartu.className = 'rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm';
        kartu.innerHTML =
            '<p class="font-medium text-amber-900">Usulan pencatatan</p>' +
            '<p class="mt-1 text-amber-800"></p>' +
            '<div class="mt-3 flex gap-2">' +
            '<button type="button" data-aksi="setujui" class="rounded-md bg-brand-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-brand-700">Simpan transaksi</button>' +
            '<button type="button" data-aksi="tolak" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">Batalkan</button>' +
            '</div>';
        kartu.querySelector('p:nth-of-type(2)').textContent = usulan.ringkasan;

        kartu.querySelectorAll('button').forEach((btn) => {
            btn.addEventListener('click', async () => {
                kartu.querySelectorAll('button').forEach((b) => (b.disabled = true));

                const url = btn.dataset.aksi === 'setujui'
                    ? '{{ url('asisten/usulan') }}/' + usulan.id + '/setujui'
                    : '{{ url('asisten/usulan') }}/' + usulan.id + '/tolak';

                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    const data = await res.json();

                    kartu.className = 'rounded-xl border p-3 text-sm ' + (data.ok
                        ? 'border-emerald-300 bg-emerald-50 text-emerald-800'
                        : 'border-slate-300 bg-slate-50 text-slate-600');
                    kartu.textContent = data.pesan;
                } catch (e) {
                    kartu.querySelectorAll('button').forEach((b) => (b.disabled = false));
                    Swal.fire('Gagal', 'Tidak bisa menghubungi server. Coba lagi.', 'error');
                }
            });
        });

        const pembungkus = document.createElement('div');
        pembungkus.className = 'flex justify-start';
        pembungkus.appendChild(kartu);
        kartu.classList.add('max-w-[85%]');
        log.appendChild(pembungkus);
        gulung();
    }

    async function kirim(teks) {
        if (!teks.trim()) return;

        tambahPesan('user', keHtml(teks));
        input.value = '';
        input.style.height = 'auto';
        tombol.disabled = true;

        const menunggu = tambahPesan('assistant',
            '<span class="inline-flex items-center gap-1 text-slate-400">' +
            '<span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400"></span>' +
            '<span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400" style="animation-delay:.15s"></span>' +
            '<span class="h-1.5 w-1.5 animate-bounce rounded-full bg-slate-400" style="animation-delay:.3s"></span>' +
            '</span>');

        try {
            const res = await fetch('{{ route('asisten.kirim') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ pesan: teks }),
            });

            const data = await res.json();
            menunggu.remove();

            if (!data.ok) {
                tambahPesan('assistant',
                    '<span class="text-rose-600">' + keHtml(data.pesan || 'Terjadi kesalahan.') + '</span>');
                return;
            }

            tambahPesan('assistant', keHtml(data.balasan));
            (data.usulan || []).forEach(kartuUsulan);

            if (badge && data.sisa !== null && data.sisa !== undefined) {
                badge.textContent = 'Sisa ' + data.sisa + ' dari {{ $kuota }} pertanyaan bulan ini';
            }
        } catch (e) {
            menunggu.remove();
            tambahPesan('assistant',
                '<span class="text-rose-600">Gagal menghubungi server. Periksa koneksi lalu coba lagi.</span>');
        } finally {
            tombol.disabled = false;
            input.focus();
        }
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        kirim(input.value);
    });

    // Enter mengirim, Shift+Enter membuat baris baru.
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            kirim(input.value);
        }
    });

    input.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 160) + 'px';
    });

    document.querySelectorAll('.contoh-tanya').forEach((btn) => {
        btn.addEventListener('click', () => kirim(btn.textContent.trim()));
    });

    gulung();
})();
</script>
@endpush
