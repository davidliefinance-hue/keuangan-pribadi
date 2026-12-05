<?php

namespace App\Support;

/**
 * Struktur pos & sub-pos default, diambil persis dari workbook keuangan
 * (lembar anggaran / cetak anggaran). Satu-satunya sumber kebenaran untuk provisioning
 * kategori user baru dan seeder demo.
 */
class DefaultCategories
{
    /**
     * @return array<string, array{type: string, children: string[]}|array{type: string}>
     */
    public static function tree(): array
    {
        return [
            // ---- Pemasukan (leaf tanpa induk) ----
            '_income' => [
                'type' => 'income',
                'children' => [
                    'Gaji Suami', 'THR Suami', 'Bonus Suami',
                    'Gaji Istri', 'THR Istri', 'Bonus Istri',
                    'Kiriman Orang Tua', 'Bunga / Dividen', 'Pemasukan Lainnya',
                ],
            ],

            // ---- Pos pengeluaran ----
            'Rumah' => [
                'type' => 'expense',
                'children' => [
                    'Sewa Rumah / Kost', 'Perbaikan / Jasa / Service', 'Asuransi Rumah',
                    'Furniture', 'Perlengkapan Rumah', 'Perawatan Rumah', 'Lainnya (Rumah)',
                ],
            ],
            'Utilitas' => [
                'type' => 'expense',
                'children' => [
                    'Telepon Rumah', 'Pulsa / Paket Data', 'TV Kabel / Streaming', 'Gas',
                    'Air (PAM)', 'Listrik', 'Internet', 'Keamanan / Kebersihan', 'Lainnya (Utilitas)',
                ],
            ],
            'Makanan' => [
                'type' => 'expense',
                'children' => [
                    'Bahan Baku Masakan', 'Makanan Jadi', 'Makan di Luar Rumah', 'Lainnya (Makanan)',
                ],
            ],
            'Anak' => [
                'type' => 'expense',
                'children' => [
                    'Pendidikan Anak', 'Perlengkapan Sekolah', 'Kursus / Les',
                    'Uang Saku Anak', 'Uang Sekolah Anak', 'Mainan Anak', 'Lainnya (Anak)',
                ],
            ],
            'Hiburan' => [
                'type' => 'expense',
                'children' => [
                    'Hobi', 'Perjalanan Wisata', 'Nonton', 'Lainnya (Hiburan)',
                ],
            ],
            'Kesehatan' => [
                'type' => 'expense',
                'children' => [
                    'Asuransi Kesehatan', 'Biaya Dokter / RS', 'Obat', 'Vitamin / Suplemen',
                    'Perawatan Tubuh', 'Fitness / Kebugaran', 'Lainnya (Kesehatan)',
                ],
            ],
            'Rupa-rupa' => [
                'type' => 'expense',
                'children' => [
                    'Foto', 'Tinta / Printer', 'Bea Pos / Pengiriman', 'Salon / Kecantikan', 'Lainnya (Rupa-rupa)',
                ],
            ],
            'Sandang' => [
                'type' => 'expense',
                'children' => [
                    'Topi', 'Kacamata', 'Celana', 'Baju', 'Tas', 'Sepatu', 'Laundry', 'Lainnya (Sandang)',
                ],
            ],
            'Transportasi' => [
                'type' => 'expense',
                'children' => [
                    'Asuransi Kendaraan', 'BBM', 'Perawatan Kendaraan', 'Parkir', 'Tol',
                    'Sopir', 'Transportasi Umum', 'STNK / Pajak Kendaraan', 'Lainnya (Transportasi)',
                ],
            ],
            'Sosial' => [
                'type' => 'expense',
                'children' => [
                    'Pelayanan', 'Orang Tua', 'Fakir Miskin', 'Sumbangan', 'Beasiswa', 'Perpuluhan / Zakat',
                ],
            ],

            // ---- Pos utang (cicilan) ----
            'Utang' => [
                'type' => 'debt',
                'children' => [
                    'Cicilan KPR', 'Cicilan KPA', 'Cicilan KKB', 'Kartu Kredit', 'KTA', 'Pinjaman Lainnya',
                ],
            ],

            // ---- Pos investasi ----
            'Investasi' => [
                'type' => 'investment',
                'children' => [
                    'Reksadana', 'Deposito', 'Asuransi Jiwa / Unit Link', 'Usaha Baru',
                    'Aset Properti', 'Benda Berharga', 'Saham / Obligasi', 'Non Finansial',
                    'Seminar / Pelatihan', 'Buku', 'Lainnya (Investasi)',
                ],
            ],
        ];
    }
}
