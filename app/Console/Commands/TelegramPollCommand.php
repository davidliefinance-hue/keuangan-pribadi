<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramUpdateHandler;
use Illuminate\Console\Command;

/**
 * Mode long polling — alternatif webhook untuk lingkungan tanpa HTTPS publik
 * (mis. XAMPP lokal). Jalankan: php artisan telegram:poll
 */
class TelegramPollCommand extends Command
{
    protected $signature = 'telegram:poll {--once : Ambil sekali lalu berhenti (untuk uji coba)}';

    protected $description = 'Menerima pesan bot Telegram via long polling';

    public function handle(TelegramClient $tg, TelegramUpdateHandler $handler): int
    {
        if (! $tg->isConfigured()) {
            $this->error('Token bot belum diisi. Buka Admin → Pengaturan Langganan → bagian Telegram.');

            return self::FAILURE;
        }

        $me = $tg->getMe();

        if (! $me) {
            $this->error('Token bot ditolak Telegram. Periksa kembali token dari @BotFather.');

            return self::FAILURE;
        }

        $this->info("Bot @{$me['username']} siap. Tekan Ctrl+C untuk berhenti.");

        $offset = (int) Setting::get('telegram_update_offset', 0);

        do {
            $updates = $tg->getUpdates($offset);

            foreach ($updates as $update) {
                $offset = max($offset, ((int) $update['update_id']) + 1);

                try {
                    $handler->handle($update);
                } catch (\Throwable $e) {
                    $this->error('Gagal memproses update: '.$e->getMessage());
                    report($e);
                }

                Setting::set('telegram_update_offset', $offset);
            }
        } while (! $this->option('once'));

        return self::SUCCESS;
    }
}
