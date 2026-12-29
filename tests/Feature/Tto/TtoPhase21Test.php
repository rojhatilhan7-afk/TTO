<?php

namespace Tests\Feature\Tto;

use App\Models\Document;
use App\Models\Permission;
use App\Models\Personnel;
use App\Models\Role;
use App\Models\TtoCollaboration;
use App\Models\TtoIpRecord;
use App\Models\TtoOrganization;
use App\Models\TtoSupportRequest;
use App\Models\TtoTraining;
use App\Models\TtoVenture;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class TtoPhase21Test extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_five_new_tto_modules_appear_and_stok_is_takibi_are_removed_from_sidebar(): void
    {
        $this->actingAsRole('super-admin');
        $res = $this->get('/dashboard')->assertOk();

        $res->assertSee('Eğitim ve Farkındalık')
            ->assertSee('Destek Hizmetleri')
            ->assertSee('Girişimcilik')
            ->assertSee('Üniversite-Sanayi İş Birliği')
            ->assertSee('Fikrî ve Sınai Mülkiyet')
            ->assertSee('Demirbaş Yönetimi')
            ->assertSee('Kurumsal Yazışma Merkezi')
            ->assertDontSee('Stok Yönetimi')
            ->assertDontSee('İş Takibi');
    }

    public function test_five_tto_modules_crud_and_cross_module_relationships(): void
    {
        $this->actingAsRole('yonetici');
        $person = Personnel::create(['first_name' => 'Dr. Selin', 'last_name' => 'Arslan', 'status' => 'aktif']);

        // 1. Ortak Firma
        $this->post('/usi/firmalar', ['name' => 'TeknoSan A.Ş.', 'sector' => 'Savunma', 'city' => 'Ankara'])->assertRedirect();
        $org = TtoOrganization::where('name', 'TeknoSan A.Ş.')->firstOrFail();

        // 2. Eğitim ve Farkındalık + Katılımcı + Sertifika
        $this->post('/egitim', [
            'title' => 'Patent Okuryazarlığı', 'type' => 'egitim_programi',
            'start_date' => now()->format('Y-m-d'), 'status' => 'kayit_acik',
            'responsible_personnel_id' => $person->id,
        ])->assertRedirect();
        $training = TtoTraining::where('title', 'Patent Okuryazarlığı')->firstOrFail();

        $this->post("/egitim/{$training->id}/katilimci", [
            'full_name' => 'Mert Kaya', 'role_type' => 'ogrenci',
            'attendance_status' => 'katildi', 'issue_certificate' => 1,
        ])->assertRedirect();
        $this->assertNotNull($training->participants()->first()->certificate_no);

        // 3. Destek Hizmetleri
        $this->post('/destek', [
            'title' => 'TÜBİTAK 1501 Başvuru Desteği', 'requester_type' => 'firma',
            'requester_name' => 'TeknoSan Ar-Ge', 'organization_id' => $org->id,
            'category' => 'proje_hazirlama', 'priority' => 'yuksek', 'status' => 'basvuru_alindi',
        ])->assertRedirect();
        $support = TtoSupportRequest::where('title', 'TÜBİTAK 1501 Başvuru Desteği')->firstOrFail();

        // 4. Girişimcilik (Eğitim ve Firma ile ilişkili) + Mentorluk
        $this->post('/girisimcilik', [
            'name' => 'NanoSensör Girişimi', 'founder_name' => 'Ece Demir',
            'stage' => 'on_kulucka', 'organization_id' => $org->id, 'training_id' => $training->id,
        ])->assertRedirect();
        $venture = TtoVenture::where('name', 'NanoSensör Girişimi')->firstOrFail();
        $this->assertSame($training->id, $venture->training_id);

        $this->post("/girisimcilik/{$venture->id}/mentorluk", [
            'mentor_name' => 'Dr. Selin Arslan', 'session_date' => now()->format('Y-m-d'), 'topic' => 'İş Modeli',
        ])->assertRedirect();
        $this->assertSame(1, $venture->mentorings()->count());

        // 5. ÜSİ (Firma ve Destek Talebi ile ilişkili) + Toplantı
        $this->post('/usi', [
            'title' => 'Akıllı Sensör Ortak Ar-Ge', 'type' => 'ortak_proje',
            'organization_id' => $org->id, 'support_request_id' => $support->id, 'status' => 'aktif_proje',
        ])->assertRedirect();
        $collab = TtoCollaboration::where('title', 'Akıllı Sensör Ortak Ar-Ge')->firstOrFail();
        $this->assertSame($support->id, $collab->support_request_id);

        $this->post("/usi/{$collab->id}/toplanti", [
            'meeting_date' => now()->format('Y-m-d H:i'), 'summary' => 'İlk teknik toplantı yapıldı.',
        ])->assertRedirect();
        $this->assertSame(1, $collab->meetings()->count());

        // 6. FSMH (Girişim ve Firma ile ilişkili)
        $this->post('/fsmh', [
            'title' => 'Grafen Tabanlı Sensör Buluşu', 'ip_type' => 'patent',
            'inventors' => 'Ece Demir, Dr. Selin Arslan', 'venture_id' => $venture->id,
            'organization_id' => $org->id, 'status' => 'basvuru_yapildi',
        ])->assertRedirect();
        $ip = TtoIpRecord::where('title', 'Grafen Tabanlı Sensör Buluşu')->firstOrFail();
        $this->assertSame($venture->id, $ip->venture_id);

        // Tüm 5 modülün dashboard, liste ve detay sayfaları 200
        foreach ([
            '/egitim/dashboard', '/egitim', "/egitim/{$training->id}", '/egitim/katilimcilar', '/egitim/takvim',
            '/destek/dashboard', '/destek', "/destek/{$support->id}",
            '/girisimcilik/dashboard', '/girisimcilik', "/girisimcilik/{$venture->id}", '/girisimcilik/mentorluk',
            '/usi/dashboard', '/usi', "/usi/{$collab->id}", '/usi/firmalar',
            '/fsmh/dashboard', '/fsmh', "/fsmh/{$ip->id}",
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_document_approval_workflow_four_eyes_and_unapproved_access_block(): void
    {
        Storage::fake('local');

        $uploader = $this->userWithRole('personel');
        $otherViewer = $this->userWithRole('goruntuleme');
        $manager = $this->userWithRole('yonetici');
        $admin = $this->userWithRole('super-admin');

        $training = TtoTraining::create([
            'code' => 'EGT-TEST-1', 'title' => 'Sunum Eğitimi', 'type' => 'seminer',
            'start_date' => now(), 'status' => 'planlandi',
        ]);

        // 1. Personel dosya yükler -> "onay_bekliyor" durumunda kaydolur
        $this->actingAs($uploader)->post("/egitim/{$training->id}/belge", [
            'name' => 'Eğitim Sunumu',
            'file' => UploadedFile::fake()->create('sunum.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $doc = Document::where('name', 'Eğitim Sunumu')->firstOrFail();
        $this->assertSame('onay_bekliyor', $doc->approval_status);
        $this->assertSame($uploader->id, $doc->uploaded_by);

        // 2. Yetkisiz başka kullanıcı onaysız dosyayı indiremez / görüntüleyemez (403)
        $this->actingAs($otherViewer)->get("/dosyalar/{$doc->id}")->assertForbidden();
        $this->actingAs($otherViewer)->get("/dosyalar/{$doc->id}/indir")->assertForbidden();

        // 3. Yükleyen kişi kendi dosyasını onaylayamaz (hatta super-admin kendi yüklese bile!)
        $this->actingAs($admin)->post("/egitim/{$training->id}/belge", [
            'name' => 'Admin Dosyası',
            'file' => UploadedFile::fake()->create('admin.pdf', 50, 'application/pdf'),
        ])->assertRedirect();
        $adminDoc = Document::where('name', 'Admin Dosyası')->firstOrFail();
        $this->actingAs($admin)->post("/dosyalar/onay/{$adminDoc->id}/onayla")->assertForbidden();

        // 4. Ret gerekçesi zorunludur
        $this->actingAs($manager)->post("/dosyalar/onay/{$doc->id}/reddet", ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        // 5. Yetkili yönetici başkasının dosyasını onaylar
        $this->actingAs($manager)->post("/dosyalar/onay/{$doc->id}/onayla")->assertRedirect();
        $doc->refresh();
        $this->assertSame('onaylandi', $doc->approval_status);
        $this->assertSame($manager->id, $doc->approved_by);

        // 6. Onaylandıktan sonra yeni sürüm yüklenirse tekrar "onay_bekliyor" durumuna düşer
        $this->actingAs($uploader)->post("/dosyalar/{$doc->id}/surumler", [
            'file' => UploadedFile::fake()->create('sunum-v2.pdf', 120, 'application/pdf'),
            'note' => 'Güncellendi',
        ])->assertRedirect();
        $this->assertSame('onay_bekliyor', $doc->fresh()->approval_status);
    }

    public function test_advanced_user_tab_permissions_read_only_enforcement_and_manager_boundaries(): void
    {
        $admin = $this->userWithRole('super-admin');
        $manager = $this->userWithRole('yonetici');
        $staff = $this->userWithRole('personel');

        // 1. Yönetici kendi yetkisini veya Admin'i düzenleyemez (403)
        $this->actingAs($manager)->put("/yetkilendirme/{$manager->id}", ['permissions' => ['egitim.view']])->assertForbidden();
        $this->actingAs($manager)->put("/yetkilendirme/{$admin->id}", ['permissions' => ['egitim.view']])->assertForbidden();

        // 2. Yönetici bir personele Admin rolü atayamaz (403)
        $adminRoleId = Role::where('slug', 'super-admin')->value('id');
        $this->actingAs($manager)->put("/yetkilendirme/{$staff->id}", ['role_id' => $adminRoleId, 'permissions' => ['egitim.view']])
            ->assertForbidden();

        // 3. Yönetici, personele YALNIZCA Eğitim Liste & Dashboard Görüntüleme verir (Salt Görüntüleme)
        $this->actingAs($manager)->put("/yetkilendirme/{$staff->id}", [
            'permissions' => ['egitim.view', 'egitim.dashboard.view', 'egitim.liste.view'],
            'reason' => 'Sadece okuma testi',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['module' => 'yetki', 'record_id' => $staff->id]);

        // 4. Salt görüntüleme kullanıcısı Eğitim Dashboard ve Listeyi görür, AMA oluşturma/silme/katılımcı/belge/indirme 403 alır!
        $staff->refresh();
        $staff->clearPermissionCache();
        $this->actingAs($staff);

        $this->get('/egitim/dashboard')->assertOk();
        $this->get('/egitim')->assertOk();
        $this->get('/egitim/olustur')->assertForbidden();
        $this->post('/egitim', ['title' => 'İzinsiz', 'type' => 'seminer', 'start_date' => now()->format('Y-m-d'), 'status' => 'planlandi'])->assertForbidden();
        $this->get('/egitim/katilimcilar')->assertForbidden(); // Sekme bazlı izolasyon!
        $this->get('/raporlar/tto_egitim/disa-aktar/pdf')->assertForbidden();
    }

    public function test_new_five_tto_reports_and_global_search(): void
    {
        $this->actingAsRole('yonetici');
        TtoTraining::create(['code' => 'EGT-RPR-1', 'title' => 'Yapay Zeka Atölyesi', 'type' => 'workshop', 'start_date' => now(), 'status' => 'tamamlandi']);

        $this->getJson('/arama?q=Yapay')->assertOk()->assertSee('EGT-RPR-1');

        foreach (['tto_egitim', 'tto_destek', 'tto_girisimcilik', 'tto_usi', 'tto_fsmh'] as $tur) {
            $this->get("/raporlar?tur={$tur}")->assertOk();
            $this->get("/raporlar/{$tur}/disa-aktar/csv")->assertOk();
            $this->get("/raporlar/{$tur}/disa-aktar/xlsx")->assertOk();
            $this->get("/raporlar/{$tur}/disa-aktar/pdf")->assertOk();
        }
    }
}
