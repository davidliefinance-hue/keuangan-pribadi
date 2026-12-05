<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Setting;
use App\Models\TelegramDraft;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\PendingTransactionResolver;
use App\Services\ReceiptOcrService;
use App\Services\Telegram\TelegramClient;
use App\Services\Telegram\TelegramUpdateHandler;
use App\Services\UserProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramBotTest extends TestCase
{
    use RefreshDatabase;

    private const CHAT = '55501';

    private User $user;

    private TelegramUpdateHandler $bot;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

        Setting::set('telegram_bot_token', 'TESTTOKEN');

        $this->user = User::factory()->create(['status' => 'active']);
        app(UserProvisioner::class)->provision($this->user);

        $this->bot = new TelegramUpdateHandler(
            new TelegramClient('TESTTOKEN'),
            app(ReceiptOcrService::class),
            app(AiAssistant::class),
            app(AiUsageTracker::class),
            app(PendingTransactionResolver::class),
        );
    }

    private function text(string $text, string $chat = self::CHAT): void
    {
        $this->bot->handle(['message' => ['chat' => ['id' => $chat], 'text' => $text]]);
    }

    private function tap(string $data, string $chat = self::CHAT): void
    {
        $this->bot->handle(['callback_query' => [
            'id' => 'cb1',
            'data' => $data,
            'message' => ['chat' => ['id' => $chat]],
        ]]);
    }

    private function category(string $name): Category
    {
        return Category::withoutGlobalScopes()
            ->where('user_id', $this->user->id)
            ->where('name', $name)
            ->firstOrFail();
    }

    private function link(): void
    {
        $this->user->update(['telegram_link_code' => 'ABCD1234']);
        $this->text('ABCD1234');
        $this->user->refresh();
    }

    public function test_kode_menghubungkan_akun(): void
    {
        $this->link();

        $this->assertSame(self::CHAT, $this->user->telegram_chat_id);
        $this->assertNull($this->user->telegram_link_code);
    }

    public function test_kode_salah_tidak_menghubungkan(): void
    {
        $this->user->update(['telegram_link_code' => 'ABCD1234']);
        $this->text('ZZZZ9999');

        $this->assertNull($this->user->fresh()->telegram_chat_id);
    }

    public function test_akun_tidak_aktif_ditolak_saat_menghubungkan(): void
    {
        $this->user->update(['telegram_link_code' => 'ABCD1234', 'status' => 'pending']);
        $this->text('ABCD1234');

        $this->assertNull($this->user->fresh()->telegram_chat_id);
    }

    public function test_alur_lengkap_pengeluaran_tersimpan(): void
    {
        $this->link();

        $listrik = $this->category('Listrik');
        $utilitas = $this->category('Utilitas');

        // Nominal manual (OCR nonaktif di test) → jenis → pos → kategori → tanggal → simpan.
        $this->text('125000');
        $this->assertSame('type', TelegramDraft::where('chat_id', self::CHAT)->value('step'));

        $this->tap('t:out');
        $this->tap('g:'.$utilitas->id);
        $this->tap('c:'.$listrik->id);
        $this->text('28-07-2026');
        $this->tap('save:1');

        $trx = Transaction::withoutGlobalScopes()->where('user_id', $this->user->id)->firstOrFail();

        $this->assertEqualsWithDelta(125_000, (float) $trx->amount, 0.001);
        $this->assertSame($listrik->id, $trx->category_id);
        $this->assertSame('2026-07-28', $trx->date->toDateString());

        // Draft dibersihkan setelah tersimpan.
        $this->assertSame(0, TelegramDraft::where('chat_id', self::CHAT)->count());
    }

    public function test_pemasukan_langsung_pilih_kategori(): void
    {
        $this->link();

        $gaji = $this->category('Gaji Suami');

        $this->text('9000000');
        $this->tap('t:in');
        $this->tap('c:'.$gaji->id);
        $this->text('OK'); // tanggal hari ini
        $this->tap('save:1');

        $trx = Transaction::withoutGlobalScopes()->where('user_id', $this->user->id)->firstOrFail();

        $this->assertSame($gaji->id, $trx->category_id);
        $this->assertSame(now()->toDateString(), $trx->date->toDateString());
    }

    /**
     * Tombol "OK = hari ini" harus memakai tanggal WIB, bukan UTC.
     *
     * Pukul 01.00 WIB tanggal 7 masih tanggal 6 menurut UTC (18.00). Kalau
     * app.timezone kembali ke UTC, transaksi dini hari tercatat mundur sehari
     * dan tes ini gagal.
     */
    public function test_ok_memakai_tanggal_wib_saat_dini_hari(): void
    {
        $this->travelTo(Carbon::parse('2026-08-06 18:00:00', 'UTC'));

        $this->link();
        $gaji = $this->category('Gaji Suami');

        $this->text('9000000');
        $this->tap('t:in');
        $this->tap('c:'.$gaji->id);
        $this->text('OK');
        $this->tap('save:1');

        $trx = Transaction::withoutGlobalScopes()->where('user_id', $this->user->id)->firstOrFail();

        $this->assertSame('2026-08-07', $trx->date->toDateString());
    }

    public function test_batal_menghapus_draft(): void
    {
        $this->link();
        $this->text('50000');

        $this->assertSame(1, TelegramDraft::where('chat_id', self::CHAT)->count());

        $this->text('/batal');

        $this->assertSame(0, TelegramDraft::where('chat_id', self::CHAT)->count());
        $this->assertSame(0, Transaction::withoutGlobalScopes()->where('user_id', $this->user->id)->count());
    }

    public function test_kategori_user_lain_tidak_bisa_dipilih(): void
    {
        $this->link();

        $lain = User::factory()->create(['status' => 'active']);
        app(UserProvisioner::class)->provision($lain);
        $kategoriLain = Category::withoutGlobalScopes()
            ->where('user_id', $lain->id)->where('is_group', false)->firstOrFail();

        $this->text('75000');
        $this->tap('t:out');
        $this->tap('c:'.$kategoriLain->id);
        $this->tap('save:1');

        $this->assertSame(0, Transaction::withoutGlobalScopes()->where('user_id', $this->user->id)->count());
    }

    public function test_chat_tak_dikenal_tidak_membuat_transaksi(): void
    {
        $this->text('125000', '999999');
        $this->tap('save:1', '999999');

        $this->assertSame(0, Transaction::withoutGlobalScopes()->count());
        $this->assertSame(0, TelegramDraft::count());
    }

    public function test_webhook_menolak_tanpa_secret(): void
    {
        Setting::set('telegram_webhook_secret', 'rahasia-sekali');

        $this->postJson('/telegram/webhook', ['message' => ['chat' => ['id' => self::CHAT], 'text' => '/start']])
            ->assertForbidden();

        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'salah')
            ->postJson('/telegram/webhook', ['message' => ['chat' => ['id' => self::CHAT], 'text' => '/start']])
            ->assertForbidden();

        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'rahasia-sekali')
            ->postJson('/telegram/webhook', ['message' => ['chat' => ['id' => self::CHAT], 'text' => '/start']])
            ->assertOk();
    }

    public function test_ocr_membaca_total_nota(): void
    {
        $ocr = app(ReceiptOcrService::class);

        $nota = "TOKO SEJAHTERA\nBeras 5kg     65.000\nMinyak        35.000\nSubtotal     100.000\nTOTAL        112.500\nTUNAI        150.000\nKEMBALI       37.500";

        $this->assertEqualsWithDelta(112_500, $ocr->parseAmount($nota), 0.001);
    }

    public function test_ocr_abaikan_kembalian_saat_tanpa_kata_total(): void
    {
        $ocr = app(ReceiptOcrService::class);

        $nota = "WARUNG MAKAN\nNasi Goreng   25.000\nEs Teh         5.000\nJumlah        30.000";

        $this->assertEqualsWithDelta(30_000, $ocr->parseAmount($nota), 0.001);
    }
}
