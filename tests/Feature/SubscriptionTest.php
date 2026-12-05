<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        Setting::set('subscription_price', 100_000);
        Setting::set('subscription_months', 12);
        Setting::set('subscription_bank_info', 'BCA 123 a.n. Tes');
    }

    private function registerPaid(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->post('/register', array_merge([
            'name' => 'Calon Member',
            'email' => 'calon@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ], $overrides));
    }

    public function test_registrasi_berbayar_membuat_akun_pending_dan_pembayaran(): void
    {
        $this->registerPaid()->assertRedirect(route('login'));

        $user = User::where('email', 'calon@example.com')->firstOrFail();
        $this->assertSame('pending', $user->status);
        $this->assertGuest();

        $payment = Payment::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('registration', $payment->type);
        $this->assertSame('pending', $payment->status);
        $this->assertEqualsWithDelta(100_000, (float) $payment->amount_final, 0.001);
        Storage::assertExists($payment->proof_path);
    }

    public function test_registrasi_tanpa_bukti_ditolak(): void
    {
        $this->post('/register', [
            'name' => 'Tanpa Bukti',
            'email' => 'tanpabukti@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('proof');

        $this->assertDatabaseMissing('users', ['email' => 'tanpabukti@example.com']);
    }

    public function test_voucher_persen_mengurangi_total(): void
    {
        Voucher::create(['code' => 'HEMAT50', 'discount_type' => 'percent', 'discount_value' => 50, 'is_active' => true]);

        $this->registerPaid(['voucher_code' => 'hemat50']); // case-insensitive

        $payment = Payment::firstOrFail();
        $this->assertEqualsWithDelta(50_000, (float) $payment->discount_amount, 0.001);
        $this->assertEqualsWithDelta(50_000, (float) $payment->amount_final, 0.001);
        $this->assertSame('HEMAT50', $payment->voucher_code);
    }

    public function test_voucher_tidak_valid_menggagalkan_daftar(): void
    {
        $this->registerPaid(['voucher_code' => 'NGASAL'])
            ->assertSessionHasErrors('voucher_code');

        $this->assertDatabaseMissing('users', ['email' => 'calon@example.com']);
    }

    public function test_cek_voucher_endpoint(): void
    {
        Voucher::create(['code' => 'POTONG10RB', 'discount_type' => 'fixed', 'discount_value' => 10_000, 'is_active' => true]);

        $this->postJson('/voucher/cek', ['code' => 'POTONG10RB'])
            ->assertOk()
            ->assertJson(['valid' => true, 'discount' => 10_000, 'final' => 90_000]);

        $this->postJson('/voucher/cek', ['code' => 'ZONK'])
            ->assertOk()
            ->assertJson(['valid' => false]);
    }

    public function test_user_pending_diarahkan_ke_halaman_langganan(): void
    {
        $user = User::factory()->create(['status' => 'pending']);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('langganan'));
        $this->actingAs($user)->get('/transaksi')->assertRedirect(route('langganan'));
        $this->actingAs($user)->get('/langganan')->assertOk();
    }

    public function test_langganan_kedaluwarsa_diblokir(): void
    {
        $user = User::factory()->create(['status' => 'active', 'active_until' => now()->subDay()->toDateString()]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('langganan'));
    }

    public function test_admin_menyetujui_pembayaran_mengaktifkan_akun(): void
    {
        Voucher::create(['code' => 'HEMAT50', 'discount_type' => 'percent', 'discount_value' => 50, 'is_active' => true, 'used_count' => 0]);
        $this->registerPaid(['voucher_code' => 'HEMAT50']);

        $admin = User::factory()->create(['is_admin' => true, 'status' => 'active']);
        $payment = Payment::firstOrFail();

        $this->actingAs($admin)
            ->post("/admin/pembayaran/{$payment->id}/setujui")
            ->assertRedirect(route('admin.pembayaran'));

        $user = $payment->user->fresh();
        $this->assertSame('active', $user->status);
        $this->assertSame(
            now()->addMonths(12)->toDateString(),
            $user->active_until->toDateString(),
        );
        $this->assertSame(1, Voucher::where('code', 'HEMAT50')->value('used_count'));
        $this->assertSame('approved', $payment->fresh()->status);

        // Setelah aktif, user bisa masuk aplikasi.
        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_admin_menolak_pendaftaran(): void
    {
        $this->registerPaid();

        $admin = User::factory()->create(['is_admin' => true, 'status' => 'active']);
        $payment = Payment::firstOrFail();

        $this->actingAs($admin)->post("/admin/pembayaran/{$payment->id}/tolak", [
            'admin_note' => 'Bukti tidak terbaca',
        ]);

        $this->assertSame('rejected', $payment->fresh()->status);
        $this->assertSame('rejected', $payment->user->fresh()->status);
        $this->assertSame('Bukti tidak terbaca', $payment->fresh()->admin_note);
    }

    public function test_halaman_admin_terlarang_untuk_user_biasa(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        $this->actingAs($user)->get('/admin/pembayaran')->assertForbidden();
        $this->actingAs($user)->get('/admin/pengguna')->assertForbidden();
        $this->actingAs($user)->get('/admin/pengaturan')->assertForbidden();
    }

    public function test_perpanjangan_menambah_masa_aktif_dari_sisa(): void
    {
        $user = User::factory()->create([
            'status' => 'active',
            'active_until' => now()->addMonths(2)->toDateString(),
        ]);

        $this->actingAs($user)->post('/langganan', [
            'proof' => UploadedFile::fake()->image('bukti-perpanjang.jpg'),
        ])->assertRedirect(route('langganan'));

        $payment = Payment::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('renewal', $payment->type);

        $admin = User::factory()->create(['is_admin' => true, 'status' => 'active']);
        $this->actingAs($admin)->post("/admin/pembayaran/{$payment->id}/setujui");

        // 2 bulan tersisa + 12 bulan = 14 bulan dari sekarang.
        $this->assertSame(
            now()->addMonths(14)->toDateString(),
            $user->fresh()->active_until->toDateString(),
        );
    }

    public function test_mode_gratis_langsung_aktif(): void
    {
        Setting::set('subscription_price', 0);

        $this->post('/register', [
            'name' => 'Gratisan',
            'email' => 'gratis@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('active', User::where('email', 'gratis@example.com')->value('status'));
    }
}
