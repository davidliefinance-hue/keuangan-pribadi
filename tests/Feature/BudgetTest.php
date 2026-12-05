<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\User;
use App\Services\UserProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $leaf;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        app(UserProvisioner::class)->provision($this->user);

        $this->leaf = Category::withoutGlobalScopes()
            ->where('user_id', $this->user->id)
            ->where('is_group', false)
            ->firstOrFail();
    }

    public function test_upsert_menyimpan_dan_menghapus_baris_nol(): void
    {
        $this->actingAs($this->user)
            ->put('/anggaran/2026/8', [
                'rows' => [
                    $this->leaf->id => ['amount' => 750000, 'frequency' => 'monthly'],
                ],
            ])
            ->assertRedirect('/anggaran/2026/8');

        $this->assertDatabaseHas('budgets', [
            'user_id' => $this->user->id,
            'category_id' => $this->leaf->id,
            'year' => 2026,
            'month' => 8,
            'amount' => 750000,
        ]);

        // Kirim ulang dengan 0 → baris terhapus.
        $this->actingAs($this->user)
            ->put('/anggaran/2026/8', [
                'rows' => [
                    $this->leaf->id => ['amount' => 0, 'frequency' => 'monthly'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(0, Budget::withoutGlobalScopes()->where('user_id', $this->user->id)->count());
    }

    public function test_anggaran_tahunan_dibagi_12_ke_semua_bulan(): void
    {
        // Total setahun 240 juta → 20 juta per bulan, Januari s/d Desember.
        $this->actingAs($this->user)
            ->put('/anggaran/2026/8', [
                'rows' => [
                    $this->leaf->id => ['amount' => 240_000_000, 'frequency' => 'yearly'],
                ],
            ])
            ->assertRedirect();

        $rows = Budget::withoutGlobalScopes()
            ->where('user_id', $this->user->id)
            ->where('category_id', $this->leaf->id)
            ->where('year', 2026)
            ->orderBy('month')
            ->get();

        $this->assertCount(12, $rows);
        $this->assertSame(range(1, 12), $rows->pluck('month')->all());
        $this->assertEqualsWithDelta(240_000_000, (float) $rows->sum('amount'), 0.001);

        foreach ($rows as $row) {
            $this->assertEqualsWithDelta(20_000_000, (float) $row->amount, 0.001);
            $this->assertSame('yearly', $row->frequency);
        }
    }

    public function test_ganti_tahunan_ke_bulanan_membersihkan_sebaran(): void
    {
        $this->actingAs($this->user)->put('/anggaran/2026/8', [
            'rows' => [$this->leaf->id => ['amount' => 120_000_000, 'frequency' => 'yearly']],
        ]);

        // Ubah jadi bulanan 5 juta di Agustus → sebaran tahunan bulan lain terhapus.
        $this->actingAs($this->user)->put('/anggaran/2026/8', [
            'rows' => [$this->leaf->id => ['amount' => 5_000_000, 'frequency' => 'monthly']],
        ]);

        $rows = Budget::withoutGlobalScopes()
            ->where('user_id', $this->user->id)
            ->where('category_id', $this->leaf->id)
            ->where('year', 2026)
            ->get();

        $this->assertCount(1, $rows);
        $this->assertSame(8, $rows->first()->month);
        $this->assertSame('monthly', $rows->first()->frequency);
        $this->assertEqualsWithDelta(5_000_000, (float) $rows->first()->amount, 0.001);
    }

    public function test_kosongkan_tahunan_menghapus_seluruh_tahun(): void
    {
        $this->actingAs($this->user)->put('/anggaran/2026/8', [
            'rows' => [$this->leaf->id => ['amount' => 120_000_000, 'frequency' => 'yearly']],
        ]);

        $this->actingAs($this->user)->put('/anggaran/2026/8', [
            'rows' => [$this->leaf->id => ['amount' => 0, 'frequency' => 'yearly']],
        ]);

        $this->assertSame(0, Budget::withoutGlobalScopes()->where('user_id', $this->user->id)->count());
    }

    public function test_laporan_anggaran_vs_aktual_terbuka(): void
    {
        $this->actingAs($this->user)
            ->get('/laporan/anggaran-vs-aktual/2026/8')
            ->assertOk()
            ->assertSee('Total Pemasukan');
    }
}
