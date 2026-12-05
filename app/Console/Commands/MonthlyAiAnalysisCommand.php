<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Ai\AiAssistant;
use App\Services\Telegram\TelegramClient;
use Illuminate\Console\Command;

/**
 * Analisa keuangan bulanan otomatis, dikirim ke Telegram pengguna.
 *
 * Dijalankan penjadwal setiap tanggal 1, atau manual untuk menguji:
 *   php artisan ai:analisa-bulanan --user=1
 */
class MonthlyAiAnalysisCommand extends Command
{
    protected $signature = 'ai:analisa-bulanan
                            {--user= : Hanya untuk satu ID pengguna (mengabaikan saklar otomatis)}
                            {--tahun= : Tahun periode, default bulan lalu}
                            {--bulan= : Bulan periode, default bulan lalu}';

    protected $description = 'Kirim analisa keuangan bulanan dari asisten AI ke Telegram pengguna aktif';

    public function handle(AiAssistant $ai, TelegramClient $tg): int
    {
        $manual = $this->option('user') !== null;

        if (! $ai->isConfigured()) {
            $this->error('Asisten AI belum aktif atau API key Anthropic belum diisi.');

            return self::FAILURE;
        }

        if (! $manual && ! Setting::get('ai_auto_monthly', false)) {
            $this->info('Analisa bulanan otomatis tidak diaktifkan — dilewati.');

            return self::SUCCESS;
        }

        if (! $tg->isConfigured()) {
            $this->error('Token bot Telegram belum diisi — analisa tidak bisa dikirim.');

            return self::FAILURE;
        }

        $periode = now()->subMonthNoOverflow();
        $year = (int) ($this->option('tahun') ?: $periode->year);
        $month = (int) ($this->option('bulan') ?: $periode->month);

        $users = User::query()
            ->whereNotNull('telegram_chat_id')
            ->when($manual, fn ($q) => $q->where('id', (int) $this->option('user')))
            ->get()
            ->filter(fn (User $u) => $u->hasActiveSubscription());

        if ($users->isEmpty()) {
            $this->warn('Tidak ada pengguna yang memenuhi syarat (aktif + Telegram terhubung).');

            return self::SUCCESS;
        }

        $this->info("Menyusun analisa {$month}/{$year} untuk {$users->count()} pengguna…");

        $terkirim = 0;

        foreach ($users as $user) {
            // Tanpa transaksi, analisa hanya akan berisi "data belum ada" —
            // lebih baik tidak mengirim apa pun daripada mengirim pesan kosong.
            $adaData = Transaction::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->exists();

            if (! $adaData) {
                $this->line("  · {$user->name} — dilewati (tidak ada transaksi)");

                continue;
            }

            try {
                $teks = $ai->analisaBulanan($user, $year, $month);
            } catch (\Throwable $e) {
                report($e);
                $this->error("  × {$user->name} — gagal: {$e->getMessage()}");

                continue;
            }

            $tg->sendLong(
                $user->telegram_chat_id,
                "📊 <b>Analisa Keuangan ".nama_bulan($month)." {$year}</b>\n\n".
                $this->keHtml($teks)."\n\n".
                '<i>Ada yang ingin ditanyakan? Balas pesan ini kapan saja.</i>',
            );

            $terkirim++;
            $this->line("  ✓ {$user->name}");
        }

        $this->info("Selesai — {$terkirim} analisa terkirim.");

        return self::SUCCESS;
    }

    /** Escape dulu, baru pola tebal diubah jadi tag — lihat TelegramUpdateHandler. */
    private function keHtml(string $text): string
    {
        $html = e($text);
        $html = preg_replace('/\*\*(.+?)\*\*/su', '<b>$1</b>', $html);
        $html = preg_replace('/^#{1,6}\s*(.+)$/mu', '<b>$1</b>', $html);

        return preg_replace('/^\s*[-–]\s+/mu', '• ', $html);
    }
}
