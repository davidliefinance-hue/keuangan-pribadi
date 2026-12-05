<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Keuangan Pribadi — Financial Check-Up Keluarga</title>
    <meta name="description" content="Aplikasi pencatatan & analisa keuangan keluarga dengan metode check-up keuangan: anggaran, neraca, dana pensiun, dana pendidikan anak, dan check-up tahunan.">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Instrument Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                    colors: {
                        brand: {
                            50: '#f0fdfa', 100: '#ccfbf1', 200: '#99f6e4', 300: '#5eead4',
                            400: '#2dd4bf', 500: '#14b8a6', 600: '#0d9488', 700: '#0f766e',
                            800: '#115e59', 900: '#134e4a', 950: '#042f2e',
                        },
                    },
                },
            },
        };
    </script>
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">
    {{-- Navbar --}}
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
            <div class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-lg font-bold text-white">K</span>
                <div class="leading-tight">
                    <p class="font-semibold text-slate-800">Keuangan Pribadi</p>
                    <p class="text-[11px] text-slate-400">Financial Check-Up Keluarga</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}"
                   class="rounded-md px-4 py-2 text-sm font-semibold text-slate-600 transition hover:text-slate-900">Masuk</a>
                <a href="{{ route('register') }}"
                   class="rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-700">Daftar</a>
            </div>
        </div>
    </header>

    {{-- Hero --}}
    <section class="mx-auto max-w-6xl px-4 py-16 text-center sm:px-6 sm:py-24">
        <span class="rounded-full bg-brand-100 px-3.5 py-1.5 text-xs font-semibold text-brand-700">
            Metode Financial Check-Up Keluarga — kini dalam bentuk aplikasi
        </span>
        <h1 class="mx-auto mt-5 max-w-3xl text-4xl font-bold leading-tight text-slate-900 sm:text-5xl">
            Rapikan Keuangan Keluarga,<br>
            <span class="text-brand-600">Rencanakan Masa Depan.</span>
        </h1>
        <p class="mx-auto mt-5 max-w-2xl text-lg text-slate-500">
            Catat pemasukan &amp; pengeluaran per pos, disiplinkan anggaran, dan hitung kebutuhan
            dana pensiun serta pendidikan anak — semua dengan rumus yang sama persis dengan
            workbook keuangan, tanpa perlu jago Excel.
        </p>
        <div class="mt-8 flex items-center justify-center gap-3">
            <a href="{{ route('register') }}"
               class="rounded-lg bg-brand-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-brand-600/20 transition hover:bg-brand-700">
                Mulai Sekarang
            </a>
            <a href="{{ route('login') }}"
               class="rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                Saya Sudah Punya Akun
            </a>
        </div>
    </section>

    {{-- Fitur --}}
    <section class="border-t border-slate-200 bg-white py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 class="text-center text-2xl font-bold text-slate-900">Satu Aplikasi, Seluruh Siklus Keuangan Keluarga</h2>
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['📒', 'Transaksi & Anggaran per Pos', 'Catat harian dengan struktur pos (Rumah, Utilitas, Makanan, dst.), anggaran bulanan/tahunan, dan biaya berulang yang otomatis dibagi rata.'],
                    ['📊', 'Laporan & Rasio Kesehatan', 'Anggaran vs aktual, rasio cicilan utang ≤30%, investasi ≥10%, plus peringatan otomatis saat keuangan mulai goyah.'],
                    ['🎯', 'Tujuan Keuangan', 'NEED vs WANT, jangka pendek sampai panjang — lengkap dengan cicilan investasi bulanan yang dihitung otomatis.'],
                    ['🏦', 'Neraca & Alokasi Aset', 'Potret kekayaan bersih tahunan, health check usia × income ÷ 10, dan evaluasi imbal hasil tiap aset vs target.'],
                    ['👴', 'Dana Pensiun (DPS)', '4 skenario dana pensiun: dana habis atau dana abadi yang bisa diwariskan — tahu persis berapa harus menabung per bulan.'],
                    ['🎓', 'Dana Pendidikan Anak (DPA)', 'Uang pangkal TK sampai S1 per anak dengan inflasi pendidikan 8% dan rekomendasi produk investasi per jangka waktu.'],
                ] as [$icon, $title, $desc])
                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-6">
                        <span class="text-3xl">{{ $icon }}</span>
                        <h3 class="mt-3 font-semibold text-slate-800">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-500">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Harga --}}
    <section class="py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mx-auto max-w-md rounded-2xl border-2 border-brand-600 bg-white p-8 text-center shadow-xl shadow-brand-600/10">
                <p class="text-sm font-semibold uppercase tracking-wide text-brand-600">Langganan</p>
                @if ($price > 0)
                    <p class="mt-3 text-4xl font-bold text-slate-900">{{ rupiah($price) }}</p>
                    <p class="mt-1 text-sm text-slate-500">per {{ $months }} bulan · semua fitur · data tersimpan aman</p>
                    <p class="mt-3 rounded-lg bg-brand-50 px-3 py-2 text-xs text-brand-700">
                        💡 Punya kode voucher? Masukkan saat mendaftar untuk mendapat diskon.
                    </p>
                @else
                    <p class="mt-3 text-4xl font-bold text-slate-900">Gratis</p>
                    <p class="mt-1 text-sm text-slate-500">Semua fitur terbuka — langsung pakai setelah daftar.</p>
                @endif
                <a href="{{ route('register') }}"
                   class="mt-6 block rounded-lg bg-brand-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-brand-700">
                    Daftar Sekarang
                </a>
            </div>
        </div>
    </section>

    <footer class="border-t border-slate-200 bg-white py-6 text-center text-xs text-slate-400">
        © {{ now()->year }} Keuangan Pribadi — Pencatatan &amp; Analisa Keuangan Keluarga (Metode Check-Up Keuangan)
    </footer>
</body>
</html>
