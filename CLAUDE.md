# Keuangan Pribadi — Panduan untuk Claude Code

Aplikasi Laravel 12 SaaS pencatatan & analisa keuangan keluarga (replika metodologi check-up keuangan dari Excel). **Sudah live di server produksi.**

**Baca `docs/DOKUMENTASI.md` sebelum mengerjakan apa pun yang tidak trivial** — di sana ada arsitektur lengkap, skema DB, riwayat keputusan, dan daftar pekerjaan tertunda. Peta aliran data ada di `docs/DFD.md`.

## Aturan keras (dari pemilik proyek — tidak bisa dinegosiasi)

1. **DILARANG memakai istilah "O3", "TRK", atau "Pit Stop"** di kode/UI/komentar/DB — risiko merek dagang. Pengganti: "Check-Up Tahunan", "Tujuan Keuangan". Sisa nama lama hanya di `app/Support/LegacyNames.php` (untuk migrasi rename server lama).
2. **Port hanya 8002** (`php artisan serve --port=8002`; 8000/8001 dipakai aplikasi lain).
3. **Data produksi wajib selamat** — migrasi harus idempoten & non-destruktif.
4. **Stack wajib:** Tailwind CDN (bukan build), SweetAlert2, DataTables jQuery, MySQL. Jangan pindah ke Breeze/SPA.
5. **Driver DB `mysql`, BUKAN `mariadb`** (server MariaDB 10.4; grammar mariadb butuh ≥10.7; tidak ada `RENAME COLUMN` — pakai `CHANGE`).
6. Bahasa UI/route/pesan/komentar: Indonesia.

## Fakta cepat

- Tenancy: trait `App\Models\Concerns\BelongsToUser` (global scope `user_id`). Query `withoutGlobalScopes()` WAJIB filter `user_id` manual — terutama jalur Telegram/AI yang tanpa sesi login.
- Semua rumus keuangan di `app/Services/*` dengan **semantik Excel** (rate bulanan = tahunan/12), dikunci unit test bernilai-Excel. DB hanya menyimpan input.
- Konfigurasi runtime (harga, token bot, API key Anthropic, kuota AI) di tabel `settings` via `Setting::get()/set()`, bukan `.env`.
- Asisten AI: SDK resmi `anthropic-ai/sdk`; loop tool di `App\Services\Ai\AiAssistant`; model tidak pernah memegang identitas user (`FinancialToolset::runAs()`); AI tidak menulis transaksi langsung — hanya usulan yang butuh konfirmasi user (`PendingTransactionResolver`).
- Biaya berulang transaksi: dibagi rata N bulan **MUNDUR** dari tanggal jatuh tempo (bukan maju).
- Query rentang tanggal: kolom `date` bisa berjam — pakai `00:00:00`–`23:59:59`, jangan bandingkan string tanggal telanjang.
- Tes: `php artisan test` (SQLite in-memory; terakhir 103 lulus). Di SQLite pakai `->where('is_group', 0)` bukan `false`.
- Akun dev: admin `admin@keuangan.test`/`admin12345`, demo `demo@keuangan.test`/`password` (dari seeder).
- Timezone app masih `UTC` — isu diketahui #1 di `docs/DOKUMENTASI.md` §14; jangan "perbaiki" tanpa membaca dampaknya ke data lama.
