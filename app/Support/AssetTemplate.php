<?php

namespace App\Support;

/**
 * Daftar aset investasi default beserta ekspektasi imbal hasil (kolom "Teori")
 * dan jenis imbal hasilnya — persis dari sheet "Alokasi Aset" dan
 * "Imbal Hasil Aset" workbook keuangan.
 */
class AssetTemplate
{
    /**
     * @return array<int, array{name: string, expected_return_pct: float, return_type: string}>
     */
    public static function rows(): array
    {
        return [
            ['name' => 'Deposito > 1 Bulan', 'expected_return_pct' => 5.0, 'return_type' => 'bunga'],
            ['name' => 'ORI / Obligasi', 'expected_return_pct' => 10.0, 'return_type' => 'kupon'],
            ['name' => 'Unit Link Jangka Menengah', 'expected_return_pct' => 10.0, 'return_type' => 'kenaikan_nab'],
            ['name' => 'Reksadana Pendapatan Tetap', 'expected_return_pct' => 10.0, 'return_type' => 'kenaikan_nab'],
            ['name' => 'Logam Mulia', 'expected_return_pct' => 10.0, 'return_type' => 'capital_gain'],
            ['name' => 'Saham', 'expected_return_pct' => 20.0, 'return_type' => 'capital_gain'],
            ['name' => 'Reksadana Saham 1', 'expected_return_pct' => 15.0, 'return_type' => 'kenaikan_nab'],
            ['name' => 'Reksadana Saham 2', 'expected_return_pct' => 15.0, 'return_type' => 'kenaikan_nab'],
            ['name' => 'Unit Link Saham', 'expected_return_pct' => 15.0, 'return_type' => 'kenaikan_nab'],
            ['name' => 'Properti ke-2', 'expected_return_pct' => 15.0, 'return_type' => 'hasil_sewa'],
            ['name' => 'Properti ke-3', 'expected_return_pct' => 15.0, 'return_type' => 'hasil_sewa'],
            ['name' => 'Properti ke-4', 'expected_return_pct' => 15.0, 'return_type' => 'hasil_sewa'],
            ['name' => 'Properti ke-5', 'expected_return_pct' => 15.0, 'return_type' => 'hasil_sewa'],
            ['name' => 'Ruko', 'expected_return_pct' => 15.0, 'return_type' => 'hasil_sewa'],
            ['name' => 'Apartemen', 'expected_return_pct' => 15.0, 'return_type' => 'hasil_sewa'],
            ['name' => 'Tanah 1', 'expected_return_pct' => 15.0, 'return_type' => 'capital_gain'],
            ['name' => 'Tanah 2', 'expected_return_pct' => 15.0, 'return_type' => 'capital_gain'],
            ['name' => 'Investasi Bisnis', 'expected_return_pct' => 20.0, 'return_type' => 'laba_bersih'],
        ];
    }
}
