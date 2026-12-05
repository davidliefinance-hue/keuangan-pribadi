# Dokumentasi Proyek — Keuangan Pribadi

Dokumen serah-terima lengkap. Ditulis 26 Agustus 2026 agar siapa pun (termasuk asisten AI pada sesi baru) bisa melanjutkan pengembangan tanpa kehilangan konteks: apa yang sudah dibangun, keputusan apa yang sudah diambil beserta alasannya, dan apa yang masih tersisa.

---

## 1. Identitas dan Status Proyek

| Hal | Nilai |
|---|---|
| Nama | Keuangan Pribadi — Financial Check-Up Keluarga |
| Jenis | Aplikasi web SaaS multi-user untuk pencatatan dan analisa keuangan keluarga |
| Lokasi kode | `C:\xampp\htdocs\Keuangan Pribadi` (path mengandung spasi — selalu quote di shell) |
| Status | **Sudah live di server produksi** — setiap perubahan DB wajib menjaga data lama |
| Port | **Hanya 8002** (8000 dan 8001 dipakai aplikasi lain di mesin yang sama) |
| Asal-usul | Replika web dari workbook Excel financial check-up keluarga (15 sheet) milik pemilik proyek |
| Bahasa | Seluruh UI, route, pesan, dan komentar kode berbahasa Indonesia |

### Asal-usul yang perlu dipahami

Aplikasi ini lahir dari sebuah workbook Excel berisi metodologi check-up keuangan keluarga: anggaran vs realisasi per pos, rasio kesehatan, neraca kekayaan, dana pensiun (DPS), dana pendidikan anak (DPA), alokasi aset, dan imbal hasil. Seluruh rumus di aplikasi **meniru semantik Excel secara sengaja** (lihat §7) dan dikunci unit test terhadap nilai kebenaran dari workbook aslinya.

---

## 2. Aturan Wajib — JANGAN DILANGGAR

Aturan ini datang langsung dari pemilik proyek dan berlaku permanen:

1. **DILARANG memakai istilah "O3", "TRK", dan "Pit Stop"** di mana pun — kode, komentar, UI, URL, nama tabel. Alasannya risiko paten/merek dagang. Istilah pengganti yang dipakai: "Check-Up Tahunan" (untuk sesi tahunan) dan "Tujuan Keuangan" (untuk goals). Satu-satunya sisa nama lama ada di `app/Support/LegacyNames.php` — dipakai migrasi rename untuk server lama, dan string-nya sengaja dipecah (`'o3'.'_sessions'`) agar tidak lolos pencarian teks. Setelah semua server selesai bermigrasi, file itu dan migrasi `2026_08_05_100003_rename_legacy_checkup_tables.php` boleh dihapus.
2. **Aplikasi hanya berjalan di port 8002.** Sudah dikonfigurasi di `.claude/launch.json`, `start-aplikasi.bat`, dan `APP_URL`.
3. **Server produksi sudah menyimpan data pengguna nyata.** Migrasi harus idempoten dan tidak destruktif — pola yang sudah dipakai: guard `Schema::hasTable()` di migrasi lama + migrasi rename terpisah.
4. **Stack front-end wajib:** Tailwind via CDN (bukan build pipeline), SweetAlert2, DataTables (jQuery), MySQL. Ini mandat awal pemilik proyek. Jangan ganti ke Breeze/Vite-Tailwind/SPA.
5. **Driver database `mysql`, BUKAN `mariadb`** — server memakai MariaDB 10.4, sedangkan grammar `mariadb` Laravel mengasumsikan ≥10.7. Hindari juga kolom/fungsi JSON native MariaDB dan `RENAME COLUMN` (belum ada di 10.4; pakai `CHANGE`).

---

## 3. Stack Teknologi

| Lapisan | Teknologi | Catatan |
|---|---|---|
| Backend | Laravel 12, PHP 8.2.12 (XAMPP) | `composer.json` |
| Database | MySQL/MariaDB 10.4, skema `keuangan_pribadi`, utf8mb4 | `.env` |
| SDK AI | `anthropic-ai/sdk` v0.40.x (resmi) | satu-satunya dependensi non-Laravel |
| Sesi | Database (`SESSION_DRIVER=database`) | |
| Queue / Cache | Dideklarasi `database` tapi **belum dipakai** kode mana pun | tabel `jobs`/`cache` ada, kosong |
| Email | `MAIL_MAILER=log` — **tidak ada email nyata terkirim** | akibatnya tidak ada reset password mandiri |
| Storage | Disk `local` privat; hanya bukti pembayaran (`bukti-pembayaran/`) | disajikan via route admin, bukan URL publik |
| Front-end | Blade + Tailwind CDN (`cdn.tailwindcss.com?plugins=forms`), jQuery 3.7.1, DataTables 2.3.2, Select2 4.1.0-rc.0, SweetAlert2 11, Chart.js 4 | semua CDN di `resources/views/layouts/app.blade.php` |
| Vite | Hanya untuk `resources/js/app.js` (helper kecil) + auto-refresh dev; `usePolling: true` untuk Windows | `@vite` diguard `file_exists(hot∥manifest)` agar tidak white-screen tanpa build |
| Font | Instrument Sans via fonts.bunny.net | |

---

## 4. Menjalankan Aplikasi

### Development (Windows/XAMPP)

```bash
php artisan serve --port=8002
```

Atau dobel-klik `start-aplikasi.bat` (menyalakan MySQL XAMPP bila perlu, membuka browser, lalu serve di 8002). Untuk Claude Code, konfigurasi dev server ada di `.claude/launch.json` dengan nama `keuangan-pribadi`.

Auto-refresh saat mengedit Blade/route/controller (opsional):

```bash
npm run dev
```

### Setup dari nol

```bash
composer run setup
```

(= composer install → salin `.env` → key:generate → migrate → npm install → npm run build)

**Penting sebelum migrate pertama:** buat database `keuangan_pribadi` (utf8mb4) di MySQL XAMPP dulu, dan pastikan `.env` berisi `DB_CONNECTION=mysql` — default Laravel 12 adalah sqlite.

### Koneksi database (.env yang berlaku sekarang)

```
APP_URL=http://127.0.0.1:8002
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=keuangan_pribadi
DB_USERNAME=root
DB_PASSWORD=            (kosong, default XAMPP)
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=log
```

### Akun bawaan (dari seeder)

| Peran | Email | Kata sandi | Sumber |
|---|---|---|---|
| Admin | `admin@keuangan.test` | `admin12345` | `database/seeders/AdminSeeder.php` |
| Demo user | `demo@keuangan.test` | `password` | `database/seeders/DemoUserSeeder.php` — plus sampel transaksi Jan 2025 – Agu 2026 |

```bash
php artisan db:seed
```

---

## 5. Model Bisnis dan Alur Pengguna

1. **Landing page** (`/`) → daftar dengan **unggah bukti transfer** + kode voucher opsional.
2. Akun berstatus `pending` sampai **admin memverifikasi pembayaran** di `/admin/pembayaran` (lihat bukti → setujui/tolak). Persetujuan mengaktifkan akun dan mengisi `active_until` (+N bulan dari pengaturan).
3. Bila harga langganan di-set 0, mode gratis: registrasi langsung aktif tanpa bukti bayar.
4. Perpanjangan lewat menu **Langganan Saya**; pembayaran ditolak → bisa unggah ulang.
5. Middleware `subscription` (`EnsureSubscriptionActive`) memblokir seluruh modul aplikasi bila status bukan aktif / masa aktif lewat. Admin selalu lolos.
6. Admin punya sidebar terpisah — menu aplikasi (Dashboard s/d Kategori) **disembunyikan** untuk admin sesuai permintaan pemilik proyek.

Status akun: `pending` / `active` / `rejected` / `suspended` (konstanta `User::STATUSES`).

---

## 6. Arsitektur Inti

### 6.1 Tenancy (pemisahan data antar pengguna)

`app/Models/Concerns/BelongsToUser.php` — trait berisi global scope `where user_id = Auth::id()` + auto-isi `user_id` saat create. Terpasang di **semua model domain**. Konsekuensi:

- Query biasa otomatis aman.
- Query dengan `withoutGlobalScopes()` **wajib** menyaring `user_id` manual — pola ini banyak di jalur Telegram dan AI karena di sana tidak ada sesi login.
- Jalur AI menetapkan identitas via `FinancialToolset::runAs()` (Auth::setUser sebelum tool jalan, dipulihkan di `finally`).

Dikunci tes: `tests/Feature/TenancyTest.php`, `tests/Feature/AiAssistantTest.php`.

### 6.2 Lapisan service = seluruh rumus keuangan

**DB hanya menyimpan input.** Semua angka turunan dihitung saat render oleh service:

| Service | Tanggung jawab |
|---|---|
| `FinancialCalculator` | FV/PV/PMT/PV growing annuity **dengan semantik Excel**: rate bulanan = tahunan/12 (bukan effective rate), konvensi tanda Excel |
| `BudgetReportService` | `monthReport($year,$month)` / `yearReport($year)` → income, groups, totals |
| `RatioAnalysisService` | 4 rasio kesehatan (cicilan ≤30%, investasi ≥10%, kebutuhan hidup, menabung) + verdict bahasa Indonesia |
| `FinancialHealthService` | 7 aturan peringatan dashboard (defisit, aktual > anggaran, tidak menabung, dll.) |
| `NeracaService` | Subtotal 3 bucket aset vs kewajiban, kekayaan bersih, health check `(usia × income setahun) / 10` |
| `GoalCalculator` | Nilai masa depan tujuan + PMT cicilan; produk & return per horizon (`PRODUCT_BY_HORIZON`) |
| `DpsCalculator` | Dana pensiun 4 skenario (habis/abadi × dengan/tanpa pengurangan biaya) |
| `DpaCalculator` | Dana pendidikan per anak per jenjang TK–S2; inflasi 8%; **waterfall** alokasi dana existing ke jenjang terdekat dulu |
| `AssetAllocationCalculator` | Ekspektasi vs riil, CAGR |
| `KprCalculator` | Rule sepertiga gaji → plafon pinjaman maksimal |
| `SubscriptionService` | Harga, voucher, approve/reject pembayaran |
| `UserProvisioner` | Penyiapan user baru: salin kategori default + profil keluarga kosong |
| `CheckupSessionFactory` | Buat sesi check-up + prefill baris template neraca/aset |
| `ReceiptOcrService` | OCR nota via OCR.space + heuristik parsing total (utamakan baris TOTAL/JUMLAH, abaikan KEMBALI/TUNAI) |

Data default/seed: `app/Support/DefaultCategories.php` (pohon pos persis Excel), `NeracaTemplate.php`, `AssetTemplate.php`.

Helper global (`app/helpers.php`, di-autoload composer): `rupiah()`, `pct()`, `nama_bulan()`.

### 6.3 Pengaturan runtime = tabel `settings`

Semua konfigurasi yang bisa diubah admin disimpan key-value di tabel `settings` via `Setting::get()/set()` — **bukan** di `.env`. Daftar lengkap kunci yang dipakai:

| Kunci | Fungsi |
|---|---|
| `subscription_price` | Harga langganan (0 = gratis) |
| `subscription_months` | Durasi langganan per pembayaran |
| `subscription_bank_info` | Info rekening ditampilkan ke pendaftar |
| `telegram_bot_token` | Token dari @BotFather |
| `telegram_bot_username` | Untuk tombol "Buka Telegram" |
| `telegram_webhook_secret` | Dibuat otomatis oleh `telegram:webhook set` |
| `telegram_update_offset` | Penanda posisi long polling |
| `ocr_api_key` | OCR.space (opsional) |
| `anthropic_api_key` | Kunci API Claude — milik admin, dipakai semua user |
| `ai_enabled` | Saklar asisten AI |
| `ai_model_chat` | Default `claude-haiku-4-5` |
| `ai_model_analysis` | Default `claude-opus-5` |
| `ai_monthly_quota` | Pertanyaan chat per user per bulan; 0 = tanpa batas; default 30 |
| `ai_auto_monthly` | Saklar analisa bulanan otomatis |

⚠️ Semua kredensial di atas tersimpan **plain text** (belum dienkripsi) — lihat §12 temuan #1.

---

## 7. Skema Database

29 tabel. Yang bermakna bisnis (semua tabel domain ber-`user_id` FK cascade kecuali `settings`/`vouchers`):

### Inti pencatatan
- **`categories`** — pohon pos 2 tingkat: `parent_id`, `name`, `type enum(income,expense,investment,debt)`, `is_group`, `is_system`, `is_active`, `sort_order`. Unique `(user_id,parent_id,name)`. Tipe `debt`/`investment` itulah yang membuat rasio jadi query sederhana.
- **`transactions`** — `category_id` (leaf saja), `date`, `amount DECIMAL(18,2)`, `note`, plus kolom biaya berulang: `recurring_group` (UUID), `recurring_months`, `recurring_index`.
- **`budgets`** — per leaf per bulan: `year`, `month`, `amount`, `frequency enum(monthly,yearly)`. Unique `(user_id,category_id,year,month)`.

### Perencanaan
- **`family_profiles`** (1/user) — nama+umur pasangan, `retirement_age`, `life_expectancy`, income bulanan.
- **`children`** — maks 4 per user (validasi), `birth_date`.
- **`financial_goals`** — `need_type`, `horizon`, `nature`, `amount_today`, `existing_fund`, `target_months`, `expected_return_pct` (auto dari horizon), `product`.

### Check-up tahunan (dulu bernama o3_sessions — SUDAH di-rename)
- **`checkup_sessions`** — unique `(user_id, year)`; kontainer 5 modul di bawah.
- **`neraca_items`** — `side enum(asset,liability)`, `bucket enum(likuid,arus_kas_plus,arus_kas_minus)`, prefill dari template.
- **`asset_allocations`** — `variant enum(sejak_awal,tahun_ini)`, nilai awal/top-up/tahun beli/return/nilai kini.
- **`dps_plans`** (1/sesi) — biaya bulanan, umur-umur, inflasi 6%, return 10%, `cost_reduction_pct` 20%.
- **`dpa_plans`** (per sesi+anak) + **`dpa_levels`** (`level enum(tk,sd,smp,smu,s1,s2)`, uang pangkal, dll.).
- **`investment_returns`** — nama aset, nilai, return setahun, saran jual/beli/tahan.

FK kolom sesi bernama `checkup_session_id` (hasil rename dari nama lama).

### SaaS
- **`users`** — + `is_admin`, `status`, `active_until`, `telegram_chat_id`, `telegram_link_code`.
- **`payments`** — `type enum(registration,renewal)`, `amount_due/discount_amount/amount_final`, `voucher_id`, `proof_path`, `status enum(pending,approved,rejected)`, `admin_note`, `approved_by`.
- **`vouchers`** — `discount_type enum(percent,fixed)`, `discount_value`, `max_uses`, `used_count`, `valid_until`, `is_active`.
- **`settings`** — key-value global.

### Telegram & AI
- **`telegram_drafts`** — state machine percakapan nota per `chat_id`: `step`, `amount`, `trx_type`, `category_id`, `date`, `ocr_text`.
- **`ai_conversations`** — per user per `channel enum(telegram,web)`; `archived_at` untuk /reset.
- **`ai_messages`** — `role`, `content` (JSON blok mentah), `display_text`.
- **`ai_usages`** — `feature enum(chat_telegram,chat_web,analisa_bulanan)`, `model`, 4 kolom token, `cost_usd DECIMAL(12,6)`.
- **`ai_pending_transactions`** — usulan AI: `status enum(pending,approved,rejected)`, `transaction_id` setelah disetujui.

### Bawaan framework (belum dipakai kode)
`jobs`, `job_batches`, `failed_jobs`, `cache`, `cache_locks`, `password_reset_tokens`.

---

## 8. Fitur per Modul

| Modul | Route | File kunci | Catatan perilaku |
|---|---|---|---|
| Landing + registrasi berbayar | `/`, `/register` | `LandingController`, `RegisteredUserController` | Bukti bayar wajib bila harga > 0; voucher dicek real-time via `POST /voucher/cek` |
| Login/logout, ubah sandi | `/login`, `/ubah-kata-sandi` | `AuthenticatedSessionController`, `PasswordController` | Semua field sandi punya ikon mata (toggle show) |
| Dashboard | `/dashboard` | `DashboardController` | Kartu ringkasan, chart anggaran vs aktual, doughnut pengeluaran, tren kekayaan bersih antar sesi, progres tujuan, **panel peringatan** dari `FinancialHealthService` |
| Transaksi | `/transaksi` | `TransactionController` | Filter bulan ATAU rentang tanggal; dropdown kategori Select2 (bisa diketik); **biaya berulang**: pilih 2–12 bulan → total dibagi rata MUNDUR dari tanggal jatuh tempo, pembagian dalam sen (sisa ke cicilan pertama), badge seri di tabel, hapus per seri via `DELETE /transaksi/seri/{uuid}` |
| Anggaran bulanan | `/anggaran/{y}/{m}` | `BudgetController` | Grid bulk upsert; frekuensi `yearly` dibagi 12 ke semua bulan; salin dari bulan lalu |
| Laporan | `/laporan/anggaran-vs-aktual/...`, `/laporan/rasio/...` | `ReportController` | |
| Cetak | `/cetak/anggaran/...`, `/cetak/checkup/{id}` | `PrintController` | Layout print terpisah |
| Kategori/Pos | `/kategori` | `CategoryController` | Tambah/ubah/nonaktifkan; hapus diblokir bila punya riwayat; header grup di DataTables pakai 4 `<td>` terpisah (bukan colspan — pernah bikin bug DataTables) |
| Profil keluarga | `/profil-keluarga` | `FamilyProfileController` | 3 field income di-null-coalesce ke 0 (pernah bug 500) |
| Tujuan keuangan | `/tujuan` | `FinancialGoalController` | Field "Target Imbal Hasil" DIHAPUS atas permintaan pemilik — return otomatis dari horizon |
| Check-Up Tahunan | `/checkup`, `/checkup/{id}/...` | 6 controller + services | Neraca, Alokasi Aset (2 varian), DPS, DPA per anak, Imbal Hasil |
| Kalkulator KPR | `/kalkulator/kpr` | `KprCalculatorController` | Stateless |
| Hubungkan Telegram | `/telegram` | `TelegramLinkController` | Kode 8 karakter sekali pakai |
| Asisten AI (web) | `/asisten` | `AiChatController` | Chat fetch-based, kartu konfirmasi usulan, badge sisa kuota |
| Admin | `/admin/...` | 4 controller di `Admin/` | Pembayaran, pengguna (termasuk reset sandi user), pengaturan (langganan/telegram/AI/voucher), pemakaian AI |

---

## 9. Integrasi Eksternal

### 9.1 Telegram Bot (nota + chat AI)

- **Dua mode transport, pilih salah satu:**
  - Produksi (HTTPS publik): `php artisan telegram:webhook set` — memasang webhook ke `APP_URL/telegram/webhook` dengan secret token yang diverifikasi `hash_equals` di `TelegramWebhookController`.
  - Lokal/dev: `php artisan telegram:poll` — long polling, tidak butuh URL publik.
- Keduanya bermuara ke **`TelegramUpdateHandler::handle()`** — state machine: foto → OCR nominal → koreksi → jenis (tombol) → pos (tombol 2 tingkat) → tanggal → konfirmasi → `Transaction`. Draft di `telegram_drafts`.
- Ketik **angka murni** (regex `^[\d.,\s]+$`) = pencatatan cepat tanpa nota. **Teks bebas lain** = diteruskan ke asisten AI. Perintah: `/start [kode]`, `/status`, `/batal`, `/bantuan`, `/analisa`, `/reset`.
- `TelegramClient` membungkus Bot API; `sendLong()` memecah pesan >3800 karakter di batas paragraf.
- Setup bot: buat via @BotFather → tempel token di Admin → Pengaturan → bagian Telegram. Tutorial lengkap di README.

### 9.2 OCR.space (opsional)

`ReceiptOcrService` — POST multipart ke `api.ocr.space/parse/image`, timeout 40 dtk, try/catch aman (gagal = user ketik manual). Parsing pakai heuristik skor: baris berkata kunci TOTAL/JUMLAH/TAGIHAN menang; baris KEMBALI/TUNAI/DISKON dilewati; rentang wajar 100 – 1 miliar.

### 9.3 Anthropic Claude API (asisten AI)

Dibangun langsung di atas SDK resmi `anthropic-ai/sdk` — **tanpa framework agent eksternal** (keputusan sadar: aplikasi sudah punya transport, identitas, dan tool domain; yang dibutuhkan hanya loop model↔tool ±200 baris; framework umum justru menambah runtime kedua dan attack surface).

Arsitektur (`app/Services/Ai/`):

| Kelas | Peran |
|---|---|
| `AiAssistant` | Loop model↔tool (maks 8 putaran), prompt sistem, riwayat 12 pesan, prompt caching (`cache_control` pada system block), adaptive thinking + `effort` hanya untuk model yang mendukung (Opus/Sonnet — Haiku menolak parameter itu) |
| `FinancialToolset` | 9 tool baca + 1 tool tulis-tertunda. **Keamanan inti:** tidak ada tool yang menerima identitas dari model; `runAs()` menetapkan `Auth::setUser()` server-side sehingga global scope tenancy yang menyaring; identitas dipulihkan di `finally` |
| `AiUsageTracker` | Kuota bulanan (hanya chat; analisa tidak memotong), pencatatan token, biaya USD (cache read 0,1× harga input; cache write 1,25×), `MODELS` (pilihan admin), `monthlyReport()` untuk laporan admin |
| `PendingTransactionResolver` | SATU-SATUNYA jalan usulan AI → `transactions`. Kepemilikan + keabsahan kategori diperiksa ulang saat approve, dalam `DB::transaction()` |

Daftar tool: `ringkasan_bulanan`, `anggaran_vs_aktual`, `daftar_transaksi`, `tren_bulanan`, `neraca_kekayaan`, `tujuan_keuangan`, `rencana_pensiun_pendidikan`, `daftar_kategori`, `catat_transaksi` (→ `ai_pending_transactions`, TIDAK langsung menyimpan; user konfirmasi lewat tombol di web/Telegram).

Keputusan model (dikonfirmasi pemilik): **Haiku 4.5 untuk chat** (volume tinggi, hemat), **Opus 5 untuk analisa bulanan** (sekali sebulan, kualitas maksimal). Kuota default 30 tanya/bulan/user. Satu API key milik admin dipakai bersama. Prompt sistem identik untuk semua user (tanpa data pribadi) agar cache prefix bisa dipakai lintas akun.

Analisa bulanan otomatis: `php artisan ai:analisa-bulanan`, terjadwal tanggal 1 pukul 07.00 WIB (`routes/console.php`, `->timezone('Asia/Jakarta')`), butuh `php artisan schedule:work` hidup di server, hanya untuk user aktif ber-Telegram yang punya transaksi bulan itu. Uji manual: `--user=1` (mengabaikan saklar otomatis).

**Binding SDK yang sudah diverifikasi dari sumber** (versi 0.40.0, penting karena mudah salah tebak):
- Named args camelCase: `maxTokens`, `toolChoice`, `outputConfig`
- `Tool::with(inputSchema: ..., name: ..., description: ...)` — wire jadi `input_schema`
- `ToolResultBlockParam::with(toolUseID: ..., content: ..., isError: ...)` — wire `tool_use_id`
- `TextBlockParam::with(text:)->withCacheControl(CacheControlEphemeral::with())`
- `ThinkingConfigAdaptive::with()` → `{"type":"adaptive"}` (JANGAN `budget_tokens` — ditolak model 5-series)
- `OutputConfig::with(effort: Effort::HIGH)` — enum `Anthropic\Messages\OutputConfig\Effort`
- Blok `thinking`/`redacted_thinking` pada respons WAJIB dikirim balik apa adanya bila giliran itu memanggil tool
- `Usage`: `inputTokens`, `outputTokens`, `cacheReadInputTokens`, `cacheCreationInputTokens`

⚠️ **Panggilan API nyata belum pernah diuji** — butuh API key berbayar. Semua selain itu (pembentukan request, kuota, alur usulan, isolasi) tercakup tes.

---

## 10. Perintah Artisan dan Penjadwalan

| Perintah | Fungsi |
|---|---|
| `telegram:webhook {set∥delete∥info}` | Kelola webhook (produksi HTTPS) |
| `telegram:poll {--once}` | Long polling (dev/lokal) |
| `ai:analisa-bulanan {--user=} {--tahun=} {--bulan=}` | Analisa bulanan ke Telegram |

Penjadwalan (`routes/console.php`): `ai:analisa-bulanan` tiap tanggal 1 jam 07:00 Asia/Jakarta, `withoutOverlapping()`. Perintahnya sendiri berhenti dini bila `ai_auto_monthly` mati — kecuali dipanggil manual dengan `--user`.

---

## 11. Testing

```bash
php artisan test
```

**Status terakhir: 103 tes lulus** (16 file: 6 Unit + 10 Feature). Tes berjalan di SQLite in-memory.

| Area | File | Yang dikunci |
|---|---|---|
| Rumus Excel | `FinancialCalculatorTest`, `DpsCalculatorTest`, `DpaCalculatorTest`, `KprCalculatorTest` | Nilai kebenaran dari workbook, `assertEqualsWithDelta`. Contoh: `PMT(0.10/12, 240, -100jt)` ≈ 965.021,65 |
| Kesehatan | `FinancialHealthServiceTest` | 7 aturan peringatan |
| Tenancy | `TenancyTest` | Data user A tak terlihat user B; 404 lintas akun |
| SaaS | `RegistrationTest`, `SubscriptionTest`, `PasswordChangeTest` | Provisioning, verifikasi pembayaran, mode gratis |
| Transaksi | `BudgetTest`, `RecurringTransactionTest` | Upsert anggaran; pembagian mundur biaya berulang |
| Telegram | `TelegramBotTest` | Link kode, alur nota lengkap, isolasi kategori, OCR parsing, webhook tanpa secret ditolak |
| AI | `AiAssistantTest` (16 tes), `AiPagesRenderTest` | Isolasi tool antar user, identitas tidak bocor setelah `runAs`, usulan tidak langsung tersimpan, approve lintas-user ditolak, approve dobel ditolak, kuota, biaya, halaman render |

Jebakan yang pernah terjadi di tes (jangan diulang):
- Pakai `Tests\TestCase` + `parent::setUp()`, bukan `PHPUnit\Framework\TestCase` (butuh koneksi DB).
- Di SQLite, `Rule::exists()->where('is_group', false)` gagal — pakai `0`, bukan `false`.
- `UserFactory` mendefinisikan `is_admin`/`status`/`active_until` eksplisit.

---

## 12. Deployment ke Server Live

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
```

- `composer install` wajib pada rilis AI (paket `anthropic-ai/sdk` baru).
- Migrasi rename legacy (`2026_08_05_100003`) aman diulang: guard `hasTable`/`hasColumn`, pakai raw SQL `CHANGE`/`RENAME TABLE` (kompatibel MariaDB 10.4). Sudah diverifikasi data selamat (1 sesi + 41 baris neraca).
- Webhook Telegram butuh `APP_URL` https → `php artisan telegram:webhook set` ulang bila domain berubah.
- Scheduler butuh proses `php artisan schedule:work` (atau cron `schedule:run` per menit).

---

## 13. Riwayat Pembangunan (kronologis)

| Fase | Isi | Status |
|---|---|---|
| 0–3 | Scaffold, auth hand-rolled (tanpa Breeze), tenancy, kategori, transaksi, anggaran, laporan inti, cetak | ✅ |
| 4 | Profil keluarga + tujuan + `FinancialCalculator` ber-unit-test | ✅ |
| 5–9 | Sesi tahunan, neraca, alokasi aset + KPR, DPS, DPA, imbal hasil | ✅ |
| 10 | Dashboard + polish | ✅ |
| 11 | Biaya berulang (arah MUNDUR dari jatuh tempo — koreksi pemilik atas implementasi awal yang maju), badge seri, Select2, filter tanggal, hapus field imbal hasil tujuan, panel peringatan + sampel data | ✅ |
| 12 | SaaS: landing, registrasi berbayar + voucher, panel admin, sidebar admin terpisah, reset sandi oleh admin, ikon mata, ubah sandi mandiri | ✅ |
| 12b | Bot Telegram nota + OCR | ✅ |
| 12c | **Pembersihan merek**: seluruh "O3"/"TRK"/"Pit Stop" diganti; tabel di-rename dengan migrasi aman-data | ✅ |
| 13 | **Asisten AI** (Claude): chat web + Telegram, analisa bulanan terjadwal, usulan transaksi berkonfirmasi, kuota, laporan biaya admin | ✅ kode + tes; belum diuji dengan API key nyata |
| — | Laporan DFD lengkap | ✅ `docs/DFD.md` |

Bug bermakna yang pernah diperbaiki (pelajaran untuk perubahan berikutnya):

1. **Rentang tanggal menjatuhkan hari terakhir** — kolom `date` bisa tersimpan berjam; perbandingan `whereBetween` kini memakai `00:00:00`–`23:59:59` (di `FinancialToolset::daftarTransaksi()` dan `TransactionController::index()`). Terapkan pola sama untuk query rentang baru.
2. Arah biaya berulang salah (maju) → dikoreksi jadi mundur `subMonthsNoOverflow($months-1)` dari jatuh tempo.
3. DataTables error karena `colspan` di header grup → 4 sel terpisah.
4. `other_income_monthly` null → 500 → null-coalesce ke 0.

---

## 14. Isu Diketahui dan Pekerjaan Tertunda

Terdokumentasi lebih rinci (dengan bukti baris kode) di **`docs/DFD.md` §7**. Ringkas, urut prioritas:

1. **Timezone aplikasi masih `UTC`** padahal pengguna Indonesia — `now()` bisa meleset satu hari untuk pencatatan lewat tengah malam (bot Telegram "OK = hari ini", filter bulan berjalan, periode kuota). Rencana awal `Asia/Jakarta`. Hati-hati: mengubahnya membuat timestamp lama (tersimpan UTC) ditafsirkan ulang — pertimbangkan dampak tampilan riwayat. Scheduler sudah eksplisit `Asia/Jakarta`, aman.
2. **Kredensial di tabel `settings` plain text** (`anthropic_api_key`, `telegram_bot_token`, `ocr_api_key`, `telegram_webhook_secret`) — enkripsi dengan `Crypt` atau pindah ke `.env`.
3. **`TelegramClient::api()` tanpa try/catch** — kegagalan jaringan di jalur webhook memicu 500 → Telegram kirim ulang update → risiko transaksi ganda. Jalur polling sudah aman. Ikuti pola `ReceiptOcrService` (catch → null).
4. **Webhook tanpa throttle** — tambah `->middleware('throttle:120,1')`.
5. **Semua panggilan eksternal sinkron dalam request** — infrastruktur queue sudah ada (`QUEUE_CONNECTION=database`, tabel `jobs`) tinggal dipakai; kandidat pertama: pemrosesan webhook Telegram.
6. **`ai_pending_transactions` tidak pernah dibersihkan** — usulan pending lama tetap bisa disetujui kapan pun; beri kedaluwarsa (mis. 24 jam).
7. **Tidak ada reset password mandiri & tidak ada notifikasi email** — `MAIL_MAILER=log`; admin mereset manual. Bila mailer dikonfigurasi, aktifkan alur bawaan Laravel (tabel `password_reset_tokens` sudah ada).
8. **`telegram_drafts.ocr_text` ditulis tapi tak pernah dibaca** — hapus atau manfaatkan.
9. **Uji nyata asisten AI dengan API key** — belum pernah dilakukan.

---

## 15. Dokumen dan File Rujukan

| File | Isi |
|---|---|
| `README.md` | Tutorial pemakaian: setup, bot Telegram (A–D), asisten AI (A–D), update server live |
| `docs/DFD.md` | Data Flow Diagram lengkap: konteks, level 1 per domain, level 2 (AI, pembayaran, nota), kamus 39 aliran, 11 temuan |
| `docs/DOKUMENTASI.md` | Dokumen ini |
| `CLAUDE.md` | Ringkasan aturan untuk sesi Claude Code baru — menunjuk ke sini |
| `.claude/launch.json` | Dev server port 8002 untuk Claude Code |
| `start-aplikasi.bat` | Peluncur satu-klik untuk pemilik |
