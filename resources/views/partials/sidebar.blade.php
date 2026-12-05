@php
    $navItem = fn (string $routePattern) => request()->routeIs($routePattern)
        ? 'bg-brand-700 text-white'
        : 'text-slate-300 hover:bg-slate-700/60 hover:text-white';
@endphp

<div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-slate-900/50 lg:hidden"></div>

<aside id="sidebar"
       class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-slate-800 transition-transform duration-200 lg:translate-x-0">
    <div class="flex h-14 items-center gap-2 border-b border-slate-700 px-5">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-600 text-lg font-bold text-white">K</span>
        <div class="leading-tight">
            <p class="text-sm font-semibold text-white">Keuangan Pribadi</p>
            <p class="text-[11px] text-slate-400">Financial Check-Up Keluarga</p>
        </div>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4 text-sm">
        {{-- Menu aplikasi disembunyikan untuk admin — admin fokus mengelola layanan. --}}
        @unless (auth()->user()?->is_admin)
        <div class="space-y-1">
            @if (Route::has('dashboard'))
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('dashboard') }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12 11.2 3.05a1.125 1.125 0 0 1 1.59 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75"/></svg>
                    Dashboard
                </a>
            @endif
            @if (Route::has('transaksi.index'))
                <a href="{{ route('transaksi.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('transaksi.*') }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                    Transaksi
                </a>
            @endif
            @if (Route::has('anggaran.index'))
                <a href="{{ route('anggaran.index', ['year' => now()->year, 'month' => now()->month]) }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('anggaran.*') }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    Anggaran Bulanan
                </a>
            @endif
            @if (Route::has('asisten'))
                <a href="{{ route('asisten') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('asisten*') }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
                    Asisten AI
                </a>
            @endif
        </div>

        @if (Route::has('laporan.anggaran') || Route::has('laporan.rasio'))
            <div>
                <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Laporan</p>
                <div class="space-y-1">
                    @if (Route::has('laporan.anggaran'))
                        <a href="{{ route('laporan.anggaran', ['year' => now()->year, 'month' => now()->month]) }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('laporan.anggaran') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
                            Anggaran vs Aktual
                        </a>
                    @endif
                    @if (Route::has('laporan.rasio'))
                        <a href="{{ route('laporan.rasio', ['year' => now()->year, 'month' => now()->month]) }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('laporan.rasio') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z"/></svg>
                            Rasio Keuangan
                        </a>
                    @endif
                </div>
            </div>
        @endif

        @if (Route::has('tujuan.index') || Route::has('profil-keluarga.edit') || Route::has('kalkulator.kpr'))
            <div>
                <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Perencanaan</p>
                <div class="space-y-1">
                    @if (Route::has('tujuan.index'))
                        <a href="{{ route('tujuan.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('tujuan.*') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5"/></svg>
                            Tujuan Keuangan
                        </a>
                    @endif
                    @if (Route::has('profil-keluarga.edit'))
                        <a href="{{ route('profil-keluarga.edit') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('profil-keluarga.*') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                            Profil Keluarga
                        </a>
                    @endif
                    @if (Route::has('kalkulator.kpr'))
                        <a href="{{ route('kalkulator.kpr') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('kalkulator.*') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 15.75V18m-7.5-6.75h.008v.008H8.25v-.008Zm0 2.25h.008v.008H8.25V13.5Zm0 2.25h.008v.008H8.25v-.008Zm0 2.25h.008v.008H8.25V18Zm2.498-6.75h.007v.008h-.007v-.008Zm0 2.25h.007v.008h-.007V13.5Zm0 2.25h.007v.008h-.007v-.008Zm0 2.25h.007v.008h-.007V18Zm2.504-6.75h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V13.5Zm0 2.25h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V18Zm2.498-6.75h.008v.008h-.008v-.008ZM8.25 6h7.5v2.25h-7.5V6ZM12 2.25c-1.892 0-3.758.11-5.593.322C5.307 2.7 4.5 3.65 4.5 4.757V19.5a2.25 2.25 0 0 0 2.25 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25V4.757c0-1.108-.806-2.057-1.907-2.185A48.507 48.507 0 0 0 12 2.25Z"/></svg>
                            Kalkulator KPR
                        </a>
                    @endif
                </div>
            </div>
        @endif

        @if (Route::has('checkup.index'))
            <div>
                <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Check-Up Berkala</p>
                <div class="space-y-1">
                    <a href="{{ route('checkup.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('checkup.*') }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z"/></svg>
                        Check-Up Tahunan
                    </a>
                </div>
            </div>
        @endif

        @if (Route::has('kategori.index'))
            <div>
                <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pengaturan</p>
                <div class="space-y-1">
                    <a href="{{ route('kategori.index') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('kategori.*') }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z"/></svg>
                        Kategori / Pos
                    </a>
                    @if (Route::has('telegram.link'))
                        <a href="{{ route('telegram.link') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('telegram.*') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5"/></svg>
                            Hubungkan Telegram
                        </a>
                    @endif
                    @if (Route::has('langganan'))
                        <a href="{{ route('langganan') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('langganan') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                            Langganan Saya
                        </a>
                    @endif
                    @if (Route::has('kata-sandi.edit'))
                        <a href="{{ route('kata-sandi.edit') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('kata-sandi.*') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z"/></svg>
                            Ubah Kata Sandi
                        </a>
                    @endif
                </div>
            </div>
        @endif
        @endunless

        @if (auth()->user()?->is_admin)
            <div>
                <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-amber-400/80">Admin</p>
                <div class="space-y-1">
                    @if (Route::has('admin.pembayaran'))
                        <a href="{{ route('admin.pembayaran') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('admin.pembayaran*') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                            Verifikasi Pembayaran
                        </a>
                    @endif
                    @if (Route::has('admin.pengguna'))
                        <a href="{{ route('admin.pengguna') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('admin.pengguna*') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                            Pengguna
                        </a>
                    @endif
                    @if (Route::has('kata-sandi.edit'))
                        <a href="{{ route('kata-sandi.edit') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('kata-sandi.*') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z"/></svg>
                            Ubah Kata Sandi
                        </a>
                    @endif
                    @if (Route::has('admin.ai'))
                        <a href="{{ route('admin.ai') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('admin.ai') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
                            Pemakaian AI
                        </a>
                    @endif
                    @if (Route::has('admin.pengaturan'))
                        <a href="{{ route('admin.pengaturan') }}" class="flex items-center gap-3 rounded-md px-3 py-2 font-medium {{ $navItem('admin.pengaturan*') }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            Pengaturan Langganan
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </nav>
</aside>
