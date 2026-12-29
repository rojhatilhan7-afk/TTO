<?php

namespace Tests\Feature\Core;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/giris')->assertOk()->assertSee('Giriş Yap');
    }

    public function test_user_can_login_and_is_audited(): void
    {
        $user = $this->userWithRole('yonetici', ['email' => 'a@tto.test', 'password' => 'Secret123']);

        $this->post('/giris', ['email' => 'a@tto.test', 'password' => 'Secret123'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'login', 'user_id' => $user->id]);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->userWithRole('yonetici', ['email' => 'a@tto.test', 'password' => 'Secret123']);

        $this->from('/giris')->post('/giris', ['email' => 'a@tto.test', 'password' => 'nope'])
            ->assertRedirect('/giris')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->userWithRole('yonetici', ['email' => 'p@tto.test', 'password' => 'Secret123', 'is_active' => false]);

        $this->post('/giris', ['email' => 'p@tto.test', 'password' => 'Secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        RateLimiter::clear('a@tto.test|127.0.0.1');
        $this->userWithRole('yonetici', ['email' => 'a@tto.test', 'password' => 'Secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/giris', ['email' => 'a@tto.test', 'password' => 'bad']);
        }
        $this->post('/giris', ['email' => 'a@tto.test', 'password' => 'Secret123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guest_is_redirected_and_deactivated_session_is_terminated(): void
    {
        $this->get('/kullanicilar')->assertRedirect(route('login'));

        $user = $this->userWithRole('yonetici');
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $user->update(['is_active' => false]);
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_logout_is_audited(): void
    {
        $user = $this->actingAsRole('yonetici');
        $this->post('/cikis')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'logout', 'user_id' => $user->id]);
    }

    public function test_passwords_are_hashed(): void
    {
        $user = $this->userWithRole('yonetici', ['password' => 'Secret123']);
        $this->assertNotSame('Secret123', $user->getRawOriginal('password'));
    }

    public function test_theme_and_sidebar_preferences_persist(): void
    {
        $user = $this->actingAsRole('yonetici');
        $this->postJson('/tercih', ['theme' => 'dark', 'sidebar_collapsed' => true])->assertOk();
        $user->refresh();
        $this->assertSame('dark', $user->theme);
        $this->assertTrue($user->sidebar_collapsed);

        $this->get('/dashboard')->assertSee('data-theme="dark"', false)->assertSee('sidebar-collapsed');
        $this->postJson('/tercih', ['theme' => 'neon'])->assertStatus(422);
    }
}
