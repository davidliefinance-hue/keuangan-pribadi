<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">

    {{-- Tailwind CSS via CDN --}}
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Instrument Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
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

    {{-- jQuery + DataTables --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.2/css/dataTables.dataTables.min.css">
    <script src="https://cdn.datatables.net/2.3.2/js/dataTables.min.js"></script>

    {{-- Select2 (dropdown dengan pencarian) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    {{-- SweetAlert2 --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    {{-- Chart.js --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>

    {{-- Helper aplikasi via Vite (auto-refresh saat development) --}}
    @if (file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json')))
        @vite('resources/js/app.js')
    @endif

    <style>
        table.dataTable thead th { font-weight: 600; }
        [x-cloak] { display: none !important; }

        /* Samakan tampilan Select2 dengan input Tailwind */
        .select2-container--default .select2-selection--single {
            height: 38px;
            border-color: rgb(203 213 225);
            border-radius: 0.375rem;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            font-size: 0.875rem;
            color: rgb(30 41 59);
            padding-left: 0.75rem;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px; }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #14b8a6;
            box-shadow: 0 0 0 1px #14b8a6;
        }
        .select2-dropdown { border-color: rgb(203 213 225); font-size: 0.875rem; }
        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
            background-color: #0d9488;
        }
        .select2-container--default .select2-search--dropdown .select2-search__field {
            border-color: rgb(203 213 225);
            border-radius: 0.375rem;
            padding: 0.375rem 0.5rem;
        }
        .select2-results__group { font-weight: 600; color: rgb(51 65 85); }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
    <div class="flex min-h-screen">
        {{-- Sidebar --}}
        @include('partials.sidebar')

        {{-- Konten utama --}}
        <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
            <header class="sticky top-0 z-20 flex h-14 items-center justify-between border-b border-slate-200 bg-white px-4 shadow-sm sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" id="sidebar-toggle"
                            class="rounded-md p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
                            aria-label="Buka menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                        </svg>
                    </button>
                    <h1 class="text-base font-semibold text-slate-800 sm:text-lg">@yield('title', 'Dashboard')</h1>
                </div>
                @auth
                    <div class="flex items-center gap-4">
                        <span class="hidden text-sm text-slate-500 sm:inline">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100">
                                Keluar
                            </button>
                        </form>
                    </div>
                @endauth
            </header>

            <main class="flex-1 p-4 sm:p-6">
                @yield('content')
            </main>

            <footer class="border-t border-slate-200 px-6 py-3 text-center text-xs text-slate-400">
                {{ config('app.name') }} — Pencatatan &amp; Analisa Keuangan Pribadi (Metode Check-Up Keuangan)
            </footer>
        </div>
    </div>

    @include('partials.flash')

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggle = document.getElementById('sidebar-toggle');
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const close = () => { sidebar.classList.add('-translate-x-full'); overlay.classList.add('hidden'); };
            toggle?.addEventListener('click', () => {
                sidebar.classList.toggle('-translate-x-full');
                overlay.classList.toggle('hidden');
            });
            overlay?.addEventListener('click', close);
        });
    </script>
    @stack('scripts')
</body>
</html>
