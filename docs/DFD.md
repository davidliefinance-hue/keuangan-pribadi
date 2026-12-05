# Data Flow Diagram — Aplikasi Keuangan Pribadi

Dokumen ini memetakan aliran data aplikasi berdasarkan pembacaan kode, bukan berdasarkan asumsi. Setiap proses dan integrasi mencantumkan berkas sumbernya agar bisa ditelusuri ulang.

---

## 1. Ringkasan

| Aspek | Jumlah |
|---|---|
| External entity | 7 |
| Proses utama (Level 1) | 12 |
| Data store logis | 16 (mencakup 23 tabel terpakai) |
| Tabel database seluruhnya | 29 (6 di antaranya tidak terpakai — lihat Temuan) |
| Integrasi keluar ke pihak ketiga | 3 |
| Integrasi masuk | 2 (webhook + penjadwal) |

### Teknologi terdeteksi

| Lapisan | Teknologi | Bukti |
|---|---|---|
| Framework | Laravel 12 (PHP 8.2) | `composer.json`, `bootstrap/app.php` |
| Basis data | MySQL / MariaDB, skema `keuangan_pribadi` | `.env` → `DB_CONNECTION=mysql` |
| Sesi login | Tabel database | `.env` → `SESSION_DRIVER=database` |
| Antrean (queue) | Dideklarasi `database`, **tidak dipakai** | `.env` → `QUEUE_CONNECTION=database`; tidak ada `dispatch()` di `app/` |
| Cache | Dideklarasi `database`, **tidak dipakai** | `.env` → `CACHE_STORE=database`; tidak ada `Cache::` di `app/` |
| Penyimpanan berkas | Disk `local` (privat) | `.env` → `FILESYSTEM_DISK=local`; `SubscriptionController.php:76` |
| Email | Driver `log`, **tidak ada pengiriman nyata** | `.env` → `MAIL_MAILER=log` |
| Antarmuka | Blade + Tailwind CDN, DataTables, SweetAlert2, Chart.js, Select2 | `resources/views/layouts/app.blade.php` |
| Integrasi keluar | Telegram Bot API, OCR.space, Anthropic Claude API | `TelegramClient.php:28`, `ReceiptOcrService.php:29`, `AiAssistant.php:268` |

### Cakupan analisa

Repositori ini berisi **satu aplikasi** (bukan monorepo). Analisa dilakukan atas:

- `routes/web.php` — seluruh endpoint HTTP
- `routes/console.php` — penjadwalan tugas
- `bootstrap/app.php` — middleware dan pengecualian CSRF
- `app/Http/Controllers/` — 28 controller
- `app/Services/` — 20 service, termasuk `Ai/` dan `Telegram/`
- `app/Models/` — 22 model + trait tenancy `Concerns/BelongsToUser.php`
- `app/Console/Commands/` — 3 perintah artisan
- `database/migrations/` — 21 berkas migrasi
- `.env` — driver basis data, sesi, antrean, penyimpanan berkas

---

## 2. Diagram Konteks (Level 0)

```mermaid
flowchart TB
    CP["Calon Pengguna"]
    PG["Pengguna Berlangganan"]
    AD["Admin"]
    SCH["Penjadwal Server"]
    TG["Telegram Bot API"]
    OCR["Layanan OCR.space"]
    ANT["Anthropic Claude API"]

    SYS("Sistem Keuangan Pribadi")

    CP -->|data pendaftaran dan bukti pembayaran| SYS
    SYS -->|status pendaftaran dan rincian harga| CP

    PG -->|transaksi harian, anggaran, data perencanaan| SYS
    SYS -->|dashboard, laporan, peringatan keuangan| PG

    AD -->|keputusan verifikasi, pengaturan, voucher| SYS
    SYS -->|antrean pembayaran, daftar pengguna, laporan biaya AI| AD

    SCH -->|pemicu analisa bulanan| SYS

    TG -->|foto nota, pesan chat, penekanan tombol| SYS
    SYS -->|pertanyaan konfirmasi, notifikasi, analisa bulanan| TG

    SYS -->|berkas foto nota| OCR
    OCR -->|teks nota dan nominal terbaca| SYS

    SYS -->|pertanyaan pengguna dan data keuangan hasil tool| ANT
    ANT -->|jawaban, permintaan tool, pemakaian token| SYS
```

### Penjelasan external entity

| Entity | Peran | Titik masuk / keluar |
|---|---|---|
| **Calon Pengguna** | Publik, belum punya akun | `GET /`, `GET /register`, `POST /register`, `POST /voucher/cek` |
| **Pengguna Berlangganan** | Pemilik data keuangan | Seluruh route bermiddleware `auth` + `subscription` |
| **Admin** | Pengelola layanan | Route berprefiks `/admin` dengan middleware `admin` |
| **Penjadwal Server** | Pemicu otomatis tanpa manusia | `Schedule::command('ai:analisa-bulanan')` di `routes/console.php` |
| **Telegram Bot API** | Kanal chat dua arah | Masuk: `POST /telegram/webhook` atau `telegram:poll`. Keluar: `TelegramClient::send()` |
| **Layanan OCR.space** | Pembaca nominal dari foto nota | `ReceiptOcrService.php:29` → `https://api.ocr.space/parse/image` |
| **Anthropic Claude API** | Mesin asisten AI | `AiAssistant.php:268` via paket `anthropic-ai/sdk` |

---

## 3. DFD Level 1

### 3.1 Peta keseluruhan

Dua belas proses dikelompokkan menjadi lima domain. Diagram ini menampilkan alur antar-domain; rincian data store per domain ada di sub-bagian berikutnya.

```mermaid
flowchart TB
    CP["Calon Pengguna"]
    PG["Pengguna Berlangganan"]
    AD["Admin"]
    SCH["Penjadwal Server"]
    TG["Telegram Bot API"]
    OCR["Layanan OCR.space"]
    ANT["Anthropic Claude API"]

    subgraph A["Domain A - Akses dan Langganan"]
        P1("P1 Pendaftaran dan Autentikasi")
        P2("P2 Langganan dan Verifikasi Pembayaran")
    end

    subgraph B["Domain B - Pencatatan Keuangan"]
        P3("P3 Pengelolaan Pos Keuangan")
        P4("P4 Pencatatan Transaksi Harian")
        P5("P5 Penyusunan Anggaran Bulanan")
    end

    subgraph C["Domain C - Analisa dan Perencanaan"]
        P6("P6 Pelaporan dan Analisa Keuangan")
        P7("P7 Perencanaan Keuangan Keluarga")
        P8("P8 Check-Up Tahunan")
    end

    subgraph D["Domain D - Kanal Otomatis"]
        P9("P9 Pencatatan Nota via Telegram")
        P10("P10 Asisten AI")
        P11("P11 Analisa Bulanan Terjadwal")
    end

    subgraph E["Domain E - Administrasi"]
        P12("P12 Administrasi Sistem")
    end

    DA[("D1 Akun Pengguna")]
    DB[("D4 Transaksi")]
    DC[("D3 Pos Keuangan")]
    DD[("D11 Pengaturan Sistem")]

    CP -->|data pendaftaran| P1
    CP -->|kode voucher| P2
    P1 -->|akun baru| DA
    P1 -->|permintaan pos standar| P3
    P2 -->|status langganan| DA
    P2 -->|bukti pembayaran| AD
    AD -->|keputusan verifikasi| P2

    PG -->|data transaksi| P4
    PG -->|nilai anggaran| P5
    PG -->|perubahan pos| P3
    P3 -->|daftar pos| DC
    P4 -->|catatan transaksi| DB
    P5 -->|target anggaran| P6
    DB -->|realisasi| P6
    DC -->|struktur pos| P6

    P6 -->|ringkasan, rasio, peringatan| PG
    PG -->|profil dan tujuan| P7
    PG -->|data neraca dan rencana| P8
    P7 -->|kebutuhan dana| P6
    P8 -->|kekayaan bersih| P6

    TG -->|foto nota dan pesan| P9
    P9 -->|berkas nota| OCR
    OCR -->|nominal terbaca| P9
    P9 -->|transaksi terkonfirmasi| DB
    P9 -->|pesan bukan perintah| P10

    PG -->|pertanyaan keuangan| P10
    P10 -->|permintaan data| P6
    P10 -->|prompt dan hasil tool| ANT
    ANT -->|jawaban dan pemakaian token| P10
    P10 -->|usulan disetujui| DB
    P10 -->|balasan| PG
    P10 -->|balasan| TG

    SCH -->|pemicu awal bulan| P11
    P11 -->|permintaan analisa| P10
    P11 -->|laporan bulanan| TG

    AD -->|pengaturan layanan| P12
    P12 -->|kunci API dan kuota| DD
    DD -->|konfigurasi| P9
    DD -->|konfigurasi| P10
    P12 -->|status akun dan kata sandi| DA
```

### 3.2 Domain A — Akses dan Langganan

```mermaid
flowchart TB
    CP["Calon Pengguna"]
    PG["Pengguna Berlangganan"]
    AD["Admin"]

    P1("P1 Pendaftaran dan Autentikasi")
    P2("P2 Langganan dan Verifikasi Pembayaran")
    P3("P3 Pengelolaan Pos Keuangan")

    D1[("D1 Akun Pengguna")]
    D2[("D2 Sesi Login")]
    D9[("D9 Pembayaran")]
    D10[("D10 Voucher")]
    D11[("D11 Pengaturan Sistem")]
    D16[("D16 Berkas Bukti Bayar")]

    CP -->|nama, email, kata sandi| P1
    CP -->|berkas bukti transfer| P2
    CP -->|kode voucher| P2

    P1 -->|akun berstatus menunggu atau aktif| D1
    P1 -->|penanda sesi| D2
    P1 -->|permintaan penyiapan awal| P3
    D1 -->|kredensial tersimpan| P1
    P1 -->|hasil login dan pesan status| CP

    P2 -->|harga dan durasi berlaku| D11
    D11 -->|harga dan info rekening| P2
    P2 -->|pemeriksaan keabsahan kode| D10
    D10 -->|nilai diskon| P2
    P2 -->|catatan tagihan dan diskon| D9
    P2 -->|berkas bukti| D16
    P2 -->|rincian harga akhir| CP

    PG -->|bukti perpanjangan| P2
    P2 -->|riwayat pembayaran| PG

    AD -->|persetujuan atau penolakan| P2
    D9 -->|antrean menunggu verifikasi| P2
    D16 -->|berkas bukti untuk diperiksa| AD
    P2 -->|masa aktif diperpanjang| D1
    P2 -->|penambahan hitungan pemakaian| D10
```

**Catatan alur:** persetujuan pembayaran menjalankan tiga penulisan dalam satu transaksi basis data — status pembayaran, masa aktif akun, dan hitungan pemakaian voucher (`SubscriptionService::approve()`). Masa aktif baru dihitung dari sisa masa aktif bila belum kedaluwarsa, bukan selalu dari hari ini.

### 3.3 Domain B — Pencatatan Keuangan

```mermaid
flowchart TB
    PG["Pengguna Berlangganan"]

    P3("P3 Pengelolaan Pos Keuangan")
    P4("P4 Pencatatan Transaksi Harian")
    P5("P5 Penyusunan Anggaran Bulanan")

    D3[("D3 Pos Keuangan")]
    D4[("D4 Transaksi")]
    D5[("D5 Anggaran")]

    PG -->|pos baru, ubah nama, nonaktifkan| P3
    P3 -->|struktur pos dua tingkat| D3
    D3 -->|daftar pos aktif| P3
    P3 -->|tabel pos| PG

    PG -->|tanggal, nominal, pos, catatan| P4
    PG -->|jumlah bulan biaya berulang| P4
    D3 -->|pilihan pos| P4
    P4 -->|satu atau banyak baris transaksi| D4
    D4 -->|riwayat transaksi terfilter| P4
    P4 -->|tabel transaksi dan total| PG

    PG -->|nilai anggaran per pos| P5
    PG -->|permintaan salin bulan lalu| P5
    D3 -->|daftar pos| P5
    D5 -->|anggaran bulan sebelumnya| P5
    P5 -->|anggaran bulanan atau tahunan| D5
    P5 -->|grid anggaran| PG
```

**Catatan alur:** biaya berulang tidak disimpan sebagai satu baris, melainkan dipecah menjadi N transaksi bulanan yang ditarik **mundur** dari tanggal jatuh tempo, diikat oleh satu `recurring_group` (UUID). Pembagian dilakukan dalam satuan sen agar jumlah seluruh cicilan persis sama dengan total asli (`TransactionController.php:107-127`).

### 3.4 Domain C — Analisa dan Perencanaan

```mermaid
flowchart TB
    PG["Pengguna Berlangganan"]

    P6("P6 Pelaporan dan Analisa Keuangan")
    P7("P7 Perencanaan Keuangan Keluarga")
    P8("P8 Check-Up Tahunan")

    D3[("D3 Pos Keuangan")]
    D4[("D4 Transaksi")]
    D5[("D5 Anggaran")]
    D6[("D6 Profil Keluarga")]
    D7[("D7 Tujuan Keuangan")]
    D8[("D8 Arsip Check-Up")]

    D3 -->|struktur pos| P6
    D4 -->|realisasi bulan berjalan| P6
    D5 -->|target anggaran| P6
    D8 -->|kekayaan bersih antar tahun| P6
    D7 -->|progres tujuan| P6
    P6 -->|kartu ringkasan dan grafik| PG
    P6 -->|selisih anggaran dan aktual| PG
    P6 -->|empat rasio kesehatan| PG
    P6 -->|daftar peringatan kestabilan| PG
    P6 -->|halaman siap cetak| PG

    PG -->|usia, penghasilan, data anak| P7
    P7 -->|profil dan daftar anak| D6
    D6 -->|profil tersimpan| P7
    PG -->|target dana dan jangka waktu| P7
    P7 -->|tujuan beserta cicilan bulanan| D7
    PG -->|gaji dan uang muka| P7
    P7 -->|plafon KPR maksimal| PG

    PG -->|tahun check-up baru| P8
    P8 -->|sesi beserta baris template| D8
    D6 -->|usia dan penghasilan untuk prefill| P8
    PG -->|nilai aset dan kewajiban| P8
    PG -->|rencana pensiun dan pendidikan| P8
    PG -->|imbal hasil portofolio| P8
    P8 -->|neraca, alokasi aset, DPS, DPA, ROI| D8
    D8 -->|angka tersimpan| P8
    P8 -->|hasil hitung empat skenario pensiun| PG
    P8 -->|kebutuhan dana pendidikan per jenjang| PG
```

**Catatan alur:** basis data hanya menyimpan **masukan**; seluruh angka turunan (nilai masa depan, cicilan, rasio, CAGR) dihitung ulang saat halaman dirender oleh service di `app/Services/`. Tidak ada nilai hasil kalkulasi yang dipersistensikan.

### 3.5 Domain D — Kanal Otomatis (Telegram dan AI)

```mermaid
flowchart TB
    PG["Pengguna Berlangganan"]
    TG["Telegram Bot API"]
    OCR["Layanan OCR.space"]
    ANT["Anthropic Claude API"]
    SCH["Penjadwal Server"]

    P9("P9 Pencatatan Nota via Telegram")
    P10("P10 Asisten AI")
    P11("P11 Analisa Bulanan Terjadwal")

    D1[("D1 Akun Pengguna")]
    D3[("D3 Pos Keuangan")]
    D4[("D4 Transaksi")]
    D11[("D11 Pengaturan Sistem")]
    D12[("D12 Draf Nota Telegram")]
    D13[("D13 Riwayat Percakapan AI")]
    D14[("D14 Pemakaian AI")]
    D15[("D15 Usulan Transaksi AI")]

    PG -->|permintaan kode hubung| P9
    P9 -->|kode delapan karakter| D1
    P9 -->|kode untuk dikirim ke bot| PG

    TG -->|kode hubung| P9
    D1 -->|pencocokan kode dan status langganan| P9
    P9 -->|pengikatan id chat| D1

    TG -->|foto nota| P9
    D11 -->|kunci OCR dan token bot| P9
    P9 -->|berkas gambar| OCR
    OCR -->|teks nota| P9
    P9 -->|langkah percakapan berjalan| D12
    D12 -->|draf tersimpan| P9
    D3 -->|pilihan pos untuk tombol| P9
    P9 -->|pertanyaan dan tombol pilihan| TG
    TG -->|penekanan tombol konfirmasi| P9
    P9 -->|transaksi final| D4
    P9 -->|notifikasi tersimpan| TG

    TG -->|pesan teks bebas| P9
    P9 -->|pertanyaan diteruskan| P10
    PG -->|pertanyaan dari halaman web| P10

    D11 -->|kunci API, model, kuota| P10
    D14 -->|jumlah pemakaian bulan ini| P10
    D13 -->|riwayat percakapan| P10
    P10 -->|prompt sistem, definisi tool, riwayat| ANT
    ANT -->|permintaan tool| P10
    P10 -->|hasil tool berisi angka keuangan| ANT
    ANT -->|jawaban akhir dan hitungan token| P10
    P10 -->|giliran percakapan baru| D13
    P10 -->|token dan biaya| D14
    P10 -->|usulan menunggu konfirmasi| D15
    P10 -->|jawaban dan tombol konfirmasi| TG
    P10 -->|jawaban dan kartu usulan| PG
    D15 -->|usulan yang disetujui| P10
    P10 -->|transaksi baru| D4

    SCH -->|pemicu tanggal satu| P11
    D1 -->|pengguna aktif dengan Telegram terhubung| P11
    D4 -->|penanda ada transaksi bulan itu| P11
    P11 -->|permintaan analisa mendalam| P10
    P11 -->|laporan bulanan| TG
```

**Catatan alur:** dua kanal masuk Telegram bersifat saling menggantikan — webhook (`POST /telegram/webhook`, produksi ber-HTTPS) atau long polling (`php artisan telegram:poll`, lingkungan lokal). Keduanya bermuara ke handler yang sama, `TelegramUpdateHandler::handle()`.

### 3.6 Domain E — Administrasi

```mermaid
flowchart TB
    AD["Admin"]

    P12("P12 Administrasi Sistem")

    D1[("D1 Akun Pengguna")]
    D9[("D9 Pembayaran")]
    D10[("D10 Voucher")]
    D11[("D11 Pengaturan Sistem")]
    D14[("D14 Pemakaian AI")]

    AD -->|status akun, masa aktif, hak admin| P12
    AD -->|kata sandi baru untuk pengguna| P12
    P12 -->|perubahan akun| D1
    D1 -->|daftar pengguna dan status| P12
    D9 -->|jumlah pembayaran tertunda| P12
    P12 -->|tabel pengguna| AD

    AD -->|harga langganan dan info rekening| P12
    AD -->|token bot dan kunci OCR| P12
    AD -->|kunci Anthropic, model, kuota| P12
    P12 -->|pasangan kunci dan nilai| D11
    D11 -->|nilai berlaku| P12
    P12 -->|formulir pengaturan| AD

    AD -->|kode voucher dan aturan diskon| P12
    P12 -->|voucher baru atau perubahan status| D10
    D10 -->|daftar voucher dan pemakaian| P12

    AD -->|periode laporan| P12
    D14 -->|token dan biaya per pengguna| P12
    P12 -->|rekap biaya AI| AD
```

---

## 4. DFD Level 2

### 4.1 P10 — Asisten AI (proses paling kompleks)

Inti proses ini adalah gelang bolak-balik antara model dan tool. Model tidak pernah menyentuh basis data secara langsung; ia hanya bisa meminta tool, dan pemilik data ditetapkan di sisi server sebelum tool dijalankan.

```mermaid
flowchart TB
    PG["Pengguna Berlangganan"]
    TG["Telegram Bot API"]
    ANT["Anthropic Claude API"]

    P101("P10.1 Pemeriksaan Kelayakan")
    P102("P10.2 Penyusunan Konteks Percakapan")
    P103("P10.3 Gelang Model dan Tool")
    P104("P10.4 Pengambilan Data Keuangan")
    P105("P10.5 Pengajuan Usulan Transaksi")
    P106("P10.6 Pencatatan Pemakaian dan Biaya")
    P107("P10.7 Konfirmasi Usulan menjadi Transaksi")

    D3[("D3 Pos Keuangan")]
    D4[("D4 Transaksi")]
    D5[("D5 Anggaran")]
    D6[("D6 Profil Keluarga")]
    D7[("D7 Tujuan Keuangan")]
    D8[("D8 Arsip Check-Up")]
    D11[("D11 Pengaturan Sistem")]
    D13[("D13 Riwayat Percakapan AI")]
    D14[("D14 Pemakaian AI")]
    D15[("D15 Usulan Transaksi AI")]

    PG -->|pertanyaan| P101
    TG -->|pertanyaan| P101
    D11 -->|saklar aktif dan kunci API| P101
    D14 -->|jumlah tanya bulan ini| P101
    P101 -->|penolakan karena kuota habis| PG
    P101 -->|pertanyaan lolos saring| P102

    D13 -->|dua belas pesan terakhir| P102
    P102 -->|riwayat dan pertanyaan baru| P103

    D11 -->|nama model dan tingkat usaha| P103
    P103 -->|prompt sistem, sembilan definisi tool, pesan| ANT
    ANT -->|nama tool dan argumen| P103
    P103 -->|permintaan data atas nama pemilik akun| P104
    P103 -->|permintaan pencatatan| P105

    D3 -->|struktur pos| P104
    D4 -->|transaksi periode diminta| P104
    D5 -->|anggaran periode diminta| P104
    D6 -->|profil keluarga| P104
    D7 -->|daftar tujuan| P104
    D8 -->|neraca dan rencana| P104
    P104 -->|ringkasan angka dalam Rupiah| P103
    P103 -->|hasil tool| ANT

    P105 -->|baris berstatus menunggu| D15
    P105 -->|pemberitahuan belum tersimpan| P103

    ANT -->|jawaban akhir dan hitungan token| P103
    P103 -->|giliran pengguna dan asisten| D13
    P103 -->|jumlah token per model| P106
    P106 -->|biaya dalam USD| D14
    P103 -->|jawaban| PG
    P103 -->|jawaban| TG
    P103 -->|kartu atau tombol konfirmasi| PG

    PG -->|persetujuan usulan| P107
    TG -->|penekanan tombol simpan| P107
    D15 -->|usulan milik pemohon saja| P107
    D3 -->|pemeriksaan ulang keabsahan pos| P107
    P107 -->|transaksi baru| D4
    P107 -->|penandaan sudah diproses| D15
    P107 -->|konfirmasi tersimpan| PG
```

**Titik kendali penting:**

| Kendali | Letak | Fungsi |
|---|---|---|
| Identitas ditetapkan server | `FinancialToolset::runAs()` | Model tidak pernah mengirim id pengguna; global scope tenancy yang menentukan baris terbaca |
| Tulis ditunda | `FinancialToolset::catatTransaksi()` | Menghasilkan usulan, bukan transaksi |
| Pemeriksaan ulang saat konfirmasi | `PendingTransactionResolver::approve()` | Kepemilikan usulan dan keabsahan pos diperiksa lagi, tidak bergantung pada data dari model |
| Batas putaran | `AiAssistant::MAX_ROUNDS` = 8 | Mencegah gelang tool tak berujung |
| Kuota | `AiUsageTracker::hasQuota()` | Hanya menghitung chat; analisa bulanan tidak memotong jatah |

### 4.2 P2 — Langganan dan Verifikasi Pembayaran (alur bernilai uang)

```mermaid
flowchart TB
    CP["Calon Pengguna"]
    PG["Pengguna Berlangganan"]
    AD["Admin"]

    P21("P2.1 Perhitungan Harga dan Voucher")
    P22("P2.2 Penerimaan Bukti Pembayaran")
    P23("P2.3 Peninjauan oleh Admin")
    P24("P2.4 Aktivasi Masa Berlaku")
    P25("P2.5 Penolakan Pembayaran")

    D1[("D1 Akun Pengguna")]
    D9[("D9 Pembayaran")]
    D10[("D10 Voucher")]
    D11[("D11 Pengaturan Sistem")]
    D16[("D16 Berkas Bukti Bayar")]

    CP -->|kode voucher| P21
    PG -->|kode voucher| P21
    D11 -->|harga dan durasi langganan| P21
    D10 -->|jenis diskon, batas pakai, masa berlaku| P21
    P21 -->|harga asli, diskon, harga akhir| CP
    P21 -->|pesan kode tidak berlaku| CP

    CP -->|berkas bukti transfer| P22
    PG -->|berkas bukti perpanjangan| P22
    P21 -->|harga akhir terhitung| P22
    P22 -->|berkas pada disk privat| D16
    P22 -->|tagihan berstatus menunggu| D9
    P22 -->|penanda kembali ke antrean| D1
    P22 -->|pemberitahuan menunggu verifikasi| CP

    D9 -->|antrean menunggu| P23
    D16 -->|tampilan berkas bukti| P23
    P23 -->|berkas dan rincian tagihan| AD
    AD -->|setujui| P24
    AD -->|tolak beserta alasan| P25

    P24 -->|status disetujui dan waktu persetujuan| D9
    P24 -->|status aktif dan masa aktif baru| D1
    P24 -->|penambahan hitungan pemakaian| D10

    P25 -->|status ditolak dan catatan admin| D9
    P25 -->|status akun ditolak bila pendaftaran| D1
```

**Catatan alur:** perpanjangan yang ditolak sengaja **tidak** mengubah status akun yang sedang berjalan; hanya penolakan atas pendaftaran yang menjatuhkan status akun menjadi ditolak (`SubscriptionService::reject()`).

### 4.3 P9 — Pencatatan Nota via Telegram (mesin status percakapan)

```mermaid
flowchart TB
    TG["Telegram Bot API"]
    OCR["Layanan OCR.space"]

    P91("P9.1 Pengenalan Pengirim")
    P92("P9.2 Pembacaan Nominal Nota")
    P93("P9.3 Penentuan Jenis Transaksi")
    P94("P9.4 Pemilihan Pos")
    P95("P9.5 Penentuan Tanggal")
    P96("P9.6 Konfirmasi dan Penyimpanan")

    D1[("D1 Akun Pengguna")]
    D3[("D3 Pos Keuangan")]
    D4[("D4 Transaksi")]
    D11[("D11 Pengaturan Sistem")]
    D12[("D12 Draf Nota Telegram")]

    TG -->|id chat dan isi pesan| P91
    D1 -->|pencocokan id chat atau kode hubung| P91
    D11 -->|rahasia webhook untuk pemeriksaan| P91
    P91 -->|penolakan akun belum terhubung| TG
    P91 -->|penolakan langganan tidak aktif| TG
    P91 -->|pesan pengguna sah| P92

    P92 -->|berkas gambar nota| OCR
    D11 -->|kunci OCR| P92
    OCR -->|teks hasil pembacaan| P92
    P92 -->|nominal dan teks mentah| D12
    P92 -->|dugaan total untuk dikoreksi| TG
    TG -->|nominal koreksi atau balasan setuju| P92
    P92 -->|nominal final| P93

    P93 -->|langkah pilih jenis| D12
    P93 -->|tombol pemasukan atau pengeluaran| TG
    TG -->|jenis terpilih| P93
    P93 -->|jenis tersimpan| P94

    D3 -->|daftar pos dan sub pos aktif| P94
    P94 -->|tombol pos bertingkat| TG
    TG -->|pos terpilih| P94
    P94 -->|pos tersimpan| D12
    P94 -->|permintaan tanggal| P95

    TG -->|tanggal atau balasan hari ini| P95
    P95 -->|tanggal tersimpan| D12
    P95 -->|ringkasan untuk dikonfirmasi| P96

    D12 -->|draf lengkap| P96
    P96 -->|ringkasan dan tombol simpan| TG
    TG -->|penekanan tombol simpan| P96
    P96 -->|transaksi final| D4
    P96 -->|penghapusan draf| D12
    P96 -->|notifikasi tersimpan| TG
```

---

## 5. Kamus Aliran Data

| Nama aliran | Dari | Ke | Isi data (field utama) | Pemicu |
|---|---|---|---|---|
| Data pendaftaran | Calon Pengguna | P1 | `name`, `email`, `password` | Kiriman formulir `POST /register` |
| Bukti pembayaran | Calon Pengguna / Pengguna | P2 | berkas jpg/png/webp/pdf maks 4 MB | `POST /register`, `POST /langganan` |
| Rincian harga | P2 | Calon Pengguna | `price`, `discount`, `final` | `POST /voucher/cek` melalui fetch |
| Akun baru | P1 | D1 Akun Pengguna | `name`, `email`, `password` terenkode, `status` | Registrasi berhasil |
| Pos standar | P3 | D3 Pos Keuangan | pohon pos dua tingkat beserta `type` dan `sort_order` | Registrasi berhasil |
| Penanda sesi | P1 | D2 Sesi Login | id sesi, id pengguna, alamat IP | Login berhasil |
| Tagihan langganan | P2 | D9 Pembayaran | `amount_due`, `voucher_code`, `discount_amount`, `amount_final`, `proof_path` | Bukti diunggah |
| Keputusan verifikasi | Admin | P2 | setujui atau tolak beserta catatan | Klik pada halaman verifikasi |
| Masa aktif baru | P2 | D1 Akun Pengguna | `status`, `active_until` | Pembayaran disetujui |
| Catatan transaksi | P4 | D4 Transaksi | `date`, `amount`, `category_id`, `note` | Kiriman formulir transaksi |
| Seri biaya berulang | P4 | D4 Transaksi | N baris beserta `recurring_group`, `recurring_index`, `recurring_months` | Biaya berulang dua bulan atau lebih |
| Target anggaran | P5 | D5 Anggaran | `year`, `month`, `amount`, `frequency` | Simpan grid anggaran |
| Realisasi bulanan | D4 Transaksi | P6 | jumlah nominal per pos per bulan | Buka dashboard atau laporan |
| Ringkasan bulanan | P6 | Pengguna | pemasukan, pengeluaran, cicilan, investasi, saldo | Buka dashboard |
| Empat rasio kesehatan | P6 | Pengguna | rasio cicilan, investasi, kebutuhan hidup, menabung | Buka laporan rasio |
| Peringatan kestabilan | P6 | Pengguna | judul, pesan, tingkat keparahan | Buka dashboard |
| Profil keluarga | P7 | D6 Profil Keluarga | usia suami dan istri, penghasilan, usia pensiun, data anak | Simpan profil |
| Tujuan keuangan | P7 | D7 Tujuan Keuangan | `amount_today`, `target_months`, `horizon`, `nature` | Simpan tujuan |
| Data check-up | P8 | D8 Arsip Check-Up | baris neraca, alokasi aset, DPS, DPA, imbal hasil | Simpan tiap modul check-up |
| Kode hubung Telegram | P9 | D1 Akun Pengguna | `telegram_link_code` delapan karakter | Klik buat kode |
| Pengikatan akun | P9 | D1 Akun Pengguna | `telegram_chat_id` | Kode dikirim ke bot |
| Berkas foto nota | P9 | OCR.space | isi berkas gambar beserta kunci API | Foto dikirim ke bot |
| Nominal terbaca | OCR.space | P9 | teks hasil OCR, dugaan total | Balasan OCR |
| Draf percakapan nota | P9 | D12 Draf Nota Telegram | `step`, `amount`, `trx_type`, `category_id`, `date`, `ocr_text` | Tiap langkah percakapan |
| Transaksi dari nota | P9 | D4 Transaksi | `date`, `amount`, `category_id`, catatan via Telegram | Tombol simpan ditekan |
| Pertanyaan pengguna | Pengguna / Telegram | P10 | teks bebas maks 2000 karakter | Kirim pesan |
| Prompt dan tool | P10 | Anthropic | prompt sistem, sembilan definisi tool, riwayat percakapan | Tiap giliran chat |
| Permintaan tool | Anthropic | P10 | nama tool dan argumen periode atau kategori | Model memutuskan butuh data |
| Hasil tool | P10 | Anthropic | angka keuangan pemilik akun dalam format Rupiah | Setelah tool dijalankan |
| Jawaban asisten | Anthropic | P10 | teks jawaban, alasan berhenti, hitungan token | Model selesai menjawab |
| Giliran percakapan | P10 | D13 Riwayat Percakapan AI | `role`, `content`, `display_text` | Setelah jawaban diterima |
| Token dan biaya | P10 | D14 Pemakaian AI | token masuk, keluar, cache, `cost_usd`, `feature`, `model` | Setiap panggilan selesai |
| Usulan transaksi | P10 | D15 Usulan Transaksi AI | `category_id`, `date`, `amount`, `note`, status menunggu | Model memanggil tool pencatatan |
| Usulan disetujui | P10 | D4 Transaksi | transaksi final beserta rujukan ke usulan | Tombol simpan ditekan |
| Pemicu analisa bulanan | Penjadwal | P11 | tanpa muatan, hanya sinyal waktu | Tanggal 1 pukul 07.00 WIB |
| Laporan bulanan | P11 | Telegram | teks analisa periode bulan sebelumnya | Setelah analisa tersusun |
| Pengaturan layanan | Admin | P12 | harga, token bot, kunci OCR, kunci Anthropic, model, kuota | Simpan formulir pengaturan |
| Rekap biaya AI | D14 Pemakaian AI | Admin | token dan biaya per pengguna dan per fitur | Buka halaman pemakaian AI |

---

## 6. Daftar Proses

| Kode | Nama proses | Deskripsi singkat | Input | Output | Berkas sumber |
|---|---|---|---|---|---|
| P1 | Pendaftaran dan Autentikasi | Membuat akun, memeriksa kredensial login, mengganti kata sandi sendiri, dan menyiapkan data awal pengguna baru | Nama, email, kata sandi | Akun baru, sesi login, pos keuangan standar | `app/Http/Controllers/Auth/RegisteredUserController.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `app/Http/Controllers/PasswordController.php`, `app/Services/UserProvisioner.php` |
| P2 | Langganan dan Verifikasi Pembayaran | Menghitung harga beserta diskon voucher, menerima bukti transfer, dan memproses keputusan admin menjadi masa aktif | Kode voucher, berkas bukti, keputusan admin | Tagihan tersimpan, status akun, masa aktif, hitungan voucher | `app/Http/Controllers/SubscriptionController.php`, `app/Http/Controllers/VoucherCheckController.php`, `app/Http/Controllers/Admin/PaymentAdminController.php`, `app/Services/SubscriptionService.php`, `app/Http/Controllers/LandingController.php` |
| P3 | Pengelolaan Pos Keuangan | Menyalin pos standar saat registrasi serta menambah, mengubah, menonaktifkan, dan menghapus pos milik pengguna | Nama pos, jenis, pos induk | Struktur pos dua tingkat | `app/Http/Controllers/CategoryController.php`, `app/Support/DefaultCategories.php`, `app/Http/Requests/CategoryRequest.php` |
| P4 | Pencatatan Transaksi Harian | Mencatat pemasukan dan pengeluaran, memecah biaya berulang menjadi cicilan bulanan mundur, serta menyajikan riwayat terfilter | Tanggal, nominal, pos, catatan, jumlah bulan berulang | Baris transaksi, total per jenis, tabel riwayat | `app/Http/Controllers/TransactionController.php`, `app/Http/Requests/TransactionRequest.php` |
| P5 | Penyusunan Anggaran Bulanan | Menyimpan target anggaran per pos per bulan, membagi anggaran tahunan menjadi dua belas, dan menyalin dari bulan sebelumnya | Nilai anggaran per pos, jenis periode | Anggaran bulanan tersimpan | `app/Http/Controllers/BudgetController.php` |
| P6 | Pelaporan dan Analisa Keuangan | Menyandingkan anggaran dengan realisasi, menghitung rasio kesehatan, memunculkan peringatan, dan menyiapkan halaman cetak | Transaksi, anggaran, arsip check-up, tujuan | Ringkasan, grafik, rasio, peringatan, halaman cetak | `app/Http/Controllers/DashboardController.php`, `app/Http/Controllers/ReportController.php`, `app/Http/Controllers/PrintController.php`, `app/Services/BudgetReportService.php`, `app/Services/RatioAnalysisService.php`, `app/Services/FinancialHealthService.php` |
| P7 | Perencanaan Keuangan Keluarga | Menyimpan profil keluarga dan tujuan keuangan, menghitung nilai masa depan beserta cicilan, dan menghitung plafon KPR | Usia, penghasilan, data anak, target dana, jangka waktu | Cicilan bulanan per tujuan, plafon pinjaman | `app/Http/Controllers/FamilyProfileController.php`, `app/Http/Controllers/FinancialGoalController.php`, `app/Http/Controllers/KprCalculatorController.php`, `app/Services/GoalCalculator.php`, `app/Services/KprCalculator.php`, `app/Services/FinancialCalculator.php` |
| P8 | Check-Up Tahunan | Membuat arsip tahunan lalu mengisi neraca, alokasi aset, dana pensiun, dana pendidikan, dan imbal hasil | Tahun, nilai aset dan kewajiban, asumsi inflasi dan imbal hasil | Kekayaan bersih, empat skenario pensiun, kebutuhan dana pendidikan, penilaian ROI | `app/Http/Controllers/CheckupSessionController.php`, `app/Http/Controllers/NeracaController.php`, `app/Http/Controllers/AssetAllocationController.php`, `app/Http/Controllers/DpsController.php`, `app/Http/Controllers/DpaController.php`, `app/Http/Controllers/InvestmentReturnController.php`, `app/Services/NeracaService.php`, `app/Services/DpsCalculator.php`, `app/Services/DpaCalculator.php`, `app/Services/AssetAllocationCalculator.php`, `app/Services/CheckupSessionFactory.php` |
| P9 | Pencatatan Nota via Telegram | Mengikat akun ke id chat, membaca nominal dari foto nota, menuntun pengguna memilih jenis dan pos, lalu menyimpan transaksi | Kode hubung, foto nota, penekanan tombol | Transaksi tersimpan, pesan balasan bot | `app/Http/Controllers/TelegramWebhookController.php`, `app/Http/Controllers/TelegramLinkController.php`, `app/Services/Telegram/TelegramUpdateHandler.php`, `app/Services/Telegram/TelegramClient.php`, `app/Services/ReceiptOcrService.php`, `app/Console/Commands/TelegramPollCommand.php`, `app/Console/Commands/TelegramWebhookCommand.php` |
| P10 | Asisten AI | Menjalankan gelang model dan tool, menyediakan data keuangan pemilik akun kepada model, mencatat pemakaian token, dan mengubah usulan menjadi transaksi setelah disetujui | Pertanyaan teks, jawaban model, persetujuan usulan | Jawaban asisten, usulan transaksi, catatan pemakaian dan biaya | `app/Http/Controllers/AiChatController.php`, `app/Services/Ai/AiAssistant.php`, `app/Services/Ai/FinancialToolset.php`, `app/Services/Ai/AiUsageTracker.php`, `app/Services/Ai/PendingTransactionResolver.php` |
| P11 | Analisa Bulanan Terjadwal | Menyusun analisa bulan sebelumnya untuk tiap pengguna aktif yang sudah menghubungkan Telegram, lalu mengirimkannya | Sinyal penjadwal, daftar pengguna, penanda ada transaksi | Pesan analisa ke Telegram | `app/Console/Commands/MonthlyAiAnalysisCommand.php`, `routes/console.php` |
| P12 | Administrasi Sistem | Mengelola status akun dan kata sandi pengguna, menyimpan pengaturan layanan dan kredensial, mengelola voucher, serta menyajikan rekap biaya AI | Perubahan akun, nilai pengaturan, aturan voucher, periode laporan | Akun terbarui, pengaturan tersimpan, voucher, rekap biaya | `app/Http/Controllers/Admin/UserAdminController.php`, `app/Http/Controllers/Admin/SettingAdminController.php`, `app/Http/Controllers/Admin/AiUsageAdminController.php` |

### Data store

| Kode | Nama | Tabel atau lokasi | Ditulis oleh | Dibaca oleh |
|---|---|---|---|---|
| D1 | Akun Pengguna | `users` | P1, P2, P9, P12 | P1, P2, P9, P10, P11, P12 |
| D2 | Sesi Login | `sessions` | P1 | Seluruh proses berautentikasi |
| D3 | Pos Keuangan | `categories` | P3 | P4, P5, P6, P9, P10 |
| D4 | Transaksi | `transactions` | P4, P9, P10 | P4, P6, P10, P11 |
| D5 | Anggaran | `budgets` | P5 | P5, P6, P10 |
| D6 | Profil Keluarga | `family_profiles`, `children` | P1, P7 | P6, P7, P8, P10 |
| D7 | Tujuan Keuangan | `financial_goals` | P7 | P6, P7, P10 |
| D8 | Arsip Check-Up | `checkup_sessions`, `neraca_items`, `asset_allocations`, `dps_plans`, `dpa_plans`, `dpa_levels`, `investment_returns` | P8 | P6, P8, P10 |
| D9 | Pembayaran | `payments` | P2 | P2, P12 |
| D10 | Voucher | `vouchers` | P2, P12 | P2, P12 |
| D11 | Pengaturan Sistem | `settings` | P9, P12 | P2, P9, P10, P11, P12 |
| D12 | Draf Nota Telegram | `telegram_drafts` | P9 | P9 |
| D13 | Riwayat Percakapan AI | `ai_conversations`, `ai_messages` | P10 | P10 |
| D14 | Pemakaian AI | `ai_usages` | P10 | P10, P12 |
| D15 | Usulan Transaksi AI | `ai_pending_transactions` | P10 | P10 |
| D16 | Berkas Bukti Bayar | disk `local` folder `bukti-pembayaran` | P2 | P2 (hanya lewat route admin) |

---

## 7. Temuan dan Catatan

### 7.1 Kredensial pihak ketiga tersimpan tanpa enkripsi

`App\Models\Setting` menyimpan nilai apa adanya sebagai teks biasa — tidak ada cast `encrypted` (`app/Models/Setting.php`). Padahal store ini menampung empat kredensial sekaligus: `anthropic_api_key`, `telegram_bot_token`, `ocr_api_key`, dan `telegram_webhook_secret` (`SettingAdminController.php`, `TelegramWebhookCommand.php:47-51`).

Akibatnya siapa pun yang bisa membaca basis data — termasuk lewat cadangan basis data atau kebocoran satu query — langsung memperoleh kunci berbayar dan kendali penuh atas bot.

**Rekomendasi:** ubah `Setting` agar nilai untuk kunci sensitif melewati `Crypt::encryptString()`, atau pindahkan kredensial ke berkas `.env` dan sisakan tabel `settings` hanya untuk konfigurasi non-rahasia. Antarmuka admin sudah tidak menampilkan kembali kunci yang tersimpan, jadi perubahan ini tidak mengganggu alur pengelolaannya.

### 7.2 Data keuangan pribadi mengalir keluar tanpa penyamaran

Tiga aliran membawa data pengguna ke luar batas sistem:

| Tujuan | Data yang dikirim | Sumber |
|---|---|---|
| Anthropic Claude API | Nominal, nama pos, catatan transaksi, kekayaan bersih, rencana pensiun dan pendidikan | `FinancialToolset.php` → hasil tool dikirim sebagai `tool_result` |
| OCR.space | Isi berkas foto nota, yang dapat memuat nama toko, waktu, dan rincian belanja | `ReceiptOcrService.php:29` |
| Telegram Bot API | Seluruh isi jawaban asisten dan ringkasan transaksi | `TelegramClient::send()` |

Tidak ada penyamaran, agregasi, maupun pembatasan bidang sebelum data dikirim. Ini konsekuensi arsitektur yang wajar untuk fitur asisten, tetapi belum terlihat adanya pemberitahuan kepada pengguna.

**Rekomendasi:** cantumkan pemberitahuan singkat di halaman Asisten AI dan pada saat menghubungkan Telegram, menjelaskan data apa yang dikirim ke pihak ketiga. Sisi teknisnya sudah rapi — prompt sistem sengaja tidak memuat nama atau angka pribadi, sehingga data hanya mengalir lewat hasil tool.

### 7.3 Kolom ditulis tetapi tidak pernah dibaca

`telegram_drafts.ocr_text` diisi hasil pembacaan OCR sepanjang maksimal 2000 karakter (`TelegramUpdateHandler.php:208`), namun tidak ada satu pun pembacaan atas kolom itu di `app/` maupun `resources/`. Isinya adalah teks nota mentah — data yang cukup peka untuk disimpan tanpa tujuan pemakaian.

**Rekomendasi:** hapus kolom tersebut, atau pakai untuk keperluan nyata seperti diagnosa kegagalan pembacaan.

### 7.4 Enam tabel hasil scaffolding tidak terpakai

| Tabel | Status |
|---|---|
| `jobs`, `job_batches`, `failed_jobs` | `QUEUE_CONNECTION=database`, tetapi tidak ada satu pun `dispatch()` atau kelas `ShouldQueue` di `app/` |
| `cache`, `cache_locks` | `CACHE_STORE=database`, tetapi tidak ada pemanggilan `Cache::` di `app/` |
| `password_reset_tokens` | Tidak ada route maupun kode alur lupa kata sandi |

Tabel-tabel ini tidak berbahaya, tetapi membuat pembaca skema mengira ada antrean dan alur pemulihan kata sandi yang sebenarnya tidak ada.

### 7.5 Seluruh panggilan ke layanan luar berjalan sinkron di dalam permintaan

Tidak ada antrean sama sekali. Panggilan ke Anthropic, OCR.space, dan Telegram semuanya terjadi di dalam siklus permintaan HTTP atau di dalam penanganan webhook:

- `POST /asisten/kirim` menunggu gelang model dan tool selesai — bisa sampai delapan putaran (`AiAssistant::MAX_ROUNDS`)
- `POST /telegram/webhook` memanggil OCR dengan batas waktu 40 detik (`ReceiptOcrService.php:29`), lalu berpotensi memanggil Anthropic pada pesan teks bebas

Telegram mengirim ulang webhook yang tidak dijawab tepat waktu. Bila model lambat, satu pesan pengguna berpeluang diproses lebih dari sekali.

**Rekomendasi:** pindahkan pemrosesan pesan Telegram ke antrean — infrastrukturnya sudah terpasang (`QUEUE_CONNECTION=database` dan tabel `jobs` sudah ada, tinggal dipakai). Balas webhook dengan 200 lebih dulu, proses di belakang layar.

### 7.6 Kegagalan koneksi ke Telegram tidak ditangkap

`TelegramClient::api()` memanggil `Http::post()` tanpa `try/catch` (`TelegramClient.php:26-36`). Bila jaringan putus atau Telegram tidak terjangkau, Laravel melempar `ConnectionException`.

Dampaknya berbeda per jalur masuk:

| Jalur | Penanganan | Akibat |
|---|---|---|
| `telegram:poll` | Ada `try/catch` per update (`TelegramPollCommand.php:46-49`) | Aman, proses berlanjut |
| `POST /telegram/webhook` | Tidak ada pembungkus di `TelegramWebhookController::__invoke()` | Balasan 500 ke Telegram, yang lalu mengirim ulang update yang sama |

Kasus paling merugikan: transaksi sudah tersimpan ke basis data, lalu pengiriman notifikasi gagal — update dikirim ulang oleh Telegram dan berpotensi menimbulkan transaksi ganda.

**Rekomendasi:** bungkus `Http::post()` di dalam `TelegramClient::api()` dengan `try/catch` yang mengembalikan `null`, sama seperti pola yang sudah dipakai `ReceiptOcrService::extractAmount()`.

### 7.7 Sebagian besar controller menulis langsung ke basis data

Modul anggaran, neraca, alokasi aset, DPS, DPA, dan imbal hasil menulis melalui model Eloquent langsung dari controller; service di `app/Services/` hanya dipakai untuk perhitungan, bukan untuk penulisan. Contohnya `BudgetController::upsert()` dan `NeracaController::update()`.

Pola ini konsisten di seluruh aplikasi dan wajar untuk Laravel berskala ini, jadi bukan cacat. Yang perlu disadari: pemisahan data antar pengguna sepenuhnya bergantung pada global scope `BelongsToUser`. Setiap query yang memakai `withoutGlobalScopes()` harus menyaring `user_id` secara manual — dan ini banyak dipakai di jalur Telegram serta AI karena tidak ada sesi login di sana.

Jalur AI sudah menutup celah ini secara khusus lewat `FinancialToolset::runAs()` yang menetapkan identitas sebelum tool berjalan, dan lewat pemeriksaan ulang kepemilikan di `PendingTransactionResolver::approve()`.

### 7.8 Baris usulan AI tidak pernah dibersihkan

`ai_pending_transactions` menumpuk selamanya. Baris berstatus `approved` dan `rejected` tidak pernah dihapus, begitu pula usulan `pending` yang tidak pernah ditanggapi pengguna.

Risiko nyatanya kecil, tetapi usulan `pending` lama tetap bisa disetujui kapan saja lewat `POST /asisten/usulan/{id}/setujui` — pengguna bisa tidak sengaja mencatat transaksi yang diusulkan berbulan-bulan lalu.

**Rekomendasi:** beri batas waktu, misalnya usulan `pending` yang lebih tua dari 24 jam dianggap kedaluwarsa saat dibaca.

### 7.9 Tidak ada jalur pemulihan kata sandi mandiri

Pengguna yang lupa kata sandi tidak punya jalan keluar sendiri; satu-satunya cara adalah admin mengisikan kata sandi baru lewat `UserAdminController::update()`. Kata sandi tersebut lalu harus disampaikan ke pengguna melalui kanal di luar aplikasi — pesan sukses aplikasi sendiri menyebutkan hal itu.

Penyebabnya terlihat di konfigurasi: `MAIL_MAILER=log`, sehingga aplikasi memang belum bisa mengirim email sama sekali. Ini juga berarti pengguna tidak menerima pemberitahuan apa pun saat pembayarannya disetujui atau ditolak — mereka harus login berulang kali untuk memeriksanya.

**Rekomendasi:** konfigurasikan pengirim email sungguhan, lalu aktifkan alur lupa kata sandi bawaan Laravel (tabel `password_reset_tokens` sudah tersedia) dan tambahkan pemberitahuan hasil verifikasi pembayaran.

### 7.10 Webhook Telegram tanpa pembatasan laju

`POST /telegram/webhook` terdaftar tanpa middleware `throttle` (`routes/web.php:40`), dan dikecualikan dari CSRF di `bootstrap/app.php`. Pertahanannya hanya perbandingan rahasia menggunakan `hash_equals` terhadap header `X-Telegram-Bot-Api-Secret-Token`.

Perbandingan rahasianya sendiri sudah benar — memakai `hash_equals` dan menolak bila rahasia belum diatur (`TelegramWebhookController.php:18-21`). Yang belum ada adalah pembatas laju, sehingga endpoint ini bisa dibanjiri permintaan yang semuanya ditolak namun tetap memakan sumber daya server.

**Rekomendasi:** tambahkan `->middleware('throttle:120,1')` pada route webhook.

### 7.11 Hal yang sudah ditangani dengan baik

Agar laporan ini berimbang, beberapa keputusan berikut sudah tepat dan sebaiknya dipertahankan:

- **Berkas bukti pembayaran tidak dapat diakses publik.** Disimpan di disk `local` yang privat dan hanya disajikan lewat `GET /admin/pembayaran/{payment}/bukti` di belakang middleware `admin`, dengan `abort_unless` bila berkas tidak ada (`PaymentAdminController.php:31-35`).
- **AI tidak bisa menulis ke buku transaksi secara langsung.** Satu-satunya jalur adalah `PendingTransactionResolver`, dan kepemilikan usulan diperiksa ulang di sana — tidak bergantung pada data yang dikirim model.
- **Pembagian biaya berulang dilakukan dalam satuan sen.** Sisa pembagian ditambahkan ke cicilan pertama, sehingga jumlah seluruh cicilan persis sama dengan total asli tanpa selisih pembulatan (`TransactionController.php:113-121`).
- **Operasi bernilai uang dibungkus transaksi basis data.** Registrasi berbayar, persetujuan pembayaran, dan konfirmasi usulan AI semuanya memakai `DB::transaction()`.
- **Penetapan identitas pada jalur tanpa sesi login.** `FinancialToolset::runAs()` memulihkan identitas semula pada blok `finally`, sehingga identitas tidak tertinggal setelah tool selesai — perilaku ini dikunci oleh tes di `tests/Feature/AiAssistantTest.php`.
