# Keuangan Pribadi — Financial Check-Up Keluarga

Aplikasi check-up keuangan keluarga berbasis **Laravel 12** — pencatatan transaksi, anggaran, neraca, dana pensiun, dan dana pendidikan anak dalam satu tempat. Multi-user dengan data yang terisolasi penuh per akun, siap dijalankan sebagai **layanan berlangganan**: landing page publik, pendaftaran dengan bukti pembayaran + voucher diskon, dan panel admin.

Untuk deploy di Vercel, ikuti [panduan konfigurasi Vercel](docs/VERCEL.md).
Untuk menghubungkan kalkulator KPR dan ringkasan keuangan ke ChatGPT, ikuti [panduan MCP](docs/MCP-CHATGPT.md).

## Mode Berlangganan (SaaS)

- **Landing page** (`/`) — halaman depan publik dengan fitur & harga; tombol Masuk / Daftar.
- **Pendaftaran berbayar** — calon user melihat harga langganan, bisa memasukkan **kode voucher** (dicek live, diskon persen/nominal), lalu **mengunggah bukti transfer**. Akun berstatus *menunggu verifikasi* sampai admin menyetujui; user tetap bisa login untuk memantau status di halaman **/langganan** (termasuk kirim ulang bila ditolak dan perpanjangan saat masa aktif habis — sisa masa aktif ikut dihitung).
- **Panel admin** (`/admin`) — verifikasi pembayaran (lihat bukti, setujui/tolak dengan alasan), manajemen pengguna (status, masa aktif, jadikan admin), pengaturan harga & durasi langganan, info rekening, serta CRUD voucher.
- **Mode gratis** — set harga langganan 0 di pengaturan admin: pendaftar langsung aktif tanpa bukti pembayaran.

Akun admin awal dari seeder: `admin@keuangan.test` / `admin12345` — **segera ganti kata sandinya**. Voucher contoh: `HEMAT50` (50%), `POTONGAN25RB` (Rp 25.000). Jalankan:

```bash
php artisan db:seed --class=AdminSeeder
```

## Fitur

| Modul | Keterangan |
|---|---|
| Transaksi harian | Ledger pemasukan/pengeluaran/investasi per pos, filter bulan & rentang tanggal, biaya berulang, DataTables |
| Anggaran bulanan | Grid anggaran per pos (bulanan/tahunan) + salin dari bulan lalu |
| Laporan | Anggaran vs aktual per pos + analisa rasio (cicilan ≤30%, investasi ≥10%, dll.) |
| Profil keluarga | Suami/istri, income, maks. 4 anak |
| Tujuan keuangan | NEED/WANT × jangka × produktif/konsumtif, nilai masa depan + cicilan bulanan otomatis |
| Check-Up Tahunan | Kontainer snapshot per tahun untuk 5 modul di bawah |
| Neraca | Aset 3 bucket vs kewajiban, kekayaan bersih + health check `usia × income ÷ 10` |
| Alokasi aset | 2 varian (sejak awal & tahun ini), teori vs riil, CAGR |
| Dana Pensiun (DPS) | 4 skenario: dana habis / abadi × dengan / tanpa pengurangan biaya |
| Dana Pendidikan (DPA) | Per anak, per jenjang TK–S2, rekomendasi produk per horizon, alokasi waterfall |
| Imbal hasil | ROI portofolio vs target 10%, strategi Jual/Beli/Tahan |
| Kalkulator KPR | Rule sepertiga gaji + DP persentase → plafon pinjaman maksimal |
| Cetak | Print-friendly anggaran bulanan + laporan check-up lengkap |
| Asisten AI | Tanya-jawab keuangan lewat web & Telegram, analisa bulanan otomatis, usulan pencatatan transaksi |

## Asisten AI

Setiap pengguna bisa bertanya soal keuangannya sendiri dengan bahasa biasa — lewat halaman **Asisten AI** di web maupun lewat chat Telegram. Asisten membaca data pengguna melalui *tool* internal (ringkasan bulanan, anggaran vs aktual, daftar transaksi, tren, neraca, tujuan, rencana pensiun & pendidikan), jadi jawabannya memakai angka yang sebenarnya, bukan karangan.

Contoh pertanyaan: *"Bulan ini boros di mana?"*, *"Pengeluaran makanan bulan lalu berapa?"*, *"Apakah cicilan saya masih aman?"*, *"Catat belanja bulanan 350rb kemarin"*.

### A. Mengambil API key (admin, sekali saja)

1. Buka **console.anthropic.com** → daftar / login.
2. Masuk ke **Billing** dan isi saldo (bayar sesuai pemakaian, bukan langganan bulanan). Tanpa saldo, semua permintaan ditolak.
3. Buka **API Keys** → **Create Key** → beri nama, mis. `keuangan-pribadi-produksi`.
4. Salin key-nya (bentuknya `sk-ant-api03-…`). **Key hanya ditampilkan sekali** — kalau hilang, buat key baru.
5. Login sebagai admin → **Pengaturan Langganan** → bagian **Asisten AI** → tempel key → **Simpan Pengaturan AI**.

Satu key dipakai bersama seluruh pengguna, jadi biayanya ditanggung pengelola. Karena itu ada kuota.

### B. Mengatur model dan kuota

Pada bagian **Asisten AI** di halaman pengaturan:

| Pengaturan | Anjuran | Alasan |
|---|---|---|
| Model untuk chat | `claude-haiku-4-5` | Tanya-jawab harian jumlahnya banyak — pakai yang paling hemat |
| Model analisa bulanan | `claude-opus-5` | Hanya sekali sebulan per pengguna, jadi pilih yang paling cermat |
| Kuota per pengguna | 30 pertanyaan/bulan | Isi `0` untuk tanpa batas |
| Analisa bulanan otomatis | aktifkan bila mau | Terkirim tiap tanggal 1 pukul 07.00 WIB |

Kuota hanya menghitung **chat**; analisa bulanan tidak memotong jatah pengguna. Kuota berulang otomatis tiap awal bulan.

Biaya nyata per pengguna bisa dipantau di menu admin **Pemakaian AI** — lengkap dengan jumlah token dan biaya dalam USD, per pengguna dan per fitur.

### C. Mengaktifkan analisa bulanan otomatis

Analisa dikirim lewat Telegram, jadi pengguna harus sudah menghubungkan akunnya (lihat bagian bot di bawah). Penjadwal Laravel perlu satu proses hidup di server:

```bash
php artisan schedule:work
```

Untuk mengujinya tanpa menunggu tanggal 1 (`--user` memaksa kirim walau saklar otomatis masih mati):

```bash
php artisan ai:analisa-bulanan --user=1
```

Pengguna yang tidak punya transaksi pada bulan tersebut otomatis dilewati.

### D. Pencatatan transaksi lewat asisten

Bila pengguna menulis *"catat bensin 200rb kemarin"*, asisten **tidak langsung menyimpan**. Ia mengajukan usulan, lalu tombol **Simpan / Batal** muncul — baik di web maupun di Telegram. Transaksi baru masuk ke buku setelah pengguna menekan Simpan.

### Keamanan data antar pengguna

Tidak ada satu pun tool yang menerima identitas pengguna dari model. Pemilik data ditetapkan di sisi server sebelum tool dijalankan (`FinancialToolset::runAs()`), sehingga global scope tenancy yang menentukan baris mana yang terbaca. Model tidak punya cara untuk menjangkau data akun lain — perilaku ini dikunci oleh tes di `tests/Feature/AiAssistantTest.php`.

Prompt sistem sengaja dibuat identik untuk semua pengguna (tanpa nama atau angka pribadi) supaya cache prefix bisa dipakai bersama dan biaya turun; data pribadi hanya masuk lewat hasil tool.

### Perintah bot yang berkaitan

| Perintah | Fungsi |
|---|---|
| `/analisa` | Minta analisa kondisi bulan berjalan |
| `/reset` | Mulai obrolan baru (lupakan konteks sebelumnya) |
| teks bebas | Diteruskan ke asisten |
| angka saja (mis. `125000`) | Tetap masuk alur pencatatan cepat, bukan ke asisten |

## Catat Nota via Telegram (Bot)

Pengguna aktif dapat memfoto nota, mengirimnya ke bot Telegram, lalu memilih jenis transaksi & pos-nya lewat tombol — transaksi langsung masuk ke akunnya sesuai pos dan tanggal.

### A. Membuat bot (admin, sekali saja)

1. Buka Telegram, cari **@BotFather**, kirim `/newbot`.
2. Isi nama bot (bebas, mis. `Keuangan Pribadi`) lalu username bot (wajib diakhiri `bot`, mis. `keuanganpribadi_bot`).
3. BotFather membalas **token** seperti `1234567890:AAExxxxxxxxxxxxxxxxxxxxxxxxxxxxxx` — salin.
4. *(Opsional, agar total nota terbaca otomatis)* daftar gratis di **ocr.space/ocrapi**, salin API key-nya.
5. Login sebagai admin → **Pengaturan Langganan** → bagian **Bot Telegram & OCR Nota** → tempel token, username bot (tanpa `@`), dan API key OCR → **Simpan**.

### B. Mengaktifkan penerimaan pesan di server

Server live dengan HTTPS (**disarankan**) — jalankan sekali di server:

```bash
php artisan telegram:webhook set
```

Pastikan `APP_URL` di `.env` sudah berisi `https://domain-anda.com`. Cek status kapan saja:

```bash
php artisan telegram:webhook info
```

Bila server belum ber-HTTPS publik (mis. XAMPP lokal), pakai mode polling — proses ini harus terus berjalan:

```bash
php artisan telegram:poll
```

*(Beralih dari polling ke webhook atau sebaliknya: `php artisan telegram:webhook delete` untuk melepas webhook.)*

### C. Menghubungkan akun (setiap pengguna)

1. Login ke aplikasi → menu **Hubungkan Telegram**.
2. Klik **Buat Kode Hubung** → muncul kode 8 karakter.
3. Klik tombol **Buka Telegram & Hubungkan Otomatis**, atau buka bot manual lalu kirim kode tersebut sebagai pesan.
4. Bot membalas “✅ Terhubung” — selesai.

### D. Mencatat nota

1. 📸 Foto nota, kirim ke bot.
2. 💡 Bot membaca totalnya → balas **OK** bila benar, atau ketik nominal yang benar. *(Tanpa nota pun bisa: ketik nominalnya saja, mis. `125000`.)*
3. 📥📤 Pilih **Pemasukan** atau **Pengeluaran**.
4. 🗂 Pilih **pos** lalu **kategori** (daftar pos sama persis dengan aplikasi).
5. 📅 Balas **OK** untuk hari ini, atau ketik tanggal `DD-MM-YYYY`.
6. ✅ Tekan **Simpan** → transaksi muncul di menu Transaksi.

Perintah bot: `/status` cek koneksi · `/batal` batalkan input · `/bantuan` panduan.

> Keamanan: bot hanya melayani chat yang sudah terhubung ke akun berlangganan aktif, dan kategori yang bisa dipilih hanya milik akun tersebut. Endpoint webhook diverifikasi dengan secret token dari Telegram.

## Teknologi

- Laravel 12 (PHP ≥ 8.2), MySQL/MariaDB (XAMPP)
- Tailwind CSS, jQuery + DataTables, SweetAlert2, Chart.js — semua via CDN
- Vite hanya untuk helper JS + auto-refresh saat development

## Setup

```bash
composer install
copy .env.example .env        # lalu sesuaikan DB_* (lihat bawah)
php artisan key:generate
```

Buat database lalu atur `.env`:

```ini
DB_CONNECTION=mysql
DB_DATABASE=keuangan_pribadi
DB_USERNAME=root
DB_PASSWORD=
APP_LOCALE=id
APP_TIMEZONE=Asia/Jakarta
```

> Gunakan driver `mysql` (bukan `mariadb`) karena XAMPP menyertakan MariaDB 10.4.

```bash
php artisan migrate
npm install
npm run build
php artisan serve             # http://127.0.0.1:8000
```

### Auto-refresh saat development

Jalankan di terminal kedua:

```bash
npm run dev
```

Halaman otomatis reload saat file Blade/route/controller berubah (polling diaktifkan untuk Windows).

### Data demo (opsional)

```bash
php artisan db:seed --class=DemoUserSeeder
```

Login: `demo@keuangan.test` / `password` — sudah berisi 3 bulan transaksi, anggaran, dan satu Check-Up Tahunan lengkap.

## Testing

```bash
php artisan test
```

Kalkulator finansial (FV/PV/PMT, DPS, DPA) dikunci unit test terhadap nilai yang diverifikasi dari Excel; feature test mencakup registrasi, isolasi data antar user (tenancy), dan anggaran.

## Memperbarui server yang sudah live

Rilis ini menambah asisten AI (4 tabel baru) dan mengganti penamaan modul check-up (route `/checkup`, tabel `checkup_sessions`). Di server:

```bash
composer install --no-dev --optimize-autoloader
```

```bash
php artisan migrate --force
```

Migrasi `2026_08_05_100003_rename_legacy_checkup_tables` mengganti nama tabel & kolom lama **tanpa menghapus data**, dan otomatis dilewati pada instalasi baru. Setelah semua server selesai bermigrasi, file migrasi tersebut beserta `App\Support\LegacyNames` boleh dihapus. Jangan lupa bersihkan cache:

```bash
php artisan optimize:clear
```

## Catatan arsitektur

- **Tenancy**: trait `App\Models\Concerns\BelongsToUser` memasang global scope `user_id` + pengisian otomatis di semua model domain.
- **Rumus keuangan**: semua di `App\Services\*` (`FinancialCalculator` meniru semantik Excel — rate bulanan = tahunan/12, konvensi tanda Excel). DB hanya menyimpan input; angka turunan dihitung saat render.
- **Kategori default** (`App\Support\DefaultCategories`) dan **template Neraca/Aset** (`NeracaTemplate`, `AssetTemplate`) berisi struktur pos keuangan keluarga standar.
- **Asisten AI** (`App\Services\Ai\*`): `FinancialToolset` membungkus service domain menjadi tool untuk model dan mengikat identitas pemilik di sisi server; `AiAssistant` menjalankan loop model ↔ tool memakai SDK resmi `anthropic-ai/sdk`; `AiUsageTracker` mencatat token, menghitung biaya, dan menegakkan kuota; `PendingTransactionResolver` adalah satu-satunya jalan usulan AI menjadi transaksi nyata.
