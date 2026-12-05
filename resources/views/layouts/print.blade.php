<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Cetak') — {{ config('app.name') }}</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @page { size: A4; margin: 12mm; }
        }
    </style>
</head>
<body class="bg-white text-slate-900 antialiased">
    <div class="no-print sticky top-0 flex items-center justify-between border-b border-slate-200 bg-slate-50 px-6 py-3">
        <p class="text-sm text-slate-500">Pratinjau cetak — gunakan tombol di kanan untuk mencetak / menyimpan PDF.</p>
        <div class="flex gap-2">
            <button onclick="history.back()" class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Kembali</button>
            <button onclick="window.print()" class="rounded-md bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">Cetak</button>
        </div>
    </div>

    <main class="mx-auto max-w-4xl p-6 print:max-w-none print:p-0">
        @yield('content')
    </main>
</body>
</html>
