<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckupSessionFactory;
use App\Services\UserProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;

    private User $userB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userA = User::factory()->create();
        $this->userB = User::factory()->create();

        $provisioner = app(UserProvisioner::class);
        $provisioner->provision($this->userA);
        $provisioner->provision($this->userB);
    }

    public function test_transaksi_antar_user_terisolasi(): void
    {
        $categoryA = Category::withoutGlobalScopes()
            ->where('user_id', $this->userA->id)
            ->where('is_group', false)
            ->firstOrFail();

        Transaction::withoutGlobalScopes()->create([
            'user_id' => $this->userA->id,
            'category_id' => $categoryA->id,
            'date' => now()->toDateString(),
            'amount' => 123_456,
            'note' => 'rahasia-user-a',
        ]);

        $this->actingAs($this->userB)
            ->get('/transaksi')
            ->assertOk()
            ->assertDontSee('rahasia-user-a');

        $this->actingAs($this->userA)
            ->get('/transaksi')
            ->assertOk()
            ->assertSee('rahasia-user-a');
    }

    public function test_checkup_session_user_lain_404(): void
    {
        $sessionA = app(CheckupSessionFactory::class)->create($this->userA, now()->year);

        $this->actingAs($this->userB)->get("/checkup/{$sessionA->id}/neraca")->assertNotFound();
        $this->actingAs($this->userA)->get("/checkup/{$sessionA->id}/neraca")->assertOk();
    }

    public function test_transaksi_tidak_bisa_memakai_kategori_user_lain(): void
    {
        $categoryA = Category::withoutGlobalScopes()
            ->where('user_id', $this->userA->id)
            ->where('is_group', false)
            ->firstOrFail();

        $this->actingAs($this->userB)
            ->post('/transaksi', [
                'date' => now()->toDateString(),
                'category_id' => $categoryA->id,
                'amount' => 50_000,
            ])
            ->assertSessionHasErrors('category_id');

        $this->assertSame(0, Transaction::withoutGlobalScopes()->where('user_id', $this->userB->id)->count());
    }
}
