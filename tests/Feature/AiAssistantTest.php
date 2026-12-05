<?php

namespace Tests\Feature;

use App\Models\AiPendingTransaction;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\FinancialToolset;
use App\Services\Ai\PendingTransactionResolver;
use App\Services\UserProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;

    private User $userB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userA = User::factory()->create(['status' => 'active']);
        $this->userB = User::factory()->create(['status' => 'active']);

        $provisioner = app(UserProvisioner::class);
        $provisioner->provision($this->userA);
        $provisioner->provision($this->userB);
    }

    private function leafFor(User $user): Category
    {
        return Category::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('is_group', false)
            ->where('type', 'expense')
            ->firstOrFail();
    }

    // ------------------------------------------------------ isolasi antar user

    public function test_tool_hanya_membaca_data_pemiliknya(): void
    {
        Transaction::withoutGlobalScopes()->create([
            'user_id' => $this->userA->id,
            'category_id' => $this->leafFor($this->userA)->id,
            'date' => now()->toDateString(),
            'amount' => 777_777,
            'note' => 'rahasia-user-a',
        ]);

        $toolset = app(FinancialToolset::class);

        $rentang = [
            'dari' => now()->startOfMonth()->toDateString(),
            'sampai' => now()->toDateString(),
        ];

        $milikA = $toolset->execute($this->userA, 'daftar_transaksi', $rentang);
        $milikB = $toolset->execute($this->userB, 'daftar_transaksi', $rentang);

        $this->assertStringContainsString('rahasia-user-a', json_encode($milikA));
        $this->assertStringNotContainsString('rahasia-user-a', json_encode($milikB));
    }

    public function test_tool_tidak_meninggalkan_identitas_setelah_dijalankan(): void
    {
        $this->actingAs($this->userB);

        app(FinancialToolset::class)->execute($this->userA, 'daftar_kategori', []);

        // Identitas sesi harus kembali ke user semula, bukan tertinggal di user A.
        $this->assertSame($this->userB->id, Auth::id());
    }

    // ----------------------------------------------------- usulan → transaksi

    public function test_catat_transaksi_tidak_langsung_menyimpan(): void
    {
        $category = $this->leafFor($this->userA);

        $hasil = app(FinancialToolset::class)->execute($this->userA, 'catat_transaksi', [
            'kategori_id' => $category->id,
            'nominal' => 250_000,
            'tanggal' => '2026-08-01',
            'catatan' => 'belanja bulanan',
        ]);

        $this->assertSame('menunggu_konfirmasi', $hasil['status']);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseHas('ai_pending_transactions', [
            'id' => $hasil['id_pengajuan'],
            'user_id' => $this->userA->id,
            'status' => 'pending',
        ]);
    }

    public function test_usulan_menjadi_transaksi_setelah_disetujui(): void
    {
        $pending = AiPendingTransaction::withoutGlobalScopes()->create([
            'user_id' => $this->userA->id,
            'category_id' => $this->leafFor($this->userA)->id,
            'date' => '2026-08-01',
            'amount' => 125_000,
            'note' => 'kopi kantor',
            'status' => 'pending',
        ]);

        $hasil = app(PendingTransactionResolver::class)->approve($this->userA, $pending->id);

        $this->assertTrue($hasil['ok']);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->userA->id,
            'amount' => 125_000,
            'note' => 'kopi kantor',
        ]);
        $this->assertDatabaseHas('ai_pending_transactions', [
            'id' => $pending->id,
            'status' => 'approved',
            'transaction_id' => $hasil['transaction']->id,
        ]);
    }

    public function test_user_lain_tidak_bisa_menyetujui_usulan_bukan_miliknya(): void
    {
        $pending = AiPendingTransaction::withoutGlobalScopes()->create([
            'user_id' => $this->userA->id,
            'category_id' => $this->leafFor($this->userA)->id,
            'date' => '2026-08-01',
            'amount' => 999_000,
            'status' => 'pending',
        ]);

        $hasil = app(PendingTransactionResolver::class)->approve($this->userB, $pending->id);

        $this->assertFalse($hasil['ok']);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseHas('ai_pending_transactions', ['id' => $pending->id, 'status' => 'pending']);
    }

    public function test_usulan_tidak_bisa_disetujui_dua_kali(): void
    {
        $pending = AiPendingTransaction::withoutGlobalScopes()->create([
            'user_id' => $this->userA->id,
            'category_id' => $this->leafFor($this->userA)->id,
            'date' => '2026-08-01',
            'amount' => 50_000,
            'status' => 'pending',
        ]);

        $resolver = app(PendingTransactionResolver::class);
        $resolver->approve($this->userA, $pending->id);
        $kedua = $resolver->approve($this->userA, $pending->id);

        $this->assertFalse($kedua['ok']);
        $this->assertDatabaseCount('transactions', 1);
    }

    // ---------------------------------------------------------------- kuota

    public function test_kuota_nol_berarti_tanpa_batas(): void
    {
        Setting::set('ai_monthly_quota', 0);

        $tracker = app(AiUsageTracker::class);

        $this->assertTrue($tracker->hasQuota($this->userA));
        $this->assertSame(PHP_INT_MAX, $tracker->remaining($this->userA));
    }

    public function test_kuota_habis_setelah_dipakai_sebanyak_jatahnya(): void
    {
        Setting::set('ai_monthly_quota', 2);

        $tracker = app(AiUsageTracker::class);
        $usage = ['input' => 100, 'output' => 50, 'cache_read' => 0, 'cache_write' => 0];

        $tracker->record($this->userA, 'chat_web', 'claude-haiku-4-5', $usage);
        $this->assertTrue($tracker->hasQuota($this->userA));

        $tracker->record($this->userA, 'chat_telegram', 'claude-haiku-4-5', $usage);
        $this->assertFalse($tracker->hasQuota($this->userA));

        // Kuota milik masing-masing user, tidak ikut terpakai.
        $this->assertTrue($tracker->hasQuota($this->userB));
    }

    public function test_analisa_bulanan_tidak_memotong_kuota_chat(): void
    {
        Setting::set('ai_monthly_quota', 1);

        $tracker = app(AiUsageTracker::class);
        $tracker->record($this->userA, 'analisa_bulanan', 'claude-opus-5', [
            'input' => 5000, 'output' => 2000, 'cache_read' => 0, 'cache_write' => 0,
        ]);

        $this->assertTrue($tracker->hasQuota($this->userA));
    }

    public function test_biaya_dihitung_sesuai_harga_model(): void
    {
        $tracker = app(AiUsageTracker::class);

        // 1 juta token masuk + 1 juta keluar pada Haiku 4.5 = $1 + $5.
        $this->assertEqualsWithDelta(6.0, $tracker->cost('claude-haiku-4-5', 1_000_000, 1_000_000), 0.000001);

        // Cache read 0,1× harga input; cache write 1,25×.
        $this->assertEqualsWithDelta(
            0.1 + 1.25,
            $tracker->cost('claude-haiku-4-5', 0, 0, 1_000_000, 1_000_000),
            0.000001,
        );
    }

    // ------------------------------------------------------------- halaman web

    public function test_halaman_asisten_butuh_login(): void
    {
        $this->get('/asisten')->assertRedirect('/login');
    }

    public function test_halaman_asisten_terbuka_untuk_user_aktif(): void
    {
        $this->actingAs($this->userA)->get('/asisten')->assertOk()->assertSee('Asisten Keuangan');
    }

    public function test_kirim_ditolak_saat_api_key_belum_diisi(): void
    {
        Setting::set('anthropic_api_key', '');

        $this->actingAs($this->userA)
            ->postJson('/asisten/kirim', ['pesan' => 'halo'])
            ->assertStatus(503)
            ->assertJson(['ok' => false]);
    }

    public function test_kirim_ditolak_saat_asisten_dimatikan_admin(): void
    {
        Setting::set('anthropic_api_key', 'sk-ant-dummy');
        Setting::set('ai_enabled', false);

        $this->actingAs($this->userA)
            ->postJson('/asisten/kirim', ['pesan' => 'halo'])
            ->assertStatus(503);
    }

    public function test_kirim_ditolak_saat_kuota_habis(): void
    {
        Setting::set('anthropic_api_key', 'sk-ant-dummy');
        Setting::set('ai_enabled', true);
        Setting::set('ai_monthly_quota', 1);

        app(AiUsageTracker::class)->record($this->userA, 'chat_web', 'claude-haiku-4-5', [
            'input' => 10, 'output' => 10, 'cache_read' => 0, 'cache_write' => 0,
        ]);

        $this->actingAs($this->userA)
            ->postJson('/asisten/kirim', ['pesan' => 'halo'])
            ->assertStatus(429);
    }

    public function test_endpoint_setujui_usulan_menolak_milik_user_lain(): void
    {
        $pending = AiPendingTransaction::withoutGlobalScopes()->create([
            'user_id' => $this->userA->id,
            'category_id' => $this->leafFor($this->userA)->id,
            'date' => '2026-08-01',
            'amount' => 300_000,
            'status' => 'pending',
        ]);

        $this->actingAs($this->userB)
            ->postJson("/asisten/usulan/{$pending->id}/setujui")
            ->assertOk()
            ->assertJson(['ok' => false]);

        $this->assertDatabaseCount('transactions', 0);
    }
}
