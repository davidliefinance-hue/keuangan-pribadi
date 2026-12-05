<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_terbuka_untuk_tamu(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Keuangan Pribadi')
            ->assertSee('Daftar');
    }
}
