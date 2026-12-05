@php
    $current = \Carbon\Carbon::create($year, $month, 1);
    $prev = $current->copy()->subMonth();
    $next = $current->copy()->addMonth();
@endphp

<div class="month-nav flex items-center gap-1"
     data-url-template="{{ route($routeName, ['year' => '__Y__', 'month' => '__M__']) }}">
    <a href="{{ route($routeName, ['year' => $prev->year, 'month' => $prev->month]) }}"
       class="rounded-md border border-slate-300 px-2.5 py-1.5 text-sm text-slate-600 hover:bg-slate-50" title="Bulan sebelumnya">‹</a>

    <select class="mn-month rounded-md border-slate-300 text-sm font-semibold text-slate-700 shadow-sm focus:border-brand-500 focus:ring-brand-500"
            title="Pilih bulan">
        @for ($m = 1; $m <= 12; $m++)
            <option value="{{ $m }}" @selected($m === (int) $month)>{{ nama_bulan($m) }}</option>
        @endfor
    </select>
    <select class="mn-year rounded-md border-slate-300 text-sm font-semibold text-slate-700 shadow-sm focus:border-brand-500 focus:ring-brand-500"
            title="Pilih tahun">
        @for ($y = max(now()->year + 1, (int) $year); $y >= min(now()->year - 5, (int) $year); $y--)
            <option value="{{ $y }}" @selected($y === (int) $year)>{{ $y }}</option>
        @endfor
    </select>

    <a href="{{ route($routeName, ['year' => $next->year, 'month' => $next->month]) }}"
       class="rounded-md border border-slate-300 px-2.5 py-1.5 text-sm text-slate-600 hover:bg-slate-50" title="Bulan berikutnya">›</a>
</div>
