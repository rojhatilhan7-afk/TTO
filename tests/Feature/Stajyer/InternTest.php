<?php

namespace Tests\Feature\Stajyer;

use App\Models\AuditLog;
use App\Models\Intern;
use App\Models\InternActivity;
use App\Models\InternAttendance;
use App\Models\Personnel;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class InternTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_crud_and_validation_work(): void
    {
        $this->actingAsRole('yonetici');

        $supervisor = Personnel::create([
            'first_name' => 'Kemal',
            'last_name' => 'Arslan',
            'status' => 'aktif',
        ]);

        $this->get(route('stajyer.index'))->assertOk();
        $this->get(route('stajyer.create'))->assertOk();

        // Bitiş tarihi başlangıçtan önce olamaz
        $this->post(route('stajyer.store'), [
            'full_name' => 'Elif Yıldız',
            'university' => 'ODTÜ',
            'department' => 'Endüstri Müh.',
            'type' => 'zorunlu',
            'start_date' => '2026-07-20',
            'end_date' => '2026-07-01',
            'status' => 'basvuru_alindi',
        ])->assertSessionHasErrors('end_date');

        $this->post(route('stajyer.store'), [
            'full_name' => 'Elif Yıldız',
            'university' => 'ODTÜ',
            'faculty' => 'Mühendislik Fakültesi',
            'department' => 'Endüstri Müh.',
            'grade' => '3. Sınıf',
            'type' => 'zorunlu',
            'start_date' => '2026-07-01',
            'end_date' => '2026-07-31',
            'supervisor_id' => $supervisor->id,
            'duty_area' => 'Proje Destek',
            'status' => 'basvuru_alindi',
        ])->assertRedirect();

        $intern = Intern::firstOrFail();
        $this->get(route('stajyer.show', $intern))->assertOk()->assertSee('Elif Yıldız');
        $this->get(route('stajyer.edit', $intern))->assertOk();

        $this->put(route('stajyer.update', $intern), [
            'full_name' => 'Elif Yıldız Güncel',
            'university' => 'ODTÜ',
            'department' => 'Endüstri Müh.',
            'type' => 'uzun_donem',
            'start_date' => '2026-07-01',
            'end_date' => '2026-08-31',
            'supervisor_id' => $supervisor->id,
            'status' => 'degerlendiriliyor',
        ])->assertRedirect(route('stajyer.show', $intern));

        $this->assertEquals('Elif Yıldız Güncel', $intern->fresh()->full_name);
        $this->assertEquals('degerlendiriliyor', $intern->fresh()->status);

        // Faaliyet ekleme ve silme
        $this->post(route('stajyer.faaliyet.store', $intern), [
            'date' => '2026-07-05',
            'title' => 'Patent araştırması',
            'hours' => 6.5,
        ])->assertRedirect(route('stajyer.show', $intern));

        $activity = InternActivity::firstOrFail();
        $this->assertEquals('Patent araştırması', $activity->title);

        $this->delete(route('stajyer.faaliyet.destroy', [$intern, $activity]))
            ->assertRedirect(route('stajyer.show', $intern));
        $this->assertDatabaseMissing('intern_activities', ['id' => $activity->id]);

        // Silme
        $this->delete(route('stajyer.destroy', $intern))
            ->assertRedirect(route('stajyer.index'));
        $this->assertDatabaseMissing('interns', ['id' => $intern->id]);
    }

    public function test_goruntuleme_role_has_read_only_access(): void
    {
        $intern = Intern::create([
            'full_name' => 'Mert Aksoy',
            'university' => 'Boğaziçi',
            'department' => 'İşletme',
            'type' => 'gonullu',
            'start_date' => today(),
            'end_date' => today()->addDays(15),
            'status' => 'devam_ediyor',
        ]);

        $this->actingAsRole('goruntuleme');

        $this->get(route('stajyer.index'))->assertOk();
        $this->get(route('stajyer.show', $intern))->assertOk();
        $this->get(route('stajyer.devam'))->assertOk();
        $this->get(route('stajyer.takvim'))->assertOk();

        $this->get(route('stajyer.create'))->assertForbidden();
        $this->post(route('stajyer.store'), [])->assertForbidden();
        $this->get(route('stajyer.edit', $intern))->assertForbidden();
        $this->put(route('stajyer.update', $intern), [])->assertForbidden();
        $this->post(route('stajyer.durum', $intern), ['status' => 'tamamlandi'])->assertForbidden();
        $this->post(route('stajyer.devam.store'), [])->assertForbidden();
        $this->post(route('stajyer.faaliyet.store', $intern), [])->assertForbidden();
        $this->delete(route('stajyer.destroy', $intern))->assertForbidden();
    }

    public function test_status_transition_rules_and_audit_log(): void
    {
        $this->actingAsRole('yonetici');

        $intern = Intern::create([
            'full_name' => 'Canan Koç',
            'university' => 'YTÜ',
            'department' => 'Makine Müh.',
            'type' => 'zorunlu',
            'start_date' => today(),
            'end_date' => today()->addDays(30),
            'status' => 'basvuru_alindi',
        ]);

        // Geçerli geçiş: basvuru_alindi -> reddedildi
        $this->post(route('stajyer.durum', $intern), [
            'status' => 'reddedildi',
            'decision_note' => 'Kontenjan dolu',
        ])->assertRedirect(route('stajyer.show', $intern))
            ->assertSessionHas('success');

        $intern->refresh();
        $this->assertEquals('reddedildi', $intern->status);
        $this->assertEquals('Kontenjan dolu', $intern->decision_note);
        $this->assertTrue(
            AuditLog::where('module', 'stajyer')
                ->where('record_type', 'Intern')
                ->where('record_id', $intern->id)
                ->where('description', 'like', '%Reddedildi%')
                ->exists()
        );

        // Geçersiz geçiş: reddedildi -> tamamlandi engellenmeli
        $this->post(route('stajyer.durum', $intern), [
            'status' => 'tamamlandi',
        ])->assertRedirect(route('stajyer.show', $intern))
            ->assertSessionHas('error');

        $this->assertEquals('reddedildi', $intern->fresh()->status);

        // Edit/update üzerinden de geçersiz geçiş engellenmeli
        $this->put(route('stajyer.update', $intern), [
            'full_name' => $intern->full_name,
            'university' => $intern->university,
            'department' => $intern->department,
            'type' => $intern->type,
            'start_date' => $intern->start_date->toDateString(),
            'end_date' => $intern->end_date->toDateString(),
            'status' => 'tamamlandi',
        ])->assertSessionHasErrors('status');
    }

    public function test_attendance_bulk_upsert_and_calendar(): void
    {
        $this->actingAsRole('yonetici');

        $intern = Intern::create([
            'full_name' => 'Emre Özkan',
            'university' => 'Hacettepe',
            'department' => 'Bilgisayar Müh.',
            'type' => 'zorunlu',
            'start_date' => today()->subDays(5),
            'end_date' => today()->addDays(10),
            'status' => 'devam_ediyor',
        ]);

        $date = today()->toDateString();

        // İlk kayıt
        $this->post(route('stajyer.devam.store'), [
            'date' => $date,
            'entries' => [
                $intern->id => ['status' => 'geldi', 'note' => 'Zamanında'],
            ],
        ])->assertRedirect(route('stajyer.devam', ['tarih' => $date]));

        $this->assertDatabaseHas('intern_attendances', [
            'intern_id' => $intern->id,
            'status' => 'geldi',
            'note' => 'Zamanında',
        ]);

        // Aynı tarih için upsert (güncelleme)
        $this->post(route('stajyer.devam.store'), [
            'date' => $date,
            'entries' => [
                $intern->id => ['status' => 'gec', 'note' => '15 dk geç'],
            ],
        ])->assertRedirect(route('stajyer.devam', ['tarih' => $date]));

        $this->assertEquals(1, InternAttendance::where('intern_id', $intern->id)->count());
        $this->assertEquals('gec', InternAttendance::where('intern_id', $intern->id)->first()->status);

        // Devam ve takvim sayfaları 200 dönmeli
        $this->get(route('stajyer.devam', ['tarih' => $date]))->assertOk()->assertSee('Emre Özkan');
        $this->get(route('stajyer.takvim', ['ay' => today()->format('Y-m')]))->assertOk()->assertSee('Emre Özkan');
    }

    public function test_completion_certificate_pdf_requires_completed_status(): void
    {
        $this->actingAsRole('yonetici');

        $intern = Intern::create([
            'full_name' => 'Zehra Şen',
            'university' => 'Ankara Üniversitesi',
            'department' => 'Yazılım Müh.',
            'type' => 'zorunlu',
            'start_date' => today()->subDays(30),
            'end_date' => today(),
            'status' => 'devam_ediyor',
        ]);

        // Tamamlanmamış stajyer için engellenmeli
        $this->get(route('stajyer.tamamlama-belgesi', $intern))
            ->assertRedirect(route('stajyer.show', $intern))
            ->assertSessionHas('error');

        $this->getJson(route('stajyer.tamamlama-belgesi', $intern))
            ->assertStatus(422);

        // Tamamlandı olunca PDF 200 dönmeli
        $intern->update(['status' => 'tamamlandi']);

        $response = $this->get(route('stajyer.tamamlama-belgesi', $intern));
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_global_search_and_notification_alerts(): void
    {
        $startingSoon = Intern::create([
            'full_name' => 'Başlayacak Stajyer',
            'university' => 'Ege Üniversitesi',
            'department' => 'Fizik',
            'type' => 'zorunlu',
            'start_date' => today()->addDays(3),
            'end_date' => today()->addDays(33),
            'status' => 'kabul_edildi',
        ]);

        $endingSoon = Intern::create([
            'full_name' => 'Bitecek Stajyer',
            'university' => 'Dokuz Eylül',
            'department' => 'Kimya',
            'type' => 'gonullu',
            'start_date' => today()->subDays(20),
            'end_date' => today()->addDays(4),
            'status' => 'devam_ediyor',
        ]);

        // 7 günden uzak olanlar uyarı üretmemeli
        Intern::create([
            'full_name' => 'Uzak Stajyer',
            'university' => 'Gazi',
            'department' => 'Matematik',
            'type' => 'zorunlu',
            'start_date' => today()->addDays(20),
            'end_date' => today()->addDays(50),
            'status' => 'kabul_edildi',
        ]);

        $search = Intern::globalSearch('Ege');
        $this->assertCount(1, $search);
        $this->assertEquals('Başlayacak Stajyer', $search[0]['title']);

        $alerts = Intern::notificationAlerts();
        $keys = array_column($alerts, 'key');

        $this->assertContains("stajyer-baslangic-{$startingSoon->id}-{$startingSoon->start_date->format('Y-m-d')}", $keys);
        $this->assertContains("stajyer-bitis-{$endingSoon->id}-{$endingSoon->end_date->format('Y-m-d')}", $keys);
        $this->assertCount(2, $alerts);
        $this->assertEquals('stajyer.view', $alerts[0]['permission']);
    }
}
