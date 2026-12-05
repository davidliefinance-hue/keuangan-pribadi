<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FamilyProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrasi_membuat_akun_dan_memprovisi_kategori_default(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'baru@example.com')->firstOrFail();

        $categories = Category::withoutGlobalScopes()->where('user_id', $user->id);
        $this->assertGreaterThan(80, $categories->count(), 'Kategori default harus terprovisi.');
        $this->assertTrue(
            $categories->clone()->where('name', 'Rumah')->where('is_group', true)->exists()
        );
        $this->assertTrue(
            $categories->clone()->where('name', 'Gaji Suami')->where('type', 'income')->exists()
        );

        $this->assertTrue(
            FamilyProfile::withoutGlobalScopes()->where('user_id', $user->id)->exists(),
            'Profil keluarga kosong harus dibuat saat registrasi.'
        );
    }

    public function test_login_dan_logout(): void
    {
        $user = User::factory()->create(['password' => bcrypt('rahasia123')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_halaman_terproteksi_mengarahkan_ke_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/transaksi')->assertRedirect(route('login'));
    }
}
