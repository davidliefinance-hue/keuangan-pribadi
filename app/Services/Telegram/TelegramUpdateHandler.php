<?php

namespace App\Services\Telegram;

use App\Models\Category;
use App\Models\TelegramDraft;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\PendingTransactionResolver;
use App\Services\ReceiptOcrService;
use Carbon\Carbon;

/**
 * State machine percakapan bot nota:
 *   foto → (OCR) nominal → jenis (pemasukan/pengeluaran) → pos → tanggal → konfirmasi → Transaction.
 * Transport-agnostik: dipakai oleh webhook maupun long polling.
 *
 * Teks bebas yang bukan bagian dari alur nota diteruskan ke asisten AI.
 */
class TelegramUpdateHandler
{
    public function __construct(
        private readonly TelegramClient $tg,
        private readonly ReceiptOcrService $ocr,
        private readonly AiAssistant $ai,
        private readonly AiUsageTracker $usage,
        private readonly PendingTransactionResolver $resolver,
    ) {}

    public function handle(array $update): void
    {
        if (isset($update['callback_query'])) {
            $this->onCallback($update['callback_query']);

            return;
        }

        if (isset($update['message'])) {
            $this->onMessage($update['message']);
        }
    }

    // ------------------------------------------------------------- pesan masuk

    private function onMessage(array $msg): void
    {
        $chatId = (string) ($msg['chat']['id'] ?? '');

        if ($chatId === '') {
            return;
        }

        $text = trim($msg['text'] ?? '');
        $user = User::where('telegram_chat_id', $chatId)->first();

        // /start [kode]
        if (str_starts_with($text, '/start')) {
            $code = strtoupper(trim(substr($text, 6)));

            if ($user) {
                $this->tg->send($chatId, "👋 Halo kembali, <b>{$user->name}</b>!\n\n".$this->helpText());
            } elseif ($code !== '') {
                $this->tryLink($chatId, $code);
            } else {
                $this->tg->send($chatId,
                    "👋 Selamat datang di bot <b>Keuangan Pribadi</b>!\n\n".
                    "Akun Telegram ini belum terhubung. Caranya:\n".
                    "1. Login ke aplikasi web\n".
                    "2. Buka menu <b>Hubungkan Telegram</b>\n".
                    "3. Kirim kode 8 karakter yang muncul ke sini");
            }

            return;
        }

        // Belum terhubung: satu-satunya yang diterima adalah kode hubung.
        if (! $user) {
            if (preg_match('/^[A-Z0-9]{8}$/', strtoupper($text))) {
                $this->tryLink($chatId, strtoupper($text));
            } else {
                $this->tg->send($chatId,
                    "🔒 Akun belum terhubung. Buka menu <b>Hubungkan Telegram</b> di aplikasi web, lalu kirim kode 8 karakternya ke sini.");
            }

            return;
        }

        if (! $user->hasActiveSubscription()) {
            $this->tg->send($chatId, "⛔ Langganan Anda tidak aktif. Perpanjang dulu lewat aplikasi web (menu Langganan Saya).");

            return;
        }

        // Perintah teks
        if ($text === '/batal') {
            TelegramDraft::where('chat_id', $chatId)->delete();
            $this->tg->send($chatId, '❌ Dibatalkan. Kirim foto nota kapan saja untuk mulai lagi.');

            return;
        }

        if ($text === '/status') {
            $masa = $user->active_until ? 'aktif s/d '.$user->active_until->format('d/m/Y') : 'aktif tanpa batas';
            $this->tg->send($chatId, "👤 Terhubung sebagai <b>{$user->name}</b> ({$masa}).");

            return;
        }

        if (in_array($text, ['/bantuan', '/help'], true)) {
            $this->tg->send($chatId, $this->helpText());

            return;
        }

        if ($text === '/reset') {
            $this->ai->resetConversation($user, 'telegram');
            $this->tg->send($chatId, '🧹 Obrolan dengan asisten dimulai dari awal.');

            return;
        }

        if (str_starts_with($text, '/analisa')) {
            $this->askAi($user, $chatId, 'Buatkan analisa kondisi keuangan saya bulan ini.');

            return;
        }

        // Foto nota (photo atau document bertipe gambar)
        $fileId = null;

        if (! empty($msg['photo'])) {
            $largest = end($msg['photo']);
            $fileId = $largest['file_id'] ?? null;
        } elseif (! empty($msg['document']) && str_starts_with($msg['document']['mime_type'] ?? '', 'image/')) {
            $fileId = $msg['document']['file_id'];
        }

        if ($fileId) {
            $this->onPhoto($user, $chatId, $fileId);

            return;
        }

        // Teks biasa: tergantung langkah draft yang sedang berjalan.
        $draft = TelegramDraft::where('chat_id', $chatId)->first();

        if (! $draft) {
            // Angka murni = pencatatan cepat tanpa nota. Pengecekan sengaja ketat
            // (hanya digit dan pemisah) supaya kalimat seperti "pengeluaran bulan 7"
            // tidak salah tafsir menjadi nominal.
            if (preg_match('/^[\d.,\s]+$/', $text)) {
                $amount = (float) preg_replace('/[^0-9]/', '', $text);

                if ($amount >= 1) {
                    $draft = TelegramDraft::create([
                        'user_id' => $user->id,
                        'chat_id' => $chatId,
                        'step' => 'amount',
                        'amount' => $amount,
                    ]);

                    $this->onAmountText($draft, 'ok');

                    return;
                }
            }

            if ($text === '') {
                $this->tg->send($chatId,
                    "📸 Kirim <b>foto nota</b> untuk mencatat transaksi, ketik nominalnya saja (contoh: 125000), atau tanyakan apa saja soal keuangan Anda. Ketik /bantuan untuk panduan.");

                return;
            }

            // Sisanya: pertanyaan bebas untuk asisten AI.
            $this->askAi($user, $chatId, $text);

            return;
        }

        match ($draft->step) {
            'amount' => $this->onAmountText($draft, $text),
            'date' => $this->onDateText($draft, $text),
            default => $this->tg->send($chatId, 'Gunakan tombol pada pesan sebelumnya, atau ketik /batal untuk mengulang.'),
        };
    }

    private function onPhoto(User $user, string $chatId, string $fileId): void
    {
        $this->tg->send($chatId, '🧾 Nota diterima — sedang dibaca…');

        $bytes = $this->tg->downloadFile($fileId);
        $result = $bytes !== null
            ? $this->ocr->extractAmount($bytes)
            : ['amount' => null, 'text' => null];

        TelegramDraft::updateOrCreate(
            ['chat_id' => $chatId],
            [
                'user_id' => $user->id,
                'step' => 'amount',
                'amount' => $result['amount'],
                'trx_type' => null,
                'category_id' => null,
                'date' => null,
                'ocr_text' => $result['text'] ? mb_substr($result['text'], 0, 2000) : null,
            ],
        );

        if ($result['amount'] !== null) {
            $this->tg->send($chatId,
                '💡 Total terbaca: <b>'.rupiah($result['amount'])."</b>\n\n".
                "Balas <b>OK</b> jika benar, atau ketik nominal yang benar (contoh: 125000).");
        } else {
            $this->tg->send($chatId,
                "Totalnya tidak terbaca otomatis. Ketik nominalnya dalam angka (contoh: 125000).");
        }
    }

    private function onAmountText(TelegramDraft $draft, string $text): void
    {
        if (strtolower($text) !== 'ok') {
            $amount = (float) preg_replace('/[^0-9]/', '', $text);

            if ($amount < 1) {
                $this->tg->send($draft->chat_id, 'Nominal tidak valid — ketik angka saja, contoh: 125000.');

                return;
            }

            $draft->update(['amount' => $amount]);
        } elseif ($draft->amount === null) {
            $this->tg->send($draft->chat_id, 'Ketik nominalnya dulu dalam angka, contoh: 125000.');

            return;
        }

        $draft->update(['step' => 'type']);

        $this->tg->send(
            $draft->chat_id,
            '💰 <b>'.rupiah($draft->fresh()->amount).'</b> — ini transaksi apa?',
            [[
                ['text' => '📥 Pemasukan', 'callback_data' => 't:in'],
                ['text' => '📤 Pengeluaran', 'callback_data' => 't:out'],
            ]],
        );
    }

    private function onDateText(TelegramDraft $draft, string $text): void
    {
        if (strtolower($text) === 'ok') {
            $date = now()->startOfDay();
        } elseif (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $text, $m)) {
            if (! checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                $this->tg->send($draft->chat_id, 'Tanggal tidak valid. Format: DD-MM-YYYY, contoh: 28-07-2026.');

                return;
            }

            $date = Carbon::create((int) $m[3], (int) $m[2], (int) $m[1]);
        } else {
            $this->tg->send($draft->chat_id, 'Balas <b>OK</b> untuk hari ini, atau ketik tanggal DD-MM-YYYY (contoh: 28-07-2026).');

            return;
        }

        $draft->update(['date' => $date->toDateString(), 'step' => 'confirm']);
        $this->sendConfirmation($draft->fresh());
    }

    // ------------------------------------------------------------- tombol inline

    private function onCallback(array $cb): void
    {
        $this->tg->answerCallback($cb['id'] ?? '');

        $chatId = (string) ($cb['message']['chat']['id'] ?? '');
        $data = (string) ($cb['data'] ?? '');

        if ($chatId === '' || $data === '') {
            return;
        }

        $user = User::where('telegram_chat_id', $chatId)->first();

        if (! $user || ! $user->hasActiveSubscription()) {
            return;
        }

        [$action, $value] = array_pad(explode(':', $data, 2), 2, null);

        // Konfirmasi usulan asisten AI tidak bergantung pada draft nota,
        // jadi ditangani sebelum pemeriksaan draft di bawah.
        if ($action === 'ai') {
            [$verb, $id] = array_pad(explode(':', (string) $value, 2), 2, null);

            $result = $verb === 'ok'
                ? $this->resolver->approve($user, (int) $id)
                : $this->resolver->reject($user, (int) $id);

            $this->tg->send($chatId, ($result['ok'] ? '✅ ' : '⚠️ ').$result['message']);

            return;
        }

        $draft = TelegramDraft::where('chat_id', $chatId)->first();

        if (! $draft) {
            $this->tg->send($chatId, 'Sesi sudah berakhir — kirim foto nota lagi untuk mulai.');

            return;
        }

        match ($action) {
            't' => $this->chooseType($user, $draft, $value),
            'g' => $this->showLeaves($user, $draft, (int) $value),
            'b' => $this->showGroups($user, $draft),
            'c' => $this->chooseCategory($user, $draft, (int) $value),
            'save' => $this->saveTransaction($user, $draft),
            'cancel' => $this->cancelDraft($draft),
            default => null,
        };
    }

    private function chooseType(User $user, TelegramDraft $draft, ?string $value): void
    {
        if ($value === 'in') {
            $draft->update(['trx_type' => 'in', 'step' => 'category']);

            // Pemasukan: leaf tanpa pos induk — langsung tampilkan daftarnya.
            $leaves = Category::withoutGlobalScopes()
                ->where('user_id', $user->id)
                ->where('type', 'income')
                ->where('is_group', false)->where('is_active', true)
                ->orderBy('sort_order')->get();

            $this->tg->send($draft->chat_id, '📥 Pemasukan — pilih kategorinya:', $this->keyboardFor($leaves, 'c'));

            return;
        }

        $draft->update(['trx_type' => 'out', 'step' => 'group']);
        $this->showGroups($user, $draft);
    }

    private function showGroups(User $user, TelegramDraft $draft): void
    {
        $draft->update(['step' => 'group']);

        $groups = Category::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->whereIn('type', ['expense', 'debt', 'investment'])
            ->where('is_group', true)->where('is_active', true)
            ->orderBy('sort_order')->get();

        $this->tg->send($draft->chat_id, '📤 Pengeluaran — pilih pos-nya dulu:', $this->keyboardFor($groups, 'g'));
    }

    private function showLeaves(User $user, TelegramDraft $draft, int $groupId): void
    {
        $group = Category::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('is_group', true)
            ->find($groupId);

        if (! $group) {
            $this->showGroups($user, $draft);

            return;
        }

        $draft->update(['step' => 'category']);

        $leaves = Category::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('parent_id', $group->id)
            ->where('is_group', false)->where('is_active', true)
            ->orderBy('sort_order')->get();

        $keyboard = $this->keyboardFor($leaves, 'c');
        $keyboard[] = [['text' => '⬅️ Pos lain', 'callback_data' => 'b:0']];

        $this->tg->send($draft->chat_id, "Pos <b>{$group->name}</b> — pilih kategorinya:", $keyboard);
    }

    private function chooseCategory(User $user, TelegramDraft $draft, int $categoryId): void
    {
        $category = Category::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('is_group', false)
            ->find($categoryId);

        if (! $category) {
            $this->tg->send($draft->chat_id, 'Kategori tidak ditemukan — pilih lagi lewat tombol.');

            return;
        }

        $draft->update(['category_id' => $category->id, 'step' => 'date']);

        $this->tg->send($draft->chat_id,
            "📅 Tanggal transaksinya?\n\nBalas <b>OK</b> untuk hari ini (".now()->format('d/m/Y').'), '.
            'atau ketik tanggal lain dengan format DD-MM-YYYY (contoh: 28-07-2026).');
    }

    private function sendConfirmation(TelegramDraft $draft): void
    {
        $category = Category::withoutGlobalScopes()->find($draft->category_id);
        $pos = $category?->parent_id
            ? Category::withoutGlobalScopes()->find($category->parent_id)?->name.' › '
            : '';

        $this->tg->send(
            $draft->chat_id,
            "📋 <b>Konfirmasi Transaksi</b>\n\n".
            '• Jenis: '.($draft->trx_type === 'in' ? 'Pemasukan' : 'Pengeluaran')."\n".
            "• Kategori: {$pos}{$category?->name}\n".
            '• Nominal: <b>'.rupiah($draft->amount)."</b>\n".
            '• Tanggal: '.$draft->date->format('d/m/Y'),
            [[
                ['text' => '✅ Simpan', 'callback_data' => 'save:1'],
                ['text' => '❌ Batal', 'callback_data' => 'cancel:1'],
            ]],
        );
    }

    private function saveTransaction(User $user, TelegramDraft $draft): void
    {
        if ($draft->step !== 'confirm' || ! $draft->amount || ! $draft->category_id || ! $draft->date) {
            $this->tg->send($draft->chat_id, 'Data belum lengkap — ketik /batal lalu kirim ulang foto nota.');

            return;
        }

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'category_id' => $draft->category_id,
            'date' => $draft->date->toDateString(),
            'amount' => $draft->amount,
            'note' => 'Via Telegram (nota)',
        ]);

        $draft->delete();

        $this->tg->send($draft->chat_id,
            '✅ <b>Tersimpan!</b> '.rupiah($transaction->amount).' pada '.$transaction->date->format('d/m/Y').
            ".\nLihat di aplikasi: menu Transaksi. Kirim foto nota berikutnya kapan saja 📸");
    }

    private function cancelDraft(TelegramDraft $draft): void
    {
        $chatId = $draft->chat_id;
        $draft->delete();
        $this->tg->send($chatId, '❌ Dibatalkan. Kirim foto nota kapan saja untuk mulai lagi.');
    }

    // ------------------------------------------------------------- asisten AI

    private function askAi(User $user, string $chatId, string $question): void
    {
        if (! $this->ai->isConfigured()) {
            $this->tg->send($chatId,
                "🤖 Asisten AI belum diaktifkan oleh pengelola aplikasi.\n\n".
                'Sementara ini kirim foto nota atau ketik nominal untuk mencatat transaksi.');

            return;
        }

        if (! $this->usage->hasQuota($user)) {
            $this->tg->send($chatId,
                '🤖 Jatah tanya-jawab asisten bulan ini sudah habis ('.$this->usage->quotaPerMonth()." pertanyaan).\n\n".
                'Jatah baru terbuka awal bulan depan. Pencatatan transaksi tetap bisa dipakai seperti biasa.');

            return;
        }

        $this->tg->api('sendChatAction', ['chat_id' => $chatId, 'action' => 'typing']);

        try {
            $result = $this->ai->chat($user, 'telegram', $question);
        } catch (\Throwable $e) {
            report($e);
            $this->tg->send($chatId, '⚠️ Asisten sedang tidak bisa dihubungi. Coba lagi beberapa saat lagi.');

            return;
        }

        $this->tg->sendLong($chatId, $this->toTelegramHtml($result['reply']));

        // Usulan transaksi dikirim terpisah supaya tiap usulan punya tombolnya sendiri.
        foreach ($result['pending'] as $pending) {
            $this->tg->send(
                $chatId,
                "📝 <b>Usulan pencatatan</b>\n".e($this->resolver->describe($pending))."\n\nSimpan?",
                [[
                    ['text' => '✅ Simpan', 'callback_data' => "ai:ok:{$pending->id}"],
                    ['text' => '❌ Batal', 'callback_data' => "ai:no:{$pending->id}"],
                ]],
            );
        }
    }

    /**
     * Telegram memakai subset HTML, sedangkan model menulis dengan gaya Markdown.
     * Escape dulu seluruh teks, baru pola tebal dan miring diubah jadi tag —
     * urutan ini penting agar karakter < & > dari model tidak merusak pesan.
     */
    private function toTelegramHtml(string $text): string
    {
        $html = e($text);

        $html = preg_replace('/\*\*(.+?)\*\*/su', '<b>$1</b>', $html);
        $html = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/su', '<i>$1</i>', $html);
        $html = preg_replace('/^#{1,6}\s*(.+)$/mu', '<b>$1</b>', $html);
        $html = preg_replace('/^\s*[-–]\s+/mu', '• ', $html);

        return $html;
    }

    // ------------------------------------------------------------- util

    private function tryLink(string $chatId, string $code): void
    {
        $user = User::where('telegram_link_code', $code)->first();

        if (! $user) {
            $this->tg->send($chatId, '❌ Kode tidak dikenal. Buat kode baru di menu <b>Hubungkan Telegram</b> aplikasi web, lalu kirim ke sini.');

            return;
        }

        if (! $user->hasActiveSubscription()) {
            $this->tg->send($chatId, '⛔ Langganan akun ini belum aktif — aktifkan dulu lewat aplikasi web.');

            return;
        }

        $user->update([
            'telegram_chat_id' => $chatId,
            'telegram_link_code' => null,
        ]);

        $this->tg->send($chatId,
            "✅ Terhubung sebagai <b>{$user->name}</b>!\n\n".$this->helpText());
    }

    /** @return array<int, array<int, array{text: string, callback_data: string}>> */
    private function keyboardFor($categories, string $prefix): array
    {
        return array_chunk(
            $categories->map(fn ($c) => ['text' => $c->name, 'callback_data' => "{$prefix}:{$c->id}"])->all(),
            2,
        );
    }

    private function helpText(): string
    {
        return "📸 <b>Mencatat transaksi</b>\n".
            "1. Foto nota belanja, kirim ke sini\n".
            "2. Bot membaca totalnya — koreksi bila perlu\n".
            "3. Pilih Pemasukan/Pengeluaran lalu pos-nya\n".
            "4. Tentukan tanggal, lalu ✅ Simpan\n\n".
            "Tanpa nota? Ketik nominalnya saja, contoh: <code>125000</code>\n\n".
            "💬 <b>Tanya asisten</b>\n".
            "Ketik pertanyaan apa saja, misalnya:\n".
            "• <i>Bulan ini boros di mana?</i>\n".
            "• <i>Pengeluaran makanan bulan lalu berapa?</i>\n".
            "• <i>Apakah cicilan saya masih aman?</i>\n".
            "• <i>Catat belanja bulanan 350rb kemarin</i>\n\n".
            "Perintah: /analisa • /status • /batal • /reset • /bantuan";
    }
}
