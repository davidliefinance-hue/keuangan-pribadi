<?php

namespace App\Services\Telegram;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * Pembungkus Bot API Telegram (mode long polling — tidak butuh URL publik).
 */
class TelegramClient
{
    private string $token;

    public function __construct(?string $token = null)
    {
        $this->token = $token ?? (string) Setting::get('telegram_bot_token', '');
    }

    public function isConfigured(): bool
    {
        return trim($this->token) !== '';
    }

    /** @return array<string, mixed>|null hasil `result` bila ok */
    public function api(string $method, array $params = [], int $timeout = 15): mixed
    {
        $response = Http::timeout($timeout)
            ->post("https://api.telegram.org/bot{$this->token}/{$method}", $params);

        if (! $response->ok() || ! $response->json('ok')) {
            return null;
        }

        return $response->json('result');
    }

    /** @return array<int, array<string, mixed>> */
    public function getUpdates(int $offset): array
    {
        return $this->api('getUpdates', [
            'offset' => $offset,
            'timeout' => 25,
            'allowed_updates' => ['message', 'callback_query'],
        ], 35) ?? [];
    }

    public function send(int|string $chatId, string $text, ?array $inlineKeyboard = null): void
    {
        $params = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ];

        if ($inlineKeyboard !== null) {
            $params['reply_markup'] = json_encode(['inline_keyboard' => $inlineKeyboard]);
        }

        $this->api('sendMessage', $params);
    }

    /**
     * Kirim teks yang mungkin melebihi batas 4096 karakter Telegram.
     * Pemotongan diusahakan jatuh di batas paragraf/baris supaya kalimat utuh;
     * tombol hanya menempel di potongan terakhir.
     */
    public function sendLong(int|string $chatId, string $text, ?array $inlineKeyboard = null): void
    {
        $limit = 3800;
        $chunks = [];
        $rest = trim($text);

        while (mb_strlen($rest) > $limit) {
            $slice = mb_substr($rest, 0, $limit);
            $cut = mb_strrpos($slice, "\n\n") ?: mb_strrpos($slice, "\n") ?: $limit;

            $chunks[] = trim(mb_substr($rest, 0, $cut));
            $rest = ltrim(mb_substr($rest, $cut));
        }

        $chunks[] = $rest;
        $last = count($chunks) - 1;

        foreach ($chunks as $i => $chunk) {
            if ($chunk === '') {
                continue;
            }

            $this->send($chatId, $chunk, $i === $last ? $inlineKeyboard : null);
        }
    }

    public function answerCallback(string $callbackId): void
    {
        $this->api('answerCallbackQuery', ['callback_query_id' => $callbackId]);
    }

    /** Unduh isi berkas (foto) dari server Telegram. */
    public function downloadFile(string $fileId): ?string
    {
        $file = $this->api('getFile', ['file_id' => $fileId]);

        if (! $file || empty($file['file_path'])) {
            return null;
        }

        $response = Http::timeout(30)
            ->get("https://api.telegram.org/file/bot{$this->token}/{$file['file_path']}");

        return $response->ok() ? $response->body() : null;
    }

    public function getMe(): ?array
    {
        return $this->api('getMe');
    }
}
