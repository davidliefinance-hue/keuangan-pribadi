<?php

namespace App\Services\Ai;

use Anthropic\Client;
use Anthropic\Messages\CacheControlEphemeral;
use Anthropic\Messages\OutputConfig;
use Anthropic\Messages\OutputConfig\Effort;
use Anthropic\Messages\TextBlockParam;
use Anthropic\Messages\ThinkingConfigAdaptive;
use Anthropic\Messages\Tool;
use Anthropic\Messages\ToolResultBlockParam;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AiPendingTransaction;
use App\Models\Setting;
use App\Models\User;
use RuntimeException;

/**
 * Asisten keuangan berbasis Claude dengan tool use.
 *
 * Alur satu giliran: kirim pesan + definisi tool → bila model meminta tool,
 * jalankan lewat FinancialToolset (terikat ke user ybs) → kirim hasilnya
 * kembali → ulangi sampai model menjawab tanpa memanggil tool lagi.
 */
class AiAssistant
{
    /** Batas putaran tool agar tidak ada loop tak berujung. */
    private const MAX_ROUNDS = 8;

    /** Jumlah pesan riwayat yang dikirim ulang sebagai konteks percakapan. */
    private const HISTORY_LIMIT = 12;

    /** Model yang mendukung adaptive thinking + parameter effort. */
    private const ADAPTIVE_MODELS = ['claude-opus-5', 'claude-sonnet-5', 'claude-opus-4-8'];

    public function __construct(
        private readonly FinancialToolset $toolset,
        private readonly AiUsageTracker $tracker,
    ) {}

    public function isConfigured(): bool
    {
        return (bool) Setting::get('ai_enabled', true)
            && trim((string) Setting::get('anthropic_api_key', '')) !== '';
    }

    public function chatModel(): string
    {
        return (string) Setting::get('ai_model_chat', 'claude-haiku-4-5');
    }

    public function analysisModel(): string
    {
        return (string) Setting::get('ai_model_analysis', 'claude-opus-5');
    }

    // ------------------------------------------------------------------ chat

    /**
     * Satu giliran percakapan. Riwayat disimpan per kanal.
     *
     * @return array{reply: string, pending: \Illuminate\Support\Collection}
     */
    public function chat(User $user, string $channel, string $text): array
    {
        $conversation = $this->conversationFor($user, $channel);

        // reorder() membuang urutan menaik bawaan relasi supaya limit benar-benar
        // mengambil pesan TERBARU, bukan yang paling lama.
        $history = $conversation->messages()
            ->reorder()->latest('id')->limit(self::HISTORY_LIMIT)->get()
            ->reverse()
            ->map(fn (AiMessage $m) => ['role' => $m->role, 'content' => $m->content])
            ->values()
            ->all();

        $messages = [...$history, ['role' => 'user', 'content' => [['type' => 'text', 'text' => $text]]]];

        $since = now();
        $result = $this->run(
            user: $user,
            feature: $channel === 'telegram' ? 'chat_telegram' : 'chat_web',
            model: $this->chatModel(),
            system: $this->systemPrompt(),
            messages: $messages,
            maxTokens: 2000,
        );

        AiMessage::create([
            'ai_conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => [['type' => 'text', 'text' => $text]],
            'display_text' => $text,
        ]);

        AiMessage::create([
            'ai_conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => [['type' => 'text', 'text' => $result['text']]],
            'display_text' => $result['text'],
        ]);

        return [
            'reply' => $result['text'],
            'pending' => AiPendingTransaction::withoutGlobalScopes()
                ->with('category')
                ->where('user_id', $user->id)
                ->where('status', 'pending')
                ->where('created_at', '>=', $since)
                ->get(),
        ];
    }

    public function resetConversation(User $user, string $channel): void
    {
        AiConversation::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('channel', $channel)
            ->whereNull('archived_at')
            ->update(['archived_at' => now()]);
    }

    // -------------------------------------------------------- analisa bulanan

    /**
     * Analisa mendalam satu bulan — dipakai laporan terjadwal awal bulan.
     */
    public function analisaBulanan(User $user, int $year, int $month): string
    {
        $prompt = "Buat analisa keuangan bulanan untuk periode ".nama_bulan($month)." {$year}.\n\n".
            "Susun jawaban dalam struktur berikut, ringkas dan langsung ke inti:\n".
            "1. Kondisi bulan ini dalam 2-3 kalimat (angka utama: pemasukan, pengeluaran, saldo).\n".
            "2. Hal yang perlu diperhatikan — masalah paling nyata beserta angkanya.\n".
            "3. Yang sudah baik — apresiasi singkat bila ada.\n".
            "4. Tiga saran konkret untuk bulan depan, masing-masing satu kalimat dan menyebut angka.\n\n".
            "Bandingkan juga dengan bulan sebelumnya bila datanya ada.";

        $result = $this->run(
            user: $user,
            feature: 'analisa_bulanan',
            model: $this->analysisModel(),
            system: $this->systemPrompt(),
            messages: [['role' => 'user', 'content' => [['type' => 'text', 'text' => $prompt]]]],
            maxTokens: 8000,
        );

        return $result['text'];
    }

    // --------------------------------------------------------------- internal

    /**
     * Loop model ↔ tool. Mengembalikan teks akhir dan mencatat pemakaian token.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @return array{text: string}
     */
    private function run(User $user, string $feature, string $model, string $system, array $messages, int $maxTokens): array
    {
        $client = $this->client();
        $tools = $this->tools();

        $totals = ['input' => 0, 'output' => 0, 'cache_read' => 0, 'cache_write' => 0];
        $finalText = '';

        for ($round = 0; $round < self::MAX_ROUNDS; $round++) {
            $params = [
                'maxTokens' => $maxTokens,
                'messages' => $messages,
                'model' => $model,
                'system' => [
                    TextBlockParam::with(text: $system)
                        ->withCacheControl(CacheControlEphemeral::with()),
                ],
                'tools' => $tools,
            ];

            // Adaptive thinking & effort hanya untuk model yang mendukungnya;
            // Haiku 4.5 menolak kedua parameter tersebut.
            if ($this->supportsAdaptiveThinking($model)) {
                $params['thinking'] = ThinkingConfigAdaptive::with();
                $params['outputConfig'] = OutputConfig::with(
                    effort: $feature === 'analisa_bulanan' ? Effort::HIGH : Effort::LOW,
                );
            }

            $response = $client->messages->create(...$params);

            $usage = $response->usage;
            $totals['input'] += $usage->inputTokens;
            $totals['output'] += $usage->outputTokens;
            $totals['cache_read'] += $usage->cacheReadInputTokens ?? 0;
            $totals['cache_write'] += $usage->cacheCreationInputTokens ?? 0;

            $text = '';
            $toolCalls = [];
            $assistantContent = [];

            foreach ($response->content as $block) {
                $type = $block->type ?? null;

                if ($type === 'text') {
                    $text .= $block->text;
                    $assistantContent[] = ['type' => 'text', 'text' => $block->text];
                } elseif ($type === 'thinking') {
                    // Wajib dikirim balik apa adanya (beserta signature) bila giliran
                    // ini juga memanggil tool, kalau tidak API menolak permintaan.
                    $assistantContent[] = [
                        'type' => 'thinking',
                        'thinking' => $block->thinking,
                        'signature' => $block->signature,
                    ];
                } elseif ($type === 'redacted_thinking') {
                    $assistantContent[] = ['type' => 'redacted_thinking', 'data' => $block->data];
                } elseif ($type === 'tool_use') {
                    $toolCalls[] = $block;
                    $assistantContent[] = [
                        'type' => 'tool_use',
                        'id' => $block->id,
                        'name' => $block->name,
                        'input' => (object) $block->input,
                    ];
                }
            }

            if ($text !== '') {
                $finalText = $text;
            }

            if ($toolCalls === []) {
                break; // model sudah menjawab tanpa meminta tool lagi
            }

            // Jalankan semua tool yang diminta, kirim balik dalam satu pesan user.
            $messages[] = ['role' => 'assistant', 'content' => $assistantContent];

            $results = [];
            foreach ($toolCalls as $call) {
                $output = $this->toolset->execute($user, $call->name, $call->input);

                $results[] = ToolResultBlockParam::with(
                    toolUseID: $call->id,
                    content: json_encode($output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    isError: isset($output['error']),
                );
            }

            $messages[] = ['role' => 'user', 'content' => $results];
        }

        $this->tracker->record($user, $feature, $model, $totals);

        return ['text' => trim($finalText) !== ''
            ? trim($finalText)
            : 'Maaf, saya belum bisa menyusun jawaban untuk pertanyaan itu. Coba tanyakan dengan cara lain.'];
    }

    private function client(): Client
    {
        $key = trim((string) Setting::get('anthropic_api_key', ''));

        if ($key === '') {
            throw new RuntimeException('API key Anthropic belum diisi di Pengaturan Langganan.');
        }

        return new Client(apiKey: $key);
    }

    /** @return array<int, Tool> */
    private function tools(): array
    {
        return array_map(
            fn (array $t) => Tool::with(
                inputSchema: $t['input_schema'],
                name: $t['name'],
                description: $t['description'],
            ),
            $this->toolset->definitions(),
        );
    }

    private function supportsAdaptiveThinking(string $model): bool
    {
        foreach (self::ADAPTIVE_MODELS as $prefix) {
            if (str_starts_with($model, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function conversationFor(User $user, string $channel): AiConversation
    {
        return AiConversation::withoutGlobalScopes()->firstOrCreate([
            'user_id' => $user->id,
            'channel' => $channel,
            'archived_at' => null,
        ]);
    }

    /**
     * Prompt sistem sengaja dibuat identik untuk semua user (tanpa nama atau
     * angka pribadi) supaya cache prefix bisa dipakai bersama lintas akun —
     * data pribadi masuk lewat hasil tool, bukan lewat prompt.
     */
    private function systemPrompt(): string
    {
        return <<<'PROMPT'
        Anda adalah asisten keuangan keluarga di dalam aplikasi "Keuangan Pribadi". Anda membantu satu pengguna memahami kondisi keuangannya sendiri.

        # Cara kerja
        Semua angka harus berasal dari tool, tidak boleh dikira-kira. Jika sebuah pertanyaan butuh data, panggil tool yang sesuai lebih dulu, baru menjawab. Bila hasil tool menunjukkan datanya belum ada, katakan apa adanya dan sebutkan menu mana di aplikasi yang perlu diisi.

        Untuk pertanyaan tentang kondisi bulanan, mulai dari ringkasan_bulanan — hasilnya sudah memuat rasio dan peringatan. Baru gali lebih dalam dengan anggaran_vs_aktual atau daftar_transaksi bila pengguna menanyakan penyebabnya.

        Bila pengguna tidak menyebut periode, gunakan bulan berjalan.

        # Gaya menjawab
        Jawab dalam bahasa Indonesia yang hangat dan sederhana, seperti teman yang paham keuangan — bukan seperti laporan bank. Hindari istilah teknis tanpa penjelasan.

        Jawaban dikirim lewat chat, jadi buat ringkas: langsung ke inti pada kalimat pertama, lalu detail pendukung. Sebutkan angka dalam format Rupiah apa adanya seperti yang diberikan tool. Jangan memakai tabel, dan gunakan poin bertanda "•" hanya bila memang ada beberapa hal setara yang perlu dibandingkan.

        Jangan mengulang seluruh angka yang Anda terima — pilih yang menjawab pertanyaan. Bila ada masalah serius (defisit, cicilan di atas 30% pemasukan, tidak ada tabungan), sampaikan terus terang tanpa menakut-nakuti, dan beri satu langkah konkret yang bisa dilakukan.

        # Batas
        Anda hanya bisa melihat data pengguna yang sedang berbicara dengan Anda. Bila diminta data orang lain, jelaskan bahwa itu tidak mungkin.

        Anda bukan penasihat investasi berlisensi. Boleh menjelaskan konsep dan menghitung kebutuhan dana, tapi jangan merekomendasikan produk investasi tertentu atau menjanjikan imbal hasil. Untuk keputusan besar, sarankan berdiskusi dengan perencana keuangan.

        Jangan pernah menyatakan sebuah transaksi sudah tersimpan kecuali Anda memang menerima konfirmasi bahwa transaksi tersimpan. Tool catat_transaksi hanya mengajukan; persetujuan ada di tangan pengguna.
        PROMPT;
    }
}
