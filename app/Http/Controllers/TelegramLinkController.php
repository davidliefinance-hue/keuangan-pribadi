<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\TelegramDraft;
use App\Services\Telegram\TelegramClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TelegramLinkController extends Controller
{
    public function show(Request $request, TelegramClient $tg): View
    {
        $user = $request->user();

        return view('telegram.link', [
            'user' => $user,
            'botUsername' => (string) Setting::get('telegram_bot_username', ''),
            'botConfigured' => $tg->isConfigured(),
        ]);
    }

    /** Buat kode hubung baru (8 karakter, sekali pakai). */
    public function generate(Request $request): RedirectResponse
    {
        $request->user()->update([
            'telegram_link_code' => Str::upper(Str::random(8)),
            'telegram_chat_id' => null,
        ]);

        return redirect()->route('telegram.link')
            ->with('success', 'Kode baru dibuat — kirim ke bot Telegram untuk menghubungkan akun.');
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $user = $request->user();

        TelegramDraft::where('user_id', $user->id)->delete();
        $user->update(['telegram_chat_id' => null, 'telegram_link_code' => null]);

        return redirect()->route('telegram.link')
            ->with('success', 'Akun Telegram diputuskan.');
    }
}
