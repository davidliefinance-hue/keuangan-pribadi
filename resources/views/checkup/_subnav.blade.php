@php
    $tabs = [
        ['route' => 'checkup.neraca.edit', 'pattern' => 'checkup.neraca.*', 'label' => 'Neraca'],
        ['route' => 'checkup.alokasi.edit', 'pattern' => 'checkup.alokasi.*', 'label' => 'Alokasi Aset'],
        ['route' => 'checkup.dps.edit', 'pattern' => 'checkup.dps.*', 'label' => 'DPS (Pensiun)'],
        ['route' => 'checkup.dpa.index', 'pattern' => 'checkup.dpa.*', 'label' => 'DPA (Pendidikan)'],
        ['route' => 'checkup.imbal-hasil.edit', 'pattern' => 'checkup.imbal-hasil.*', 'label' => 'Imbal Hasil'],
    ];
@endphp

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Check-Up Tahunan</p>
        <p class="text-lg font-semibold text-slate-800">{{ $session->displayLabel() }}</p>
    </div>
    <a href="{{ route('checkup.index') }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">← Semua Check-Up</a>
</div>

<div class="mb-6 flex flex-wrap gap-1 rounded-lg bg-slate-200/70 p-1">
    @foreach ($tabs as $tab)
        @if (Route::has($tab['route']))
            <a href="{{ route($tab['route'], $session) }}"
               class="rounded-md px-3.5 py-1.5 text-sm font-medium transition {{ request()->routeIs($tab['pattern']) ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-slate-800' }}">
                {{ $tab['label'] }}
            </a>
        @endif
    @endforeach
    @if (Route::has('cetak.checkup'))
        <a href="{{ route('cetak.checkup', $session) }}"
           class="ml-auto rounded-md px-3.5 py-1.5 text-sm font-medium text-slate-600 transition hover:text-slate-800">
            🖨 Cetak
        </a>
    @endif
</div>
