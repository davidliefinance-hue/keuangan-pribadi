<?php

namespace App\Support;

/**
 * Baris default Neraca, persis dari sheet "Neraca" workbook keuangan.
 * Dipakai untuk mengisi awal neraca saat Sesi Check-Up baru dibuat.
 */
class NeracaTemplate
{
    /**
     * @return array<int, array{side: string, bucket: ?string, name: string}>
     */
    public static function rows(): array
    {
        $rows = [];
        $push = function (string $side, ?string $bucket, array $names) use (&$rows) {
            foreach ($names as $name) {
                $rows[] = ['side' => $side, 'bucket' => $bucket, 'name' => $name];
            }
        };

        $push('asset', 'likuid', [
            'Tabungan', 'Deposito 1 Bulan', 'Reksadana Pasar Uang', 'Mata Uang Asing',
        ]);

        $push('asset', 'arus_kas_plus', [
            'Deposito > 1 Bulan', 'ORI / Obligasi', 'Unit Link Jangka Menengah',
            'Reksadana Pendapatan Tetap', 'Logam Mulia', 'Saham',
            'Reksadana Saham 1', 'Reksadana Saham 2', 'Unit Link Saham',
            'Properti ke-2', 'Properti ke-3', 'Properti ke-4', 'Properti ke-5',
            'Ruko', 'Apartemen', 'Tanah 1', 'Tanah 2', 'Investasi Bisnis',
        ]);

        $push('asset', 'arus_kas_minus', [
            'Rumah Pertama (dihuni)', 'Kendaraan 1', 'Kendaraan 2', 'Kendaraan 3', 'Kendaraan 4',
        ]);

        $push('liability', null, [
            'Kartu Kredit', 'KTA', 'KPR 1', 'KPR 2', 'KPR 3', 'KPR 4', 'KPR 5',
            'KKB 1', 'KKB 2', 'KKB 3', 'KKB 4',
            'Kredit Usaha', 'Pinjaman Keluarga', 'Pinjaman Lain-lain',
        ]);

        return $rows;
    }
}
