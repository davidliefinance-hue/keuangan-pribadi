<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\UserProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurringTransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        app(UserProvisioner::class)->provision($this->user);
    }

    private function category(string $name): Category
    {
        return Category::withoutGlobalScopes()
            ->where('user_id', $this->user->id)
            ->where('name', $name)
            ->firstOrFail();
    }

    public function test_biaya_berulang_dibagi_mundur_dari_jatuh_tempo(): void
    {
        // Skenario user: asuransi 12 juta jatuh tempo Desember 2026, recurring
        // 12 bulan → dibagi dari Januari s/d Desember 2026.
        $asuransi = $this->category('Asuransi Kesehatan');

        $this->actingAs($this->user)
            ->post('/transaksi', [
                'date' => '2026-12-05',
                'category_id' => $asuransi->id,
                'amount' => 12_000_000,
                'note' => 'Premi tahunan',
                'recurring_months' => 12,
            ])
            ->assertRedirect(route('transaksi.index', ['year' => 2026, 'month' => 1]));

        $rows = Transaction::withoutGlobalScopes()
            ->where('user_id', $this->user->id)
            ->orderBy('date')
            ->get();

        $this->assertCount(12, $rows);
        $this->assertEqualsWithDelta(12_000_000, (float) $rows->sum('amount'), 0.001);

        // Setiap baris 1 juta, Januari s/d Desember tahun yang sama, tanggal 5.
        foreach ($rows as $i => $row) {
            $this->assertEqualsWithDelta(1_000_000, (float) $row->amount, 0.001);
            $this->assertSame(2026, $row->date->year);
            $this->assertSame($i + 1, $row->date->month);
            $this->assertSame(5, $row->date->day);
            $this->assertSame($i + 1, $row->recurring_index);
            $this->assertSame(12, $row->recurring_months);
        }

        // Semua baris satu grup.
        $this->assertSame(1, $rows->pluck('recurring_group')->unique()->count());
    }

    public function test_pembagian_tidak_rata_jumlah_tetap_utuh(): void
    {
        $listrik = $this->category('Listrik');

        $this->actingAs($this->user)->post('/transaksi', [
            'date' => '2026-03-10',
            'category_id' => $listrik->id,
            'amount' => 10_000_000,
            'recurring_months' => 3,
        ]);

        $rows = Transaction::withoutGlobalScopes()->where('user_id', $this->user->id)->orderBy('date')->get();

        $this->assertCount(3, $rows);

        // Mundur dari jatuh tempo Maret: Januari, Februari, Maret.
        $this->assertSame('2026-01-10', $rows[0]->date->toDateString());
        $this->assertSame('2026-02-10', $rows[1]->date->toDateString());
        $this->assertSame('2026-03-10', $rows[2]->date->toDateString());

        // Sisa pembulatan menempel di cicilan pertama; total harus persis 10 juta.
        $this->assertEqualsWithDelta(10_000_000, (float) $rows->sum('amount'), 0.001);
        $this->assertEqualsWithDelta(3_333_333.34, (float) $rows[0]->amount, 0.001);
        $this->assertEqualsWithDelta(3_333_333.33, (float) $rows[1]->amount, 0.001);
    }

    public function test_seri_bisa_melintasi_tahun(): void
    {
        // Jatuh tempo Maret 2026, 6 bulan → Oktober 2025 s/d Maret 2026.
        $asuransi = $this->category('Asuransi Kendaraan');

        $this->actingAs($this->user)->post('/transaksi', [
            'date' => '2026-03-15',
            'category_id' => $asuransi->id,
            'amount' => 6_000_000,
            'recurring_months' => 6,
        ]);

        $rows = Transaction::withoutGlobalScopes()->where('user_id', $this->user->id)->orderBy('date')->get();

        $this->assertCount(6, $rows);
        $this->assertSame('2025-10-15', $rows->first()->date->toDateString());
        $this->assertSame('2026-03-15', $rows->last()->date->toDateString());
    }

    public function test_recurring_diabaikan_untuk_pemasukan(): void
    {
        $gaji = $this->category('Gaji Suami');

        $this->actingAs($this->user)->post('/transaksi', [
            'date' => '2026-01-25',
            'category_id' => $gaji->id,
            'amount' => 12_000_000,
            'recurring_months' => 12,
        ]);

        $this->assertSame(1, Transaction::withoutGlobalScopes()->where('user_id', $this->user->id)->count());
    }

    public function test_hapus_seri_menghapus_semua_baris(): void
    {
        $asuransi = $this->category('Asuransi Kesehatan');

        $this->actingAs($this->user)->post('/transaksi', [
            'date' => '2026-01-05',
            'category_id' => $asuransi->id,
            'amount' => 6_000_000,
            'recurring_months' => 6,
        ]);

        $group = Transaction::withoutGlobalScopes()
            ->where('user_id', $this->user->id)
            ->value('recurring_group');

        $this->actingAs($this->user)
            ->delete("/transaksi/seri/{$group}")
            ->assertRedirect();

        $this->assertSame(0, Transaction::withoutGlobalScopes()->where('user_id', $this->user->id)->count());
    }

    public function test_filter_rentang_tanggal_transaksi(): void
    {
        $listrik = $this->category('Listrik');

        foreach (['2026-01-10' => 111_000, '2026-02-20' => 222_000, '2026-04-05' => 444_000] as $date => $amount) {
            Transaction::withoutGlobalScopes()->create([
                'user_id' => $this->user->id,
                'category_id' => $listrik->id,
                'date' => $date,
                'amount' => $amount,
                'note' => 'trx-'.$date,
            ]);
        }

        // Rentang Feb–Mar hanya memuat transaksi Februari.
        $this->actingAs($this->user)
            ->get('/transaksi?from=2026-02-01&to=2026-03-31')
            ->assertOk()
            ->assertSee('trx-2026-02-20')
            ->assertDontSee('trx-2026-01-10')
            ->assertDontSee('trx-2026-04-05');

        // Rentang terbalik otomatis ditukar (bukan error).
        $this->actingAs($this->user)
            ->get('/transaksi?from=2026-03-31&to=2026-02-01')
            ->assertOk()
            ->assertSee('trx-2026-02-20');
    }

    public function test_seri_user_lain_tidak_bisa_dihapus(): void
    {
        $asuransi = $this->category('Asuransi Kesehatan');

        $this->actingAs($this->user)->post('/transaksi', [
            'date' => '2026-01-05',
            'category_id' => $asuransi->id,
            'amount' => 6_000_000,
            'recurring_months' => 6,
        ]);

        $group = Transaction::withoutGlobalScopes()
            ->where('user_id', $this->user->id)
            ->value('recurring_group');

        $userB = User::factory()->create();
        app(UserProvisioner::class)->provision($userB);

        $this->actingAs($userB)->delete("/transaksi/seri/{$group}")->assertNotFound();
        $this->assertSame(6, Transaction::withoutGlobalScopes()->where('user_id', $this->user->id)->count());
    }
}
