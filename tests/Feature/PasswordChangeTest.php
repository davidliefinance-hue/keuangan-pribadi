<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_mengubah_kata_sandi_sendiri(): void
    {
        $user = User::factory()->create(['password' => Hash::make('lama12345')]);

        $this->actingAs($user)->get('/ubah-kata-sandi')->assertOk();

        $this->actingAs($user)->put('/ubah-kata-sandi', [
            'current_password' => 'lama12345',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertRedirect(route('kata-sandi.edit'));

        $this->assertTrue(Hash::check('baru12345', $user->fresh()->password));

        // Login dengan kata sandi baru berhasil.
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'baru12345'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_kata_sandi_lama_salah_ditolak(): void
    {
        $user = User::factory()->create(['password' => Hash::make('lama12345')]);

        $this->actingAs($user)->put('/ubah-kata-sandi', [
            'current_password' => 'salah-total',
            'password' => 'baru12345',
            'password_confirmation' => 'baru12345',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('lama12345', $user->fresh()->password));
    }

    public function test_kata_sandi_baru_harus_beda_dan_terkonfirmasi(): void
    {
        $user = User::factory()->create(['password' => Hash::make('lama12345')]);

        // Sama dengan lama → ditolak.
        $this->actingAs($user)->put('/ubah-kata-sandi', [
            'current_password' => 'lama12345',
            'password' => 'lama12345',
            'password_confirmation' => 'lama12345',
        ])->assertSessionHasErrors('password');

        // Konfirmasi tidak cocok → ditolak.
        $this->actingAs($user)->put('/ubah-kata-sandi', [
            'current_password' => 'lama12345',
            'password' => 'baru12345',
            'password_confirmation' => 'beda12345',
        ])->assertSessionHasErrors('password');
    }

    public function test_admin_mereset_kata_sandi_pengguna(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['password' => Hash::make('lama12345')]);

        $this->actingAs($admin)->put("/admin/pengguna/{$user->id}", [
            'status' => 'active',
            'active_until' => '',
            'is_admin' => 0,
            'password' => 'resetadmin99',
        ])->assertRedirect(route('admin.pengguna'));

        $this->assertTrue(Hash::check('resetadmin99', $user->fresh()->password));
    }

    public function test_admin_kosongkan_password_tidak_mengubah(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create(['password' => Hash::make('lama12345')]);

        $this->actingAs($admin)->put("/admin/pengguna/{$user->id}", [
            'status' => 'active',
            'active_until' => '',
            'is_admin' => 0,
            'password' => '',
        ]);

        $this->assertTrue(Hash::check('lama12345', $user->fresh()->password));
    }
}
