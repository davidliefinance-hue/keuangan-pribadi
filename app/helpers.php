<?php

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi format Rupiah Indonesia. rupiah(1500000) => "Rp 1.500.000".
     */
    function rupiah(int|float|string|null $value, bool $withSymbol = true): string
    {
        $value = (float) ($value ?? 0);
        $formatted = number_format(abs(round($value)), 0, ',', '.');
        $prefix = $withSymbol ? 'Rp ' : '';

        return ($value < 0 ? '-' : '').$prefix.$formatted;
    }
}

if (! function_exists('pct')) {
    /**
     * Format pecahan desimal menjadi persen. pct(0.125) => "12,5%".
     */
    function pct(int|float|string|null $value, int $decimals = 1): string
    {
        return number_format((float) ($value ?? 0) * 100, $decimals, ',', '.').'%';
    }
}

if (! function_exists('nama_bulan')) {
    function nama_bulan(int $bulan): string
    {
        return [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ][$bulan] ?? '';
    }
}
