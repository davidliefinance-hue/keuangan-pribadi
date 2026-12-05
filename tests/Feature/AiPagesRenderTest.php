<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\UserProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiPagesRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_admin_render(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'status' => 'active']);
        app(UserProvisioner::class)->provision($admin);
        Setting::set('anthropic_api_key', 'sk-ant-dummy');

        $this->actingAs($admin)->get('/admin/pengaturan')->assertOk()->assertSee('Asisten AI');
        $this->actingAs($admin)->get('/admin/pemakaian-ai')->assertOk()->assertSee('Pemakaian AI');
        $this->actingAs($admin)->get('/admin/pemakaian-ai?bulan=3&tahun=2025')->assertOk();
    }

    public function test_halaman_chat_render_dengan_riwayat(): void
    {
        $user = User::factory()->create(['status' => 'active']);
        app(UserProvisioner::class)->provision($user);

        $conv = \App\Models\AiConversation::withoutGlobalScopes()->create([
            'user_id' => $user->id, 'channel' => 'web',
        ]);
        \App\Models\AiMessage::create([
            'ai_conversation_id' => $conv->id, 'role' => 'user',
            'content' => [['type' => 'text', 'text' => 'halo']], 'display_text' => 'halo',
        ]);
        \App\Models\AiMessage::create([
            'ai_conversation_id' => $conv->id, 'role' => 'assistant',
            'content' => [['type' => 'text', 'text' => 'Halo! Ada yang bisa dibantu?']],
            'display_text' => 'Halo! Ada yang bisa dibantu?',
        ]);

        $this->actingAs($user)->get('/asisten')->assertOk()
            ->assertSee('Halo! Ada yang bisa dibantu?')
            ->assertSee('Mulai obrolan baru');
    }
}
