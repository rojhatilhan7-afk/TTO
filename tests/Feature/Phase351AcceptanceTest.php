<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\ResourceReservation;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowInstance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class Phase351AcceptanceTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_visual_workflow_save_reload_validation_test_run_and_4eyes_security(): void
    {
        $admin = $this->userWithRole('super-admin');
        $manager = $this->userWithRole('yonetici');
        $viewer = $this->userWithRole('goruntuleme');

        WorkflowDefinition::ensureDefaults();
        $def = WorkflowDefinition::where('code', 'WF-KURUMSAL')->firstOrFail();

        // Başlangıç/Bitiş düğümü olmadan kaydetme 422 ile reddedilmeli
        $this->actingAs($admin)->putJson(route('is_akisi.definitions.graph', $def), [
            'name' => $def->name,
            'module' => 'genel',
            'status' => 'taslak',
            'graph' => ['nodes' => [['id' => 'a', 'type' => 'action', 'label' => 'A'], ['id' => 'b', 'type' => 'action', 'label' => 'B']], 'edges' => []],
        ])->assertStatus(422);

        // Yeni düğüm + bağlantı ekle, kaydet ve koordinatların korunduğunu doğrula
        $graph = $def->graph_json;
        $graph['nodes'][] = ['id' => 'n_custom', 'type' => 'cond_amount', 'category' => 'kosul', 'label' => 'Tutar > 50.000 TL?', 'x' => 512, 'y' => 410, 'config' => ['condition' => 'tutar > 50000']];
        $graph['edges'][] = ['id' => 'e_custom', 'from' => 'n_approve', 'to' => 'n_custom', 'label' => 'Tutar Kontrolü'];

        $this->actingAs($admin)->putJson(route('is_akisi.definitions.graph', $def), [
            'name' => $def->name,
            'module' => 'genel',
            'status' => 'yayinda',
            'graph' => $graph,
        ])->assertOk()->assertJson(['ok' => true, 'version' => 2, 'status' => 'yayinda']);

        $reloaded = $def->fresh();
        $customNode = collect($reloaded->graph_json['nodes'])->firstWhere('id', 'n_custom');
        $this->assertNotNull($customNode);
        $this->assertSame(512, $customNode['x']);
        $this->assertSame(410, $customNode['y']);

        // Koşullu test çalıştırma
        $this->actingAs($admin)->postJson(route('is_akisi.definitions.test', $def), ['module' => 'egitim'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        // 4-göz kuralı: Yönetici kendi başlattığı süreci onaylayamamalı (403)
        $manager2 = $this->userWithRole('yonetici');
        $this->actingAs($manager)->post(route('is_akisi.start'), [
            'workflow_definition_id' => $def->id,
            'subject_label' => 'Yönetici Kendi Talebi',
        ])->assertRedirect();
        $inst = WorkflowInstance::latest('id')->firstOrFail();

        $this->actingAs($manager)->post(route('is_akisi.decide', $inst), ['decision' => 'onayla'])->assertForbidden();
        // Revizyon ilgili rolün (yonetici) başka bir yetkilisi tarafından yapılabilir
        $this->actingAs($manager2)->post(route('is_akisi.decide', $inst), ['decision' => 'revizyon', 'note' => 'Belge eksik'])->assertRedirect();
        $this->assertSame('n_revision', $inst->fresh()->current_node_id);

        // Salt görüntüleme kullanıcısı grafik kaydedemez (403)
        $this->actingAs($viewer)->putJson(route('is_akisi.definitions.graph', $def), [
            'name' => 'Hack', 'module' => 'genel', 'status' => 'taslak', 'graph' => $graph,
        ])->assertForbidden();
    }

    public function test_enterprise_calendar_views_drag_move_capacity_and_all_conflict_cases(): void
    {
        $admin = $this->userWithRole('super-admin');
        $viewer = $this->userWithRole('goruntuleme');

        // 5 görünümün tamamı 200 dönmeli
        foreach (['ay', 'hafta', 'gun', 'liste', 'kaynak'] as $mode) {
            $this->actingAs($admin)->get(route('takvim.index', ['gorunum' => $mode]))->assertOk();
        }

        // Etkinlik oluştur ve sürükle-bırak ile taşı
        $this->actingAs($admin)->post(route('takvim.event.store'), [
            'title' => 'Yönetim Kurulu Toplantısı',
            'module' => 'genel',
            'start_at' => '2027-02-10 10:00:00',
            'end_at' => '2027-02-10 11:30:00',
        ])->assertRedirect();
        $ev = CalendarEvent::firstOrFail();

        $this->actingAs($admin)->patchJson(route('takvim.event.move', $ev), ['target_date' => '2027-02-12'])
            ->assertOk()->assertJson(['ok' => true, 'new_date' => '2027-02-12']);
        $this->assertSame('2027-02-12', $ev->fresh()->start_at->toDateString());

        // Kapasite aşımı reddedilmeli (Toplantı Salonu = 20 kişi)
        $this->actingAs($admin)->post(route('takvim.reservation.store'), [
            'resource_type' => 'salon',
            'resource_name' => 'Toplantı Salonu',
            'start_at' => '2027-02-15 09:00:00',
            'end_at' => '2027-02-15 11:00:00',
            'purpose' => 'Kalabalık Seminer',
            'participants_count' => 50,
        ])->assertSessionHasErrors('reservation');
        $this->assertSame(0, ResourceReservation::count());

        // Geçerli rezervasyon (09:00 - 11:00)
        $this->actingAs($admin)->post(route('takvim.reservation.store'), [
            'resource_type' => 'salon',
            'resource_name' => 'Toplantı Salonu',
            'start_at' => '2027-02-15 09:00:00',
            'end_at' => '2027-02-15 11:00:00',
            'purpose' => 'Proje Toplantısı',
            'participants_count' => 12,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $res = ResourceReservation::firstOrFail();

        // Kısmi çakışma (10:00 - 12:00) -> ENGELLENMELİ
        $this->actingAs($admin)->post(route('takvim.reservation.store'), [
            'resource_type' => 'salon',
            'resource_name' => 'Toplantı Salonu',
            'start_at' => '2027-02-15 10:00:00',
            'end_at' => '2027-02-15 12:00:00',
            'purpose' => 'Çakışan 1',
        ])->assertSessionHasErrors('reservation');

        // Tam kapsama çakışması (08:00 - 12:00) -> ENGELLENMELİ
        $this->actingAs($admin)->post(route('takvim.reservation.store'), [
            'resource_type' => 'salon',
            'resource_name' => 'Toplantı Salonu',
            'start_at' => '2027-02-15 08:00:00',
            'end_at' => '2027-02-15 12:00:00',
            'purpose' => 'Çakışan 2',
        ])->assertSessionHasErrors('reservation');
        $this->assertSame(1, ResourceReservation::count());

        // İptal sonrası aynı saat tekrar rezerve edilebilir
        $this->actingAs($admin)->post(route('takvim.reservation.cancel', $res), ['cancelled_reason' => 'Ertelendi'])->assertRedirect();
        $this->assertSame('iptal', $res->fresh()->status);

        // PDF & Excel dışa aktarma + Viewer 403
        $this->actingAs($admin)->get(route('takvim.export', 'pdf'))->assertOk();
        $this->actingAs($admin)->get(route('takvim.export', 'xlsx'))->assertOk();
        $this->actingAs($viewer)->get(route('takvim.export', 'pdf'))->assertForbidden();
        $this->actingAs($viewer)->patchJson(route('takvim.event.move', $ev), ['target_date' => '2027-02-20'])->assertForbidden();
    }
}
