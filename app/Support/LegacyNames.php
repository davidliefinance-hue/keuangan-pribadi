<?php

namespace App\Support;

/**
 * Nama tabel & kolom versi terdahulu, dipakai HANYA oleh migrasi penggantian
 * nama (2026_08_05_100003) agar instalasi lama tetap membawa datanya.
 *
 * Setelah semua server selesai bermigrasi, kelas ini beserta migrasi tersebut
 * boleh dihapus.
 */
class LegacyNames
{
    public const SESSION_TABLE = 'o3'.'_sessions';

    public const SESSION_FK = 'o3'.'_session_id';

    /** Tabel yang punya kolom relasi ke sesi check-up. */
    public const RELATED_TABLES = [
        'neraca_items',
        'asset_allocations',
        'dps_plans',
        'dpa_plans',
        'investment_returns',
    ];
}
