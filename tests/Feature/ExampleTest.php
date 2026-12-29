<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /** Kök adres artık giriş/dashboard akışına yönlendirir (varsayılan karşılama sayfası kaldırıldı). */
    public function test_root_redirects_to_dashboard_and_guests_to_login(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect(route('login'));
    }
}
