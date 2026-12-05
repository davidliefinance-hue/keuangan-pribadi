<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\Telegram\TelegramUpdateHandler;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TelegramWebhookController extends Controller
{
    /**
     * Endpoint webhook Telegram. Dilindungi secret token yang hanya diketahui
     * Telegram (dikirim di header X-Telegram-Bot-Api-Secret-Token).
     */
    public function __invoke(Request $request, TelegramUpdateHandler $handler): Response
    {
        $secret = (string) Setting::get('telegram_webhook_secret', '');

        if ($secret === '' || ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))) {
            abort(403);
        }

        $handler->handle($request->all());

        // Telegram hanya butuh 200 OK.
        return response('', 200);
    }
}
