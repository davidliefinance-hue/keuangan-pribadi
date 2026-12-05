<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\Telegram\TelegramClient;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Pasang / lepas / cek webhook Telegram untuk server yang sudah live (HTTPS).
 */
class TelegramWebhookCommand extends Command
{
    protected $signature = 'telegram:webhook {action=set : set|delete|info}';

    protected $description = 'Kelola webhook Telegram (set / delete / info)';

    public function handle(TelegramClient $tg): int
    {
        if (! $tg->isConfigured()) {
            $this->error('Token bot belum diisi. Buka Admin → Pengaturan Langganan → bagian Telegram.');

            return self::FAILURE;
        }

        return match ($this->argument('action')) {
            'set' => $this->set($tg),
            'delete' => $this->delete($tg),
            'info' => $this->info_($tg),
            default => tap(self::FAILURE, fn () => $this->error('Aksi harus: set, delete, atau info.')),
        };
    }

    private function set(TelegramClient $tg): int
    {
        $url = rtrim(config('app.url'), '/').'/telegram/webhook';

        if (! Str::startsWith($url, 'https://')) {
            $this->error("Telegram mewajibkan HTTPS. APP_URL sekarang: {$url}");
            $this->line('Perbaiki APP_URL di .env menjadi https://domain-anda.com lalu ulangi.');

            return self::FAILURE;
        }

        // Secret dibuat sekali, dipakai untuk memverifikasi tiap request Telegram.
        $secret = (string) Setting::get('telegram_webhook_secret', '');

        if ($secret === '') {
            $secret = Str::random(48);
            Setting::set('telegram_webhook_secret', $secret);
        }

        $result = $tg->api('setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => json_encode(['message', 'callback_query']),
            'drop_pending_updates' => true,
        ]);

        if ($result === null) {
            $this->error('Telegram menolak pemasangan webhook. Pastikan domain dapat diakses publik & sertifikat HTTPS valid.');

            return self::FAILURE;
        }

        $me = $tg->getMe();
        $this->info("✅ Webhook aktif di {$url}");
        $this->line('Bot: @'.($me['username'] ?? '-'));

        return self::SUCCESS;
    }

    private function delete(TelegramClient $tg): int
    {
        $tg->api('deleteWebhook', ['drop_pending_updates' => false]);
        $this->info('Webhook dilepas. Gunakan `php artisan telegram:poll` bila ingin mode polling.');

        return self::SUCCESS;
    }

    private function info_(TelegramClient $tg): int
    {
        $info = $tg->api('getWebhookInfo');

        if (! $info) {
            $this->error('Tidak dapat mengambil info webhook.');

            return self::FAILURE;
        }

        $this->line('URL              : '.($info['url'] ?: '(kosong — mode polling)'));
        $this->line('Pending updates  : '.($info['pending_update_count'] ?? 0));

        if (! empty($info['last_error_message'])) {
            $this->warn('Error terakhir   : '.$info['last_error_message']);
        }

        return self::SUCCESS;
    }
}
