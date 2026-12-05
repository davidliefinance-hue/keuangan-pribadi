# Hubungkan Keuangan Pribadi ke ChatGPT

Server MCP menyediakan `ringkasan_keuangan` untuk membaca pemasukan, pengeluaran, saldo, dan anggaran per pos pada satu bulan dari akun Laravel yang memberi persetujuan. Alat `kalkulator_kpr` tetap menghitung estimasi KPR dari angka di chat. Nilai uang menggunakan Rupiah.

Ringkasan memakai scope `finance:read` dan tidak menyertakan riwayat transaksi satu per satu, catatan transaksi, atau bukti pembayaran. Token kalkulator lama perlu persetujuan tambahan untuk membaca ringkasan.

## Aktifkan endpoint

1. Pastikan PHP memiliki OpenSSL dan Sodium. Jalankan `php artisan migrate --force` pada database target agar tabel OAuth Passport tersedia.
2. Buat pasangan kunci RSA Passport dengan `php artisan passport:keys` di lingkungan yang aman. Di Vercel, simpan isi `storage/oauth-private.key` sebagai `PASSPORT_PRIVATE_KEY` bertipe **Secret**. Simpan isi `storage/oauth-public.key` sebagai `PASSPORT_PUBLIC_KEY`. Gunakan pasangan yang sama untuk setiap deployment di environment tersebut.
3. Pastikan `APP_URL` berisi URL kanonis HTTPS, set `FINANCIAL_MCP_ENABLED=true`, lalu deploy ulang. Lakukan ini setelah tabel OAuth dan kunci siap.
4. Periksa `/.well-known/oauth-authorization-server` dan `/.well-known/oauth-protected-resource/mcp`. Keduanya harus mengembalikan metadata OAuth dengan origin dari `APP_URL`.

## Tambahkan di ChatGPT

Di **Add custom MCP server**, isi kolom berikut:

| Kolom | Isian |
| --- | --- |
| Name | `Keuangan Pribadi` |
| Description | `Ringkasan keuangan baca saja dan kalkulator KPR.` |
| Connection | `Server URL` |
| Server URL | `https://keuangan-pribadi-six.vercel.app/mcp` |
| Authentication | `OAuth` |

ChatGPT menemukan metadata OAuth, mendaftarkan kliennya, lalu membuka login dan halaman persetujuan di aplikasi. Daftar callback dibatasi ke rute connector resmi di `chatgpt.com`. Jika pengaturan OAuth lanjutan meminta scope, gunakan `mcp:use finance:read`. Jika sebelumnya hanya mengizinkan kalkulator, putuskan koneksi lalu hubungkan ulang untuk menerima scope baru.

Setelah terhubung, coba: “Tampilkan pemasukan, pengeluaran, saldo, dan anggaran per pos saya untuk November 2026.”
