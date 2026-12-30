<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\StudioDocument;
use App\Models\User;
use App\Services\Studio\HtmlSanitizer;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class Phase37PilotReadinessTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_p0_studio_html_sanitizer_blocks_xss_and_preserves_formatting_including_pdf(): void
    {
        $admin = $this->userWithRole('super-admin');

        $dirty = '<h1>TTO Pilot Raporu — ğüşıİöç</h1>'
            .'<script>alert("xss1")</script>'
            .'<iframe src="https://evil.example"></iframe>'
            .'<svg onload="alert(2)"><circle cx="50" cy="50" r="40"/></svg>'
            .'<img src="x" onerror="alert(3)" alt="Logo">'
            .'<p style="text-align: center; background: url(javascript:alert(4));"><strong>Önemli</strong> <em>bilgi</em></p>'
            .'<a href="javascript:alert(5)" onclick="alert(6)">Kötü Link</a>'
            .'<a href="&#106;avascript:alert(7)">Encoded Link</a>'
            .'<a href="https://tto.example.edu.tr/duyuru" target="_blank">Güvenli Link</a>'
            .'<ul><li>Madde 1</li><li>Madde 2</li></ul>'
            .'<table border="1"><thead><tr><th>Ad</th><th>Değer</th></tr></thead><tbody><tr><td>Proje</td><td>100</td></tr></tbody></table>';

        $clean = HtmlSanitizer::clean($dirty);

        // Tehlikeli içerikler tamamen engellenmeli
        $this->assertStringNotContainsString('<script', strtolower($clean));
        $this->assertStringNotContainsString('<iframe', strtolower($clean));
        $this->assertStringNotContainsString('<svg', strtolower($clean));
        $this->assertStringNotContainsString('onerror', strtolower($clean));
        $this->assertStringNotContainsString('onload', strtolower($clean));
        $this->assertStringNotContainsString('onclick', strtolower($clean));
        $this->assertStringNotContainsString('javascript:', strtolower($clean));

        // Güvenli biçimlendirme ve Türkçe karakterler korunmalı
        $this->assertStringContainsString('<h1>TTO Pilot Raporu — ğüşıİöç</h1>', $clean);
        $this->assertStringContainsString('<strong>Önemli</strong>', $clean);
        $this->assertStringContainsString('https://tto.example.edu.tr/duyuru', $clean);
        $this->assertStringContainsString('noopener noreferrer', $clean);
        $this->assertStringContainsString('<table', $clean);
        $this->assertStringContainsString('<li>Madde 1</li>', $clean);

        // Belge Stüdyosu kaydetme, editör görüntüleme, HTML ve PDF dışa aktarım doğrulaması
        $this->actingAs($admin)->post(route('studyo.store'), [
            'title' => 'Pilot Güvenlik Belgesi',
            'doc_type' => 'rapor',
        ])->assertRedirect();

        $doc = StudioDocument::where('title', 'Pilot Güvenlik Belgesi')->firstOrFail();

        $this->actingAs($admin)->put(route('studyo.update', $doc), [
            'title' => $doc->title,
            'doc_type' => $doc->doc_type,
            'body_html' => $dirty,
            'status' => 'taslak',
        ])->assertRedirect();

        $doc->refresh();
        $this->assertStringNotContainsString('<script', strtolower($doc->body_html));
        $this->assertStringNotContainsString('<svg', strtolower($doc->body_html));
        $this->assertStringNotContainsString('onerror', strtolower($doc->body_html));

        $this->actingAs($admin)->get(route('studyo.edit', $doc))
            ->assertOk()
            ->assertSee('TTO Pilot Raporu — ğüşıİöç')
            ->assertDontSee('<script>alert("xss1")</script>', false);

        $htmlResp = $this->actingAs($admin)->get(route('studyo.export', [$doc, 'html']))->assertOk();
        $this->assertStringNotContainsString('<script', strtolower((string) $htmlResp->getContent()));
        $this->assertStringNotContainsString('<iframe', strtolower((string) $htmlResp->getContent()));

        $pdfResp = $this->actingAs($admin)->get(route('studyo.export', [$doc, 'pdf']))->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $pdfResp->getContent());
    }

    public function test_pilot_all_15_modules_and_5_roles_rbac_and_privilege_escalation_protection(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $admin = $this->userWithRole('super-admin');
        $manager = $this->userWithRole('yonetici');
        $staff = $this->userWithRole('personel');
        $viewer = $this->userWithRole('goruntuleme');

        // 5. rol: Yönetici Yardımcısı (kısıtlı yetki seti; yetki.manage ve denetim.view yok)
        $asstRole = Role::firstOrCreate(['slug' => 'yonetici-yardimcisi'], ['name' => 'Yönetici Yardımcısı', 'is_system' => false]);
        $asstPermIds = Permission::whereIn('key', [
            'egitim.view', 'egitim.liste.view', 'egitim.create', 'destek.view', 'demirbas.view', 'takvim.view', 'takvim.create', 'rapor.view',
        ])->pluck('id')->all();
        $asstRole->permissions()->sync($asstPermIds);
        $asstManager = User::factory()->create(['name' => 'Yönetici Yardımcısı', 'role_id' => $asstRole->id, 'is_active' => true]);

        // 1. Tüm 15 pilot modülü Super Admin ile HTTP 200 dönmeli
        $pilotModules = [
            '/egitim', '/destek', '/girisimcilik', '/usi', '/fsmh',
            '/demirbaslar', '/veri-aktarimi', '/belge-studyosu', '/hesaplama-merkezi',
            '/is-akislari', '/takvim', '/bildirimler', '/raporlar', '/denetim', '/yetkilendirme',
        ];
        foreach ($pilotModules as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }

        // 2. Görüntüleme rolü hiçbir modülde veri değiştirememeli ve yönetim ekranlarına girememeli (403)
        $this->actingAs($viewer)->get('/yetkilendirme')->assertForbidden();
        $this->actingAs($viewer)->get('/denetim')->assertForbidden();
        $this->actingAs($viewer)->post('/belge-studyosu', ['title' => 'X', 'doc_type' => 'rapor'])->assertForbidden();
        $this->actingAs($viewer)->post('/takvim/etkinlik', ['title' => 'X', 'module' => 'genel', 'start_at' => '2027-01-01 10:00:00'])->assertForbidden();
        $this->actingAs($viewer)->get('/takvim/disa-aktar/pdf')->assertForbidden();

        // 3. Yönetici Yardımcısı yalnızca yetkili olduğu modüllere girer; kendi yetkisini yükseltemez (403)
        $this->actingAs($asstManager)->get('/egitim')->assertOk();
        $this->actingAs($asstManager)->get('/yetkilendirme')->assertForbidden();
        $this->actingAs($asstManager)->put(route('yetki.update', $asstManager), ['allow' => ['yetki.manage']])->assertForbidden();
        $this->actingAs($asstManager)->get('/denetim')->assertForbidden();
        $this->actingAs($asstManager)->get('/roller')->assertForbidden();

        // 4. Personel rolü admin/yetki ekranlarına erişemez (403)
        $this->actingAs($staff)->get('/yetkilendirme')->assertForbidden();
        $this->actingAs($staff)->get('/denetim')->assertForbidden();

        // 5. Yönetici rolü süper-admin rolünü atayamaz / kendi yetkisini yükseltemez
        $this->actingAs($manager)->get('/roller')->assertOk();
        $this->actingAs($manager)->post('/roller', ['name' => 'Fake SA'])->assertForbidden();

        // 6. Harici entegrasyon hazırlık ekranı sahte başarı üretmeden yüklenir
        $this->actingAs($admin)->get('/e-imza-ocr')->assertOk();
    }
}
