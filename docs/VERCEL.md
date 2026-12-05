# Deploy Laravel ke Vercel

Impor repo ke Vercel dengan root di folder yang berisi `composer.json` dan `vercel.json`. Pilih Node.js **22.x** di pengaturan proyek. Repo mendefinisikan perintah build dan folder output di `vercel.json`.

Vercel menyajikan aset dari `dist/` dan meneruskan rute Laravel ke `api/index.php` melalui runtime komunitas `vercel-php`. Aset publik dibuat oleh `npm run build:vercel`. Build fungsi juga menjalankan skrip Composer `vercel` agar manifest Vite tersedia bagi Blade.

## Environment Variables

Isi nilai berikut di Vercel untuk environment yang dipakai. Gunakan database dan bucket terpisah untuk Preview dan Production.

| Variabel | Nilai |
| --- | --- |
| `APP_ENV`, `APP_DEBUG` | `production`, `false` |
| `APP_KEY` | Buat dengan `php artisan key:generate --show` setelah `composer install`. Jika memindahkan aplikasi yang sudah berjalan, gunakan kunci lama agar data terenkripsi tetap bisa dibaca. |
| `APP_URL` | URL HTTPS deployment atau domain utama aplikasi |
| `LOG_CHANNEL` | `stderr` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Kredensial MySQL yang bisa diakses fungsi Vercel. Ikuti pengaturan TLS penyedia database. |
| `SESSION_DRIVER`, `CACHE_STORE` | `database` untuk keduanya |
| `SESSION_SECURE_COOKIE` | `true` |
| `FILESYSTEM_DISK` | `s3` untuk bukti pembayaran |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET` | Kredensial untuk bucket privat yang bisa membaca dan menulis bukti pembayaran |
| `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT` | Atur sesuai petunjuk penyedia jika memakai penyimpanan kompatibel S3 |

Jika memindahkan data lama, pindahkan juga bukti pembayaran dari disk lama ke bucket dengan path yang sama. SQLite lokal dan folder sementara fungsi tidak menyediakan penyimpanan persisten antardeploy.

## Database dan akses admin

1. Di mesin yang dapat mengakses database tujuan, siapkan environment Laravel dengan kredensial database yang sama. Jalankan `composer install`, lalu `php artisan migrate --force`. Jalankan migrasi sebelum membuka aplikasi untuk pengguna. Build Vercel tidak menjalankan migrasi otomatis.
2. Untuk database baru, buat akun admin dengan kata sandi khusus produksi melalui `php artisan tinker`. Isi email dan kata sandi milik Anda secara lokal. Seeder demo di README memakai kredensial contoh.

   ```php
   $admin = new App\Models\User;
   $admin->forceFill([
       'name' => 'Administrator',
       'email' => 'email-admin-anda@example.com',
       'password' => Illuminate\Support\Facades\Hash::make('GANTI-DENGAN-KATA-SANDI-KUAT'),
       'is_admin' => true,
       'status' => 'active',
   ])->save();
   ```

3. Deploy ulang setelah variabel diisi. Buka `/up`, halaman depan, dan halaman masuk. Jika mode berbayar diaktifkan, cek unggahan bukti dan aksesnya dari panel admin. Aplikasi menerima berkas sampai 4 MB.

Analisis bulanan Telegram yang dijadwalkan di `routes/console.php` memerlukan scheduler terpisah yang menjalankan `php artisan schedule:run` dengan environment yang sama.
