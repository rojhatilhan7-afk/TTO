<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\CalculationHistory;
use App\Models\Personnel;
use App\Models\StudioDocument;
use App\Models\StudioTemplate;
use App\Models\TtoProject;
use App\Models\TtoTraining;
use App\Models\TtoTrainingParticipant;
use App\Models\UserSession;
use App\Services\Calculator\SafeMathEvaluator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class Phase24FeaturesTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_document_studio_crud_autosave_versioning_approval_and_exports(): void
    {
        $admin = $this->userWithRole('super-admin');
        $viewer = $this->userWithRole('goruntuleme');

        // Index + hazır şablonların oluşması
        $this->actingAs($admin)->get(route('studyo.index'))->assertOk()->assertSee('Kurumsal Belge Stüdyosu');
        $this->assertGreaterThanOrEqual(7, StudioTemplate::count());

        // Yeni belge oluşturma
        $tpl = StudioTemplate::first();
        $this->actingAs($admin)->post(route('studyo.store'), [
            'title' => 'TTO 2026 Faaliyet Raporu',
            'doc_type' => 'faaliyet_raporu',
            'template_id' => $tpl->id,
        ])->assertRedirect();

        $doc = StudioDocument::first();
        $this->assertNotNull($doc);
        $this->assertSame(1, $doc->current_version);
        $this->assertSame(1, $doc->versions()->count());

        // Otomatik kaydetme + XSS temizliği
        $this->actingAs($admin)->postJson(route('studyo.autosave', $doc), [
            'title' => 'TTO 2026 Faaliyet Raporu',
            'body_html' => '<p>Güncel içerik</p><script>alert(1)</script>',
        ])->assertOk()->assertJson(['saved' => true]);
        $this->assertStringNotContainsString('<script>', (string) $doc->fresh()->body_html);

        // Onaylama ve onaylı belgede değişiklik yapınca yeni sürüm + yeniden onay
        $this->actingAs($admin)->post(route('studyo.approve', $doc))->assertRedirect();
        $this->assertSame('onaylandi', $doc->fresh()->status);

        $this->actingAs($admin)->put(route('studyo.update', $doc), [
            'title' => 'TTO 2026 Faaliyet Raporu (Revize)',
            'doc_type' => 'faaliyet_raporu',
            'body_html' => '<h1>Revize</h1><table><tr><th>Kalem</th><th>Değer</th></tr><tr><td>Eğitim</td><td>12</td></tr></table>',
        ])->assertRedirect();

        $doc->refresh();
        $this->assertSame(2, $doc->current_version);
        $this->assertSame('onay_bekliyor', $doc->status);
        $this->assertSame(2, $doc->versions()->count());

        // PDF, DOCX, XLSX, HTML dışa aktarma
        $pdfRes = $this->actingAs($admin)->get(route('studyo.export', [$doc, 'pdf']))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());

        $docxRes = $this->actingAs($admin)->get(route('studyo.export', [$doc, 'docx']))->assertOk();
        $this->assertStringStartsWith('PK', $docxRes->getContent()); // Geçerli ZIP/OOXML başlığı

        $this->actingAs($admin)->get(route('studyo.export', [$doc, 'xlsx']))->assertOk();
        $this->actingAs($admin)->get(route('studyo.export', [$doc, 'html']))->assertOk()->assertSee('Revize');

        // Salt görüntüleme kullanıcısı oluşturma/export yapamaz (403)
        $this->actingAs($viewer)->post(route('studyo.store'), ['title' => 'Test', 'doc_type' => 'rapor'])->assertForbidden();
        $this->actingAs($viewer)->get(route('studyo.export', [$doc, 'pdf']))->assertForbidden();
    }

    public function test_document_studio_generates_from_live_module_records(): void
    {
        $admin = $this->userWithRole('super-admin');
        $training = TtoTraining::create([
            'code' => 'EGT-TEST-1',
            'title' => 'Yapay Zeka Semineri',
            'type' => 'seminer',
            'start_date' => '2027-01-15',
            'status' => 'planlandi',
            'created_by' => $admin->id,
        ]);
        $participant = TtoTrainingParticipant::create([
            'training_id' => $training->id,
            'full_name' => 'Dr. Deniz Yılmaz',
            'email' => 'deniz@tto.local',
            'institution' => 'Mühendislik Fakültesi',
        ]);

        $this->actingAs($admin)->post(route('studyo.generate'), [
            'source_module' => 'katilimci',
            'source_record_id' => $participant->id,
        ])->assertRedirect();

        $doc = StudioDocument::latest('id')->first();
        $this->assertNotNull($doc);
        $this->assertStringContainsString('Dr. Deniz Yılmaz', $doc->body_html);
        $this->assertStringContainsString('Yapay Zeka Semineri', $doc->body_html);
    }

    public function test_calculator_math_financial_project_security_and_studio_transfer(): void
    {
        $eval = new SafeMathEvaluator();
        $this->assertEquals(15012.0, $eval->evaluate('(12500 * 1,20) + sqrt(144)'));
        $this->assertEquals(8.0, $eval->evaluate('2 ^ 3'));
        $this->assertEquals(0.25, $eval->evaluate('25%'));

        // Güvensiz ifade / kod enjeksiyonu denemesi reddedilmeli
        foreach (['system("whoami")', 'phpinfo()', '1+1; echo 2', '$_GET[1]', '`ls`'] as $unsafe) {
            try {
                $eval->evaluate($unsafe);
                $this->fail("Güvensiz ifade reddedilmedi: {$unsafe}");
            } catch (\InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }

        $admin = $this->userWithRole('super-admin');

        // Finansal KDV hesaplama + geçmişe kayıt
        $this->actingAs($admin)->post(route('hesaplama.compute'), [
            'category' => 'finansal',
            'operation' => 'kdv_haric_to_dahil',
            'title' => 'Ekipman KDV',
            'inputs' => ['tutar' => '100.000,00', 'kdv_orani' => '20'],
        ])->assertRedirect();

        $hist = CalculationHistory::first();
        $this->assertNotNull($hist);
        $this->assertEquals(120000.0, $hist->outputs_json['KDV Dahil Toplam (₺)']);

        // Belge Stüdyosu'na aktarma + PDF/XLSX dışa aktarma
        $this->actingAs($admin)->post(route('hesaplama.studio', $hist))->assertRedirect();
        $this->assertDatabaseHas('studio_documents', ['source_module' => 'hesaplama', 'source_record_id' => $hist->id]);
        $this->actingAs($admin)->get(route('hesaplama.export', 'pdf'))->assertOk();
        $this->actingAs($admin)->get(route('hesaplama.export', 'xlsx'))->assertOk();
    }

    public function test_audit_center_sessions_heartbeat_field_diff_integrity_and_rbac(): void
    {
        $admin = $this->userWithRole('super-admin');
        $manager = $this->userWithRole('yonetici');
        $viewer = $this->userWithRole('goruntuleme');

        // Başarısız giriş güvenlik olayına yazılmalı
        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'wrong-pass'])
            ->assertSessionHasErrors('email');
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed', 'result' => 'basarisiz']);

        // Gerçek login -> UserSession oluşmalı
        $this->post(route('login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('user_sessions', ['user_id' => $admin->id, 'status' => 'online']);

        // Heartbeat
        $this->actingAs($admin)->postJson(route('denetim.heartbeat'))->assertOk()->assertJson(['ok' => true]);

        // Alan bazlı önce -> sonra değişiklik kaydı (Demirbaş güncelleme)
        $asset = Asset::create(['asset_no' => 'TTO-AUD-1', 'name' => 'Eski Ad', 'location' => 'Oda 101', 'status' => 'aktif']);
        $asset->update(['name' => 'Yeni Ad', 'location' => 'Oda 205']);

        $updLog = AuditLog::where('module', 'demirbas')->where('action', 'update')->latest('id')->first();
        $this->assertNotNull($updLog);
        $this->assertSame('Eski Ad', $updLog->old_values['name'] ?? null);
        $this->assertSame('Yeni Ad', $updLog->new_values['name'] ?? null);
        $this->assertNotEmpty($updLog->entry_hash);

        // SHA-256 hash zinciri bütünlüğü geçerli olmalı
        $integrity = AuditLog::verifyIntegrity(100);
        $this->assertTrue($integrity['valid']);
        $this->assertGreaterThan(0, $integrity['checked']);

        // Super Admin denetim merkezini açabilir ve dışa aktarabilir
        $this->actingAs($admin)->get(route('denetim.index'))->assertOk()->assertSee('Sistem Denetimi ve Kullanıcı Aktiviteleri');
        $this->actingAs($admin)->get(route('denetim.user', $admin))->assertOk();
        $this->actingAs($admin)->get(route('denetim.export', 'pdf'))->assertOk();
        $this->actingAs($admin)->get(route('denetim.export', 'xlsx'))->assertOk();

        // Yönetici ve salt görüntüleme kullanıcısı Denetim Merkezi'ne erişemez (403 + güvenlik olayı kaydı)
        $this->actingAs($manager)->get(route('denetim.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('denetim.index'))->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['action' => 'access_denied', 'result' => 'reddedildi']);
    }

    public function test_dashboard_detail_links_and_training_excel_button_exist(): void
    {
        $admin = $this->userWithRole('super-admin');

        Personnel::create(['first_name' => 'Ayşe', 'last_name' => 'Demir', 'department' => 'Bilişim', 'status' => 'aktif']);
        Asset::create(['asset_no' => 'DMB-W-1', 'name' => 'Laptop', 'warranty_end_date' => now()->addDays(10)->toDateString(), 'status' => 'aktif']);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Detayları Gör')
            ->assertSee('warranty_expiring=1');

        $this->actingAs($admin)->get(route('demirbas.index', ['warranty_expiring' => 1]))
            ->assertOk()
            ->assertSee('DMB-W-1');

        $this->actingAs($admin)->get(route('egitim.dashboard'))
            ->assertOk()
            ->assertSee('Excel / Dosyadan Eğitim Aktar')
            ->assertSee('modul=egitim');

        $this->actingAs($admin)->get(route('egitim.index'))
            ->assertOk()
            ->assertSee('Excel / Dosyadan Eğitim Aktar');
    }
}
