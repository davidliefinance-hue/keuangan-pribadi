<?php

use App\Support\LegacyNames;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengganti nama tabel & kolom sesi check-up dari penamaan versi terdahulu
 * ke penamaan baru, tanpa kehilangan data pada instalasi yang sudah berjalan.
 *
 * Instalasi baru melewati migrasi ini karena tabel lamanya memang tidak ada.
 * Memakai SQL mentah (CHANGE / RENAME TABLE) agar kompatibel dengan MySQL 5.7+
 * maupun MariaDB 10.4 yang belum mengenal sintaks RENAME COLUMN.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Kolom relasi di tabel-tabel turunan.
        foreach (LegacyNames::RELATED_TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, LegacyNames::SESSION_FK)) {
                DB::statement(sprintf(
                    'ALTER TABLE `%s` CHANGE `%s` `checkup_session_id` BIGINT UNSIGNED NOT NULL',
                    $table,
                    LegacyNames::SESSION_FK,
                ));
            }
        }

        // 2. Tabel sesinya sendiri.
        if (Schema::hasTable(LegacyNames::SESSION_TABLE) && ! Schema::hasTable('checkup_sessions')) {
            DB::statement(sprintf(
                'RENAME TABLE `%s` TO `checkup_sessions`',
                LegacyNames::SESSION_TABLE,
            ));
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('checkup_sessions') && ! Schema::hasTable(LegacyNames::SESSION_TABLE)) {
            DB::statement(sprintf(
                'RENAME TABLE `checkup_sessions` TO `%s`',
                LegacyNames::SESSION_TABLE,
            ));
        }

        foreach (LegacyNames::RELATED_TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'checkup_session_id')) {
                DB::statement(sprintf(
                    'ALTER TABLE `%s` CHANGE `checkup_session_id` `%s` BIGINT UNSIGNED NOT NULL',
                    $table,
                    LegacyNames::SESSION_FK,
                ));
            }
        }
    }
};
