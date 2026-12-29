<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CalendarEvent;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\NotificationDelivery;
use App\Models\Permission;
use App\Models\ResourceReservation;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
use App\Services\Enterprise\WorkflowGraphEngine;
use App\Services\Notifications\CentralNotificationEngine;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class Phase36SecurityWorkflowCalendarTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function makeUserWithPermissions(string $roleSlug, array $permSlugs, string $name = 'Test Kullanıcı'): User
    {
        if (! Role::where('slug', 'super-admin')->exists()) {
            $this->seed(RolePermissionSeeder::class);
        }
        $role = Role::firstOrCreate(['slug' => $roleSlug], ['name' => ucfirst($roleSlug), 'is_system' => false]);
        $permIds = Permission::whereIn('key', $permSlugs)->pluck('id')->all();
        $role->permissions()->syncWithoutDetaching($permIds);

        return User::factory()->create([
            'name' => $name,
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    public function test_p0_document_version_download_security_and_path_traversal_protection(): void
    {
        if (! Role::where('slug', 'super-admin')->exists()) {
            $this->seed(RolePermissionSeeder::class);
        }
        Storage::disk('local')->put('documents/test_v1.txt', 'v1-secret');
        Storage::disk('local')->put('documents/test_v2.txt', 'v2-secret');

        $uploader = $this->makeUserWithPermissions('p36-uploader', ['dosya.view', 'dosya.download', 'dosya.upload'], 'Yükleyen');
        $otherUser = $this->makeUserWithPermissions('p36-other', ['dosya.view', 'dosya.download'], 'Diğer Kullanıcı');
        $approver = $this->makeUserWithPermissions('p36-approver', ['dosya.view', 'dosya.download', 'dosya.approve'], 'Onaycı');

        $doc = Document::create([
            'name' => 'Gizli Onaysız Belge',
            'original_name' => 'test_v2.txt',
            'path' => 'documents/test_v2.txt',
            'mime' => 'text/plain',
            'size' => 9,
            'extension' => 'txt',
            'current_version' => 2,
            'status' => 'aktif',
            'approval_status' => 'onay_bekliyor',
            'uploaded_by' => $uploader->id,
        ]);

        $v1 = DocumentVersion::create([
            'document_id' => $doc->id,
            'version' => 1,
            'path' => 'documents/test_v1.txt',
            'original_name' => 'test_v1.txt',
            'mime' => 'text/plain',
            'size' => 9,
            'uploaded_by' => $uploader->id,
        ]);

        // 1. Onaysız belgenin güncel ve eski sürümü başka kullanıcıya 403 ile engellenmeli
        $this->actingAs($otherUser)->get(route('dosya.indir', $doc))->assertStatus(403);
        $this->actingAs($otherUser)->get(route('dosya.surum.indir', [$doc, $v1]))->assertStatus(403);

        // 2. Yükleyen ve onay yetkili kişi indirebilmeli
        $this->actingAs($approver)->get(route('dosya.surum.indir', [$doc, $v1]))->assertOk();

        // 3. Onaylandıktan sonra yetkili kullanıcı indirebilmeli
        $doc->update(['approval_status' => 'onaylandi', 'approved_by' => $approver->id, 'approved_at' => now()]);
        $this->actingAs($otherUser)->get(route('dosya.surum.indir', [$doc, $v1]))->assertOk();

        // 4. Başka modüle ait (fsmh) belge, fsmh.view izni olmayan kullanıcıya engellenmeli
        $doc->update(['module_key' => 'fsmh']);
        $this->actingAs($otherUser)->get(route('dosya.surum.indir', [$doc, $v1]))->assertStatus(403);
        $this->actingAs($otherUser)->get(route('dosya.indir', $doc))->assertStatus(403);

        // 5. Path traversal koruması
        $doc->update(['module_key' => null]);
        $badVer = DocumentVersion::create([
            'document_id' => $doc->id,
            'version' => 3,
            'path' => '../../.env',
            'original_name' => 'env.txt',
            'mime' => 'text/plain',
            'size' => 10,
            'uploaded_by' => $uploader->id,
        ]);
        $this->actingAs($approver)->get(route('dosya.surum.indir', [$doc, $badVer]))->assertStatus(404);

        // 6. Geçersiz sürüm ID 404
        $this->actingAs($approver)->get("/dosya/{$doc->id}/surum/9999999/indir")->assertStatus(404);

        Storage::disk('local')->delete(['documents/test_v1.txt', 'documents/test_v2.txt']);
    }

    public function test_p0_workflow_view_has_zero_unsafe_innerhtml_and_safely_stores_xss_payload(): void
    {
        $admin = $this->userWithRole('super-admin');

        $bladeSource = file_get_contents(resource_path('views/is_akisi/index.blade.php'));
        $this->assertStringNotContainsString('.innerHTML', $bladeSource);

        WorkflowDefinition::ensureDefaults();
        $def = WorkflowDefinition::firstOrFail();
        $graph = WorkflowDefinition::sampleGraph('finans');
        $graph['nodes'][1]['label'] = '<script>window.__xss=1</script><img src=x onerror=alert(1)>';
        $graph['nodes'][2]['config']['condition'] = '" onmouseover="alert(2)';

        $this->actingAs($admin)->putJson(route('is_akisi.definitions.graph', $def), [
            'name' => $def->name,
            'module' => 'finans',
            'status' => 'taslak',
            'graph' => $graph,
        ])->assertOk()->assertJsonPath('ok', true);

        $this->actingAs($admin)->get(route('is_akisi.index', ['akis' => $def->id]))
            ->assertOk()
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_p1_real_graph_workflow_conditions_roles_assignee_versioning_and_idempotency(): void
    {
        $admin = $this->userWithRole('super-admin');
        $birimMgr = $this->makeUserWithPermissions('birim-sorumlusu', ['is_akisi.view', 'is_akisi.manage', 'is_akisi.approve'], 'Birim Sorumlusu');
        $ustYon = $this->makeUserWithPermissions('ust-yonetim', ['is_akisi.view', 'is_akisi.approve'], 'Üst Yönetici');
        $requester = $this->makeUserWithPermissions('talepci', ['is_akisi.view', 'is_akisi.manage'], 'Talep Sahibi');

        // Güvenli koşul değerlendirici: eval yok, enjeksiyon reddedilir
        $engine = app(WorkflowGraphEngine::class);
        $this->assertTrue($engine->evaluateCondition('tutar > 50000 AND module == "finans"', ['tutar' => 75000, 'module' => 'finans']));
        $this->assertFalse($engine->evaluateCondition('tutar > 50000', ['tutar' => 45000]));
        $this->assertFalse($engine->evaluateCondition('system("id") == 0', ['tutar' => 100]));

        $def = WorkflowDefinition::create([
            'code' => 'WF-P36-COND',
            'name' => 'Tutar Koşullu Harcama Akışı',
            'module' => 'finans',
            'version' => 1,
            'status' => 'taslak',
            'steps_json' => [],
            'graph_json' => WorkflowDefinition::sampleGraph('finans'),
            'is_active' => false,
            'created_by' => $admin->id,
        ]);

        // Erişilemeyen düğüm varsa yayınlama engellenmeli (422)
        $invalidGraph = [
            'nodes' => [
                ['id' => 'n_start', 'type' => 'start', 'category' => 'temel', 'label' => 'Başlangıç', 'x' => 10, 'y' => 10],
                ['id' => 'n_orphan', 'type' => 'action', 'category' => 'temel', 'label' => 'Bağlantısız', 'x' => 100, 'y' => 100],
                ['id' => 'n_end', 'type' => 'end', 'category' => 'temel', 'label' => 'Bitiş', 'x' => 200, 'y' => 200],
            ],
            'edges' => [
                ['id' => 'e1', 'from' => 'n_start', 'to' => 'n_end', 'label' => ''],
            ],
        ];
        $this->actingAs($admin)->putJson(route('is_akisi.definitions.graph', $def), [
            'name' => $def->name, 'module' => 'finans', 'status' => 'yayinda', 'graph' => $invalidGraph,
        ])->assertStatus(422);

        // Gerçek tutar dallanmalı grafik: tutar <= 50000 → Birim Sorumlusu, tutar > 50000 → Üst Yönetim (assignee_id)
        $amountGraph = [
            'nodes' => [
                ['id' => 'n_start', 'type' => 'start', 'category' => 'temel', 'label' => 'Başlangıç', 'x' => 200, 'y' => 20],
                ['id' => 'n_cond', 'type' => 'cond_amount', 'category' => 'kosul', 'label' => 'Tutar Kontrolü', 'x' => 200, 'y' => 120, 'config' => ['condition' => 'tutar > 50000']],
                ['id' => 'n_birim', 'type' => 'approve_unit', 'category' => 'onay', 'label' => 'Birim Sorumlusu Onayı', 'x' => 60, 'y' => 240, 'config' => ['role_slug' => 'birim-sorumlusu', 'due_days' => 2]],
                ['id' => 'n_ust', 'type' => 'approve_manager', 'category' => 'onay', 'label' => 'Üst Yönetim Onayı', 'x' => 360, 'y' => 240, 'config' => ['role_slug' => 'ust-yonetim', 'assignee_id' => $ustYon->id, 'due_days' => 3]],
                ['id' => 'n_rev', 'type' => 'revision_request', 'category' => 'onay', 'label' => 'Revizyon Talebi', 'x' => 520, 'y' => 340],
                ['id' => 'n_end', 'type' => 'end', 'category' => 'temel', 'label' => 'Tamamlandı', 'x' => 200, 'y' => 380],
            ],
            'edges' => [
                ['id' => 'e1', 'from' => 'n_start', 'to' => 'n_cond', 'label' => ''],
                ['id' => 'e2', 'from' => 'n_cond', 'to' => 'n_ust', 'label' => 'Evet (tutar > 50000)', 'condition' => 'tutar > 50000'],
                ['id' => 'e3', 'from' => 'n_cond', 'to' => 'n_birim', 'label' => 'Hayır (tutar <= 50000)', 'condition' => 'tutar <= 50000'],
                ['id' => 'e4', 'from' => 'n_birim', 'to' => 'n_end', 'label' => 'Onaylandı'],
                ['id' => 'e5', 'from' => 'n_ust', 'to' => 'n_end', 'label' => 'Onaylandı'],
                ['id' => 'e6', 'from' => 'n_ust', 'to' => 'n_rev', 'label' => 'Revizyon'],
            ],
        ];

        // Yayınla (v2 + immutable graph snapshot)
        $this->actingAs($admin)->putJson(route('is_akisi.definitions.graph', $def), [
            'name' => $def->name, 'module' => 'finans', 'status' => 'yayinda', 'graph' => $amountGraph,
        ])->assertOk()->assertJsonPath('version', 2);

        $def->refresh();
        $this->assertNotEmpty($def->versions_json[0]['graph_json']);

        // İzole simülasyon: DB kaydı oluşturmamalı ve tutar > 50000 için n_ust dalını seçmeli
        $beforeCount = WorkflowInstance::count();
        $this->actingAs($admin)->postJson(route('is_akisi.definitions.test', $def), [
            'module' => 'finans', 'tutar' => 80000, 'decision' => 'onayla',
        ])->assertOk()->assertJsonPath('ok', true)->assertJsonPath('terminal_status', 'onaylandi');
        $this->assertSame($beforeCount, WorkflowInstance::count());

        // Gerçek süreç 1: 80.000 TL → Üst Yönetim Onayı düğümüne gitmeli
        $this->actingAs($requester)->post(route('is_akisi.start'), [
            'workflow_definition_id' => $def->id,
            'subject_label' => '80K Sunucu Alımı',
            'context_module' => 'finans',
            'tutar' => 80000,
        ])->assertRedirect();

        $instHigh = WorkflowInstance::where('subject_label', '80K Sunucu Alımı')->firstOrFail();
        $this->assertSame('n_ust', $instHigh->current_node_id);

        // Rol doğrulaması: birim-sorumlusu rolündeki kullanıcı (is_akisi.approve izni olsa da!) n_ust düğümünü onaylayamaz → 403
        $this->actingAs($birimMgr)->post(route('is_akisi.decide', $instHigh), ['decision' => 'onayla'])->assertStatus(403);

        // Üst yönetici onaylayabilir + idempotency key tekrarında çift işlenmez
        $this->actingAs($ustYon)->postJson(route('is_akisi.decide', $instHigh), [
            'decision' => 'onayla',
            'idempotency_key' => 'idem-high-1',
        ])->assertOk()->assertJsonPath('status', 'onaylandi')->assertJsonPath('idempotent', false);

        $this->actingAs($ustYon)->postJson(route('is_akisi.decide', $instHigh), [
            'decision' => 'onayla',
            'idempotency_key' => 'idem-high-1',
        ])->assertOk()->assertJsonPath('idempotent', true);

        // Gerçek süreç 2: 20.000 TL → Birim Sorumlusu Onayı düğümüne gitmeli
        $this->actingAs($requester)->post(route('is_akisi.start'), [
            'workflow_definition_id' => $def->id,
            'subject_label' => '20K Kırtasiye',
            'context_module' => 'finans',
            'tutar' => 20000,
        ])->assertRedirect();
        $instLow = WorkflowInstance::where('subject_label', '20K Kırtasiye')->firstOrFail();
        $this->assertSame('n_birim', $instLow->current_node_id);

        // Eski sürümden taslak geri yükleme (eski yayınlanmış sürümü değiştirmez)
        $this->actingAs($admin)->post(route('is_akisi.definitions.restore', $def), ['version' => 2])->assertRedirect();
        $restored = WorkflowDefinition::where('name', 'like', '%v2 Geri Yükleme Taslağı%')->first();
        $this->assertNotNull($restored);
        $this->assertSame('taslak', $restored->status);
    }

    public function test_p1_p2_calendar_ownership_update_audit_date_window_and_notifications(): void
    {
        if (! Role::where('slug', 'super-admin')->exists()) {
            $this->seed(RolePermissionSeeder::class);
        }
        $owner = $this->makeUserWithPermissions('p36-cal-a', ['takvim.view', 'takvim.create'], 'Etkinlik Sahibi');
        $intruder = $this->makeUserWithPermissions('p36-cal-b', ['takvim.view', 'takvim.create'], 'Başka Personel');
        $approver = $this->makeUserWithPermissions('p36-cal-mgr', ['takvim.view', 'takvim.create', 'takvim.approve'], 'Takvim Yöneticisi');

        // 1. Etkinlik oluşturma + AuditLog
        $this->actingAs($owner)->post(route('takvim.event.store'), [
            'title' => 'TTO Proje Değerlendirme',
            'module' => 'proje',
            'start_at' => '2027-03-10 10:00:00',
            'end_at' => '2027-03-10 11:30:00',
            'location' => 'Toplantı Salonu',
        ])->assertRedirect();

        $event = CalendarEvent::where('title', 'TTO Proje Değerlendirme')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['module' => 'takvim', 'action' => 'create', 'record_id' => $event->id]);

        // 2. Başka kullanıcı taşıyamaz, düzenleyemez, silemez (403)
        $this->actingAs($intruder)->put(route('takvim.event.update', $event), [
            'title' => 'Hack', 'module' => 'proje', 'start_at' => '2027-03-11 10:00:00',
        ])->assertStatus(403);
        $this->actingAs($intruder)->patchJson(route('takvim.event.move', $event), ['target_date' => '2027-03-12'])->assertStatus(403);
        $this->actingAs($intruder)->delete(route('takvim.event.destroy', $event))->assertStatus(403);

        // 3. Sahibi düzenleyebilir + AuditLog kaydedilir
        $this->actingAs($owner)->put(route('takvim.event.update', $event), [
            'title' => 'TTO Proje Değerlendirme (Güncel)',
            'module' => 'proje',
            'start_at' => '2027-03-10 14:00:00',
            'end_at' => '2027-03-10 15:30:00',
            'location' => 'Toplantı Salonu',
        ])->assertRedirect();
        $this->assertSame('TTO Proje Değerlendirme (Güncel)', $event->fresh()->title);
        $this->assertDatabaseHas('audit_logs', ['module' => 'takvim', 'action' => 'update', 'record_id' => $event->id]);

        // 4. 100'den fazla etkinlik (115 adet) — tarih penceresi ileri aylardaki kayıtları kaybetmemeli
        for ($i = 1; $i <= 110; $i++) {
            CalendarEvent::create([
                'title' => "Erken Etkinlik {$i}",
                'module' => 'genel',
                'start_at' => '2027-01-05 09:00:00',
                'end_at' => '2027-01-05 10:00:00',
                'created_by' => $owner->id,
            ]);
        }
        CalendarEvent::create([
            'title' => 'Mayıs Ayı Özel Zirvesi',
            'module' => 'genel',
            'start_at' => '2027-05-15 10:00:00',
            'end_at' => '2027-05-15 12:00:00',
            'created_by' => $owner->id,
        ]);
        $this->actingAs($owner)->get(route('takvim.index', ['gorunum' => 'ay', 'tarih' => '2027-05-15']))
            ->assertOk()
            ->assertSee('Mayıs Ayı Özel Zirvesi');

        // 5. Rezervasyon oluşturma, çakışma bildirimi, onaylama ve iptalde bildirim iptali
        $this->actingAs($owner)->post(route('takvim.reservation.store'), [
            'resource_type' => 'salon',
            'resource_name' => 'Konferans Salonu',
            'start_at' => '2027-04-02 09:00:00',
            'end_at' => '2027-04-02 11:00:00',
            'purpose' => 'Ar-Ge Zirvesi',
            'participants_count' => 40,
        ])->assertRedirect();

        $res = ResourceReservation::where('purpose', 'Ar-Ge Zirvesi')->firstOrFail();

        // Çakışan istek reddedilir ve çakışma bildirimi kaydedilir
        $this->actingAs($intruder)->postJson(route('takvim.reservation.store'), [
            'resource_type' => 'salon',
            'resource_name' => 'Konferans Salonu',
            'start_at' => '2027-04-02 10:00:00',
            'end_at' => '2027-04-02 12:00:00',
            'purpose' => 'Çakışan Toplantı',
            'participants_count' => 10,
        ])->assertStatus(409);

        // Onay + yaklaşan hatırlatma tekilleştirme
        $this->actingAs($approver)->post(route('takvim.reservation.decide', $res), ['decision' => 'onaylandi'])->assertRedirect();
        $engine = app(CentralNotificationEngine::class);
        $s1 = $engine->run(\Illuminate\Support\Carbon::parse('2027-04-01'));
        $s2 = $engine->run(\Illuminate\Support\Carbon::parse('2027-04-01'));
        $this->assertGreaterThanOrEqual(1, $s1['created']);
        $this->assertSame(0, $s2['created']);

        // İptalde bekleyen yaklaşan hatırlatmalar iptal edilmeli
        $this->actingAs($owner)->post(route('takvim.reservation.cancel', $res))->assertRedirect();
        $this->assertDatabaseHas('notification_deliveries', [
            'source_type' => 'rezervasyon',
            'source_id' => $res->id,
            'status' => 'iptal_edildi',
        ]);
    }

    public function test_p0_super_admin_cannot_bypass_4eyes_assignee_or_role_without_explicit_self_approve(): void
    {
        $admin = $this->userWithRole('super-admin');
        $otherUser = $this->makeUserWithPermissions('yonetici', ['is_akisi.view', 'is_akisi.approve'], 'Diğer Yönetici');

        // 1. Kendi başlattığı süreç (role_slug = super-admin): açık is_akisi.self_approve olmadan 403!
        $selfGraph = [
            'nodes' => [
                ['id' => 'n_start', 'type' => 'start', 'category' => 'temel', 'label' => 'Başlangıç', 'x' => 10, 'y' => 10],
                ['id' => 'n_sa', 'type' => 'approve_manager', 'category' => 'onay', 'label' => 'Super Admin Onayı', 'x' => 100, 'y' => 100, 'config' => ['role_slug' => 'super-admin', 'due_days' => 2]],
                ['id' => 'n_end', 'type' => 'end', 'category' => 'temel', 'label' => 'Bitiş', 'x' => 200, 'y' => 200],
            ],
            'edges' => [
                ['id' => 'e1', 'from' => 'n_start', 'to' => 'n_sa', 'label' => ''],
                ['id' => 'e2', 'from' => 'n_sa', 'to' => 'n_end', 'label' => 'Onaylandı'],
            ],
        ];
        $def = WorkflowDefinition::create([
            'code' => 'WF-P362-SA',
            'name' => 'Super Admin 4-Göz Test Akışı',
            'module' => 'genel',
            'version' => 1,
            'status' => 'yayinda',
            'steps_json' => [],
            'graph_json' => $selfGraph,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('is_akisi.start'), [
            'workflow_definition_id' => $def->id,
            'subject_label' => 'SA Kendi Süreci',
        ])->assertRedirect();
        $inst = WorkflowInstance::where('subject_label', 'SA Kendi Süreci')->firstOrFail();

        // İzinsiz Super Admin kendi sürecini onaylayamaz (403)
        $this->actingAs($admin)->postJson(route('is_akisi.decide', $inst), ['decision' => 'onayla'])->assertStatus(403);

        // Açık is_akisi.self_approve izni verildiğinde onaylayabilir
        $perm = Permission::firstOrCreate(['key' => 'is_akisi.self_approve'], ['label' => 'Kendi İş Akışını Onaylama', 'module' => 'is_akisi']);
        $admin->userPermissions()->syncWithoutDetaching([$perm->id => ['effect' => 'allow']]);
        $adminFresh = User::findOrFail($admin->id);
        $this->actingAs($adminFresh)->postJson(route('is_akisi.decide', $inst), ['decision' => 'onayla'])
            ->assertOk()->assertJsonPath('status', 'onaylandi');

        // 2. Self-approve izni olsa bile yanlış assignee_id veya yanlış role_slug (yonetici) onaylanamaz!
        $restrictedGraph = [
            'nodes' => [
                ['id' => 'n_start', 'type' => 'start', 'category' => 'temel', 'label' => 'Başlangıç', 'x' => 10, 'y' => 10],
                ['id' => 'n_assigned', 'type' => 'approve_unit', 'category' => 'onay', 'label' => 'Atanan Kişi Onayı', 'x' => 100, 'y' => 100, 'config' => ['role_slug' => 'yonetici', 'assignee_id' => $otherUser->id, 'due_days' => 2]],
                ['id' => 'n_end', 'type' => 'end', 'category' => 'temel', 'label' => 'Bitiş', 'x' => 200, 'y' => 200],
            ],
            'edges' => [
                ['id' => 'e1', 'from' => 'n_start', 'to' => 'n_assigned', 'label' => ''],
                ['id' => 'e2', 'from' => 'n_assigned', 'to' => 'n_end', 'label' => 'Onaylandı'],
            ],
        ];
        $def2 = WorkflowDefinition::create([
            'code' => 'WF-P362-RES',
            'name' => 'Rol ve Kişi Kısıtlı Akış',
            'module' => 'genel',
            'version' => 1,
            'status' => 'yayinda',
            'steps_json' => [],
            'graph_json' => $restrictedGraph,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        $this->actingAs($admin)->post(route('is_akisi.start'), [
            'workflow_definition_id' => $def2->id,
            'subject_label' => 'Atanan Kişi Süreci',
        ])->assertRedirect();
        $inst2 = WorkflowInstance::where('subject_label', 'Atanan Kişi Süreci')->firstOrFail();

        // Super Admin bile başka kullanıcıya atanmış / başka role ait düğümü onaylayamaz (403)
        $this->actingAs($admin)->postJson(route('is_akisi.decide', $inst2), ['decision' => 'onayla'])->assertStatus(403);
        // Atanan yönetici onaylayabilir
        $this->actingAs($otherUser)->postJson(route('is_akisi.decide', $inst2), ['decision' => 'onayla'])
            ->assertOk()->assertJsonPath('status', 'onaylandi');

        // Simülasyon rol uyumsuzluğunu raporlar
        $this->actingAs($admin)->postJson(route('is_akisi.definitions.test', $def2), [
            'module' => 'genel', 'role' => 'super-admin', 'decision' => 'onayla',
        ])->assertOk()->assertJsonPath('path.1.role_authorized', false);
    }

    public function test_p1_private_storage_symlink_and_general_document_version_approval_reset(): void
    {
        if (! Role::where('slug', 'super-admin')->exists()) {
            $this->seed(RolePermissionSeeder::class);
        }

        $uploader = $this->makeUserWithPermissions('p362-up', ['dosya.view', 'dosya.download', 'dosya.upload'], 'Genel Yükleyici');
        $reader = $this->makeUserWithPermissions('p362-rd', ['dosya.view', 'dosya.download'], 'Genel Okuyucu');

        // 1. Genel belge (module_key=null, approved_by=null, onaylandi): v2 yüklenince onay_bekliyor olmalı
        Storage::disk('local')->put('documents/p362_v1.txt', 'eski-surum');
        $doc = Document::create([
            'name' => 'Genel Yönetmelik',
            'original_name' => 'p362_v1.txt',
            'path' => 'documents/p362_v1.txt',
            'mime' => 'text/plain',
            'size' => 10,
            'extension' => 'txt',
            'current_version' => 1,
            'status' => 'aktif',
            'approval_status' => 'onaylandi',
            'module_key' => null,
            'uploaded_by' => $uploader->id,
            'approved_by' => null,
        ]);
        $v1 = DocumentVersion::create([
            'document_id' => $doc->id,
            'version' => 1,
            'path' => 'documents/p362_v1.txt',
            'original_name' => 'p362_v1.txt',
            'mime' => 'text/plain',
            'size' => 10,
            'uploaded_by' => $uploader->id,
        ]);

        // v1 onaylı iken okuyucu indirebilir
        $this->actingAs($reader)->get(route('dosya.indir', $doc))->assertOk();

        // v2 yüklenince approval_status onay_bekliyor'a düşer; eski sürüm geçmişi korunur; okuyucu v2 ve v1 indiremez/önizleyemez!
        $v2File = \Illuminate\Http\UploadedFile::fake()->create('p362_v2.txt', 10, 'text/plain');
        $this->actingAs($uploader)->post(route('dosya.surum.store', $doc), ['file' => $v2File, 'note' => 'v2'])->assertRedirect();
        $doc->refresh();
        $this->assertSame('onay_bekliyor', $doc->approval_status);
        $this->assertSame(2, $doc->versions()->count());
        $this->actingAs($reader)->get(route('dosya.indir', $doc))->assertStatus(403);
        $this->actingAs($reader)->get(route('dosya.onizle', $doc))->assertStatus(403);
        $this->actingAs($reader)->get(route('dosya.surum.indir', [$doc, $v1]))->assertStatus(403);

        // 2. Private storage kök dizin (.) ve symlink dışarı çıkış koruması
        $dotVer = DocumentVersion::create([
            'document_id' => $doc->id,
            'version' => 98,
            'path' => '.',
            'original_name' => 'root.txt',
            'mime' => 'text/plain',
            'size' => 1,
            'uploaded_by' => $uploader->id,
        ]);
        $this->actingAs($uploader)->get(route('dosya.surum.indir', [$doc, $dotVer]))->assertStatus(404);

        $symPath = Storage::disk('local')->path('documents/p362_sym.txt');
        @unlink($symPath);
        if (@symlink('/etc/hostname', $symPath)) {
            $symVer = DocumentVersion::create([
                'document_id' => $doc->id,
                'version' => 99,
                'path' => 'documents/p362_sym.txt',
                'original_name' => 'sym.txt',
                'mime' => 'text/plain',
                'size' => 1,
                'uploaded_by' => $uploader->id,
            ]);
            $this->actingAs($uploader)->get(route('dosya.surum.indir', [$doc, $symVer]))->assertStatus(404);
            @unlink($symPath);
        }

        // 3. Takvim URL şema koruma fonksiyonu Blade içinde tanımlı olmalı
        $calBlade = file_get_contents(resource_path('views/takvim/index.blade.php'));
        $this->assertStringContainsString('function isSafeCalendarUrl(', $calBlade);
        $this->assertStringContainsString('if (isSafeCalendarUrl(ev.url))', $calBlade);

        Storage::disk('local')->delete(['documents/p362_v1.txt', $doc->path]);
    }
}
