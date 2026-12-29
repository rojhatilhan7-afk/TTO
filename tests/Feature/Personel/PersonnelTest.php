<?php

namespace Tests\Feature\Personel;

use App\Models\Intern;
use App\Models\Permission;
use App\Models\Personnel;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class PersonnelTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_crud_and_position_history_work(): void
    {
        $this->actingAsRole('yonetici');

        $this->get(route('personel.index'))->assertOk();
        $this->get(route('personel.create'))->assertOk();

        $response = $this->post(route('personel.store'), [
            'first_name' => 'Ahmet',
            'last_name' => 'Yılmaz',
            'email' => 'ahmet@tto.local',
            'phone' => '05551112233',
            'department' => 'Proje Birimi',
            'title' => 'Uzman',
            'duty' => 'Proje Takibi',
            'start_date' => '2026-01-15',
            'status' => 'aktif',
        ]);

        $personel = Personnel::firstOrFail();
        $response->assertRedirect(route('personel.show', $personel));
        $this->assertEquals('Ahmet Yılmaz', $personel->full_name);

        // İlk görev geçmişi kaydı açılmış olmalı
        $this->assertCount(1, $personel->positionHistories);
        $firstHistory = $personel->positionHistories->first();
        $this->assertEquals('Proje Birimi', $firstHistory->department);
        $this->assertNull($firstHistory->end_date);

        // Profil sayfası ve arama
        $this->get(route('personel.show', $personel))->assertOk()->assertSee('Ahmet Yılmaz');
        $this->get(route('personel.index', ['q' => 'Ahmet', 'department' => 'Proje Birimi', 'status' => 'aktif']))
            ->assertOk()
            ->assertSee('Ahmet Yılmaz');

        // Unvan/departman değişince önceki görev kapatılıp yenisi açılmalı
        $this->put(route('personel.update', $personel), [
            'first_name' => 'Ahmet',
            'last_name' => 'Yılmaz',
            'department' => 'Fikri Haklar',
            'title' => 'Kıdemli Uzman',
            'duty' => 'Patent Başvuruları',
            'status' => 'aktif',
        ])->assertRedirect(route('personel.show', $personel));

        $personel->refresh();
        $histories = $personel->positionHistories()->reorder('id')->get();
        $this->assertCount(2, $histories);
        $this->assertEquals(today()->toDateString(), $histories[0]->end_date->toDateString());
        $this->assertNull($histories[1]->end_date);
        $this->assertEquals('Fikri Haklar', $histories[1]->department);

        // Silme
        $this->delete(route('personel.destroy', $personel))
            ->assertRedirect(route('personel.index'));
        $this->assertDatabaseMissing('personnel', ['id' => $personel->id]);
    }

    public function test_validation_rejects_missing_required_fields(): void
    {
        $this->actingAsRole('yonetici');

        $this->post(route('personel.store'), [
            'first_name' => '',
            'last_name' => '',
            'status' => 'gecersiz',
        ])->assertSessionHasErrors(['first_name', 'last_name', 'status']);
    }

    public function test_goruntuleme_role_has_read_only_access(): void
    {
        $personel = Personnel::create([
            'first_name' => 'Ayşe',
            'last_name' => 'Demir',
            'department' => 'İdari İşler',
            'status' => 'aktif',
        ]);

        $this->actingAsRole('goruntuleme');

        $this->get(route('personel.index'))->assertOk();
        $this->get(route('personel.show', $personel))->assertOk();
        $this->get(route('personel.create'))->assertForbidden();
        $this->post(route('personel.store'), ['first_name' => 'X', 'last_name' => 'Y', 'status' => 'aktif'])->assertForbidden();
        $this->get(route('personel.edit', $personel))->assertForbidden();
        $this->put(route('personel.update', $personel), ['first_name' => 'X', 'last_name' => 'Y', 'status' => 'aktif'])->assertForbidden();
        $this->delete(route('personel.destroy', $personel))->assertForbidden();
    }

    public function test_sensitive_fields_are_isolated_in_html_and_database(): void
    {
        // 1. Yetkili kullanıcı (yonetici -> personel.sensitive var) kaydedebilir ve görebilir
        $this->actingAsRole('yonetici');

        $this->post(route('personel.store'), [
            'first_name' => 'Mehmet',
            'last_name' => 'Kaya',
            'status' => 'aktif',
            'national_id' => '12345678901',
            'birth_date' => '1990-05-10',
            'address' => 'Gizli Ev Adresi 42',
            'emergency_contact' => 'Ali Kaya 05009998877',
        ])->assertRedirect();

        $personel = Personnel::firstOrFail();
        $this->assertEquals('12345678901', $personel->national_id);
        $this->assertEquals('Gizli Ev Adresi 42', $personel->address);

        $this->get(route('personel.show', $personel))
            ->assertOk()
            ->assertSee('12345678901')
            ->assertSee('Gizli Ev Adresi 42')
            ->assertSee('Ali Kaya 05009998877');

        // 2. Hassas yetkisi OLMAYAN ancak create/update yetkili rol
        $limitedRole = Role::create(['name' => 'IK Sınırlı', 'slug' => 'ik-sinirli', 'is_system' => false]);
        $permIds = Permission::whereIn('key', ['personel.view', 'personel.create', 'personel.update'])->pluck('id');
        $limitedRole->permissions()->sync($permIds);
        $limitedUser = User::factory()->create(['role_id' => $limitedRole->id, 'is_active' => true]);

        $this->actingAs($limitedUser);

        // HTML'de hassas veriler asla render edilmemeli
        $this->get(route('personel.show', $personel))
            ->assertOk()
            ->assertDontSee('12345678901')
            ->assertDontSee('Gizli Ev Adresi 42')
            ->assertDontSee('Ali Kaya 05009998877');

        $this->get(route('personel.edit', $personel))
            ->assertOk()
            ->assertDontSee('12345678901')
            ->assertDontSee('Gizli Ev Adresi 42');

        // Yetkisiz kullanıcının PUT isteğindeki hassas alanlar yok sayılmalı (mevcut DB değeri korunmalı)
        $this->put(route('personel.update', $personel), [
            'first_name' => 'Mehmet',
            'last_name' => 'Kaya',
            'status' => 'aktif',
            'national_id' => '99999999999',
            'address' => 'Sızdırılmış Adres',
            'emergency_contact' => 'Yetkisiz Kişi',
        ])->assertRedirect(route('personel.show', $personel));

        $personel->refresh();
        $this->assertEquals('12345678901', $personel->national_id);
        $this->assertEquals('Gizli Ev Adresi 42', $personel->address);
        $this->assertEquals('Ali Kaya 05009998877', $personel->emergency_contact);

        // Yetkisiz kullanıcının POST isteğindeki hassas alanlar kaydedilmemeli
        $this->post(route('personel.store'), [
            'first_name' => 'Zeynep',
            'last_name' => 'Çelik',
            'status' => 'aktif',
            'national_id' => '55555555555',
            'address' => 'Kaydedilmemeli',
        ])->assertRedirect();

        $created = Personnel::where('first_name', 'Zeynep')->firstOrFail();
        $this->assertNull($created->national_id);
        $this->assertNull($created->address);
    }

    public function test_photo_upload_validation_and_access_control(): void
    {
        Storage::fake('local');
        $this->actingAsRole('yonetici');

        // Geçersiz uzantı/MIME reddedilmeli
        $badFile = UploadedFile::fake()->create('script.pdf', 100, 'application/pdf');
        $this->post(route('personel.store'), [
            'first_name' => 'Test',
            'last_name' => 'Foto',
            'status' => 'aktif',
            'photo' => $badFile,
        ])->assertSessionHasErrors('photo');

        // Geçerli PNG yükleme
        $png = UploadedFile::fake()->image('avatar.png', 200, 200);
        $this->post(route('personel.store'), [
            'first_name' => 'Can',
            'last_name' => 'Öztürk',
            'status' => 'aktif',
            'photo' => $png,
        ])->assertRedirect();

        $personel = Personnel::where('first_name', 'Can')->firstOrFail();
        $this->assertNotNull($personel->photo_path);
        Storage::disk('local')->assertExists($personel->photo_path);

        // Yetkili kullanıcı foto alabilir
        $this->get(route('personel.foto', $personel))->assertOk();

        // personel.view yetkisi olmayan kullanıcı 403 almalı
        $noPermRole = Role::create(['name' => 'Yetkisiz', 'slug' => 'yetkisiz', 'is_system' => false]);
        $noPermUser = User::factory()->create(['role_id' => $noPermRole->id, 'is_active' => true]);
        $this->actingAs($noPermUser);
        $this->get(route('personel.foto', $personel))->assertForbidden();
    }

    public function test_delete_is_blocked_when_personnel_has_supervised_intern(): void
    {
        $this->actingAsRole('yonetici');

        $personel = Personnel::create([
            'first_name' => 'Selin',
            'last_name' => 'Aydın',
            'status' => 'aktif',
        ]);

        Intern::create([
            'full_name' => 'Deniz Stajyer',
            'university' => 'İTÜ',
            'department' => 'Bilgisayar Müh.',
            'type' => 'zorunlu',
            'start_date' => today(),
            'end_date' => today()->addDays(20),
            'supervisor_id' => $personel->id,
            'status' => 'devam_ediyor',
        ]);

        $this->delete(route('personel.destroy', $personel))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('personnel', ['id' => $personel->id]);
    }

    public function test_global_search_excludes_sensitive_data(): void
    {
        Personnel::create([
            'first_name' => 'Burak',
            'last_name' => 'Şahin',
            'department' => 'Teknoloji Transfer',
            'title' => 'Koordinatör',
            'status' => 'aktif',
            'national_id' => '11122233344',
            'address' => 'Özel Adres 99',
        ]);

        $results = Personnel::globalSearch('Burak');
        $this->assertCount(1, $results);
        $this->assertEquals('Burak Şahin', $results[0]['title']);
        $this->assertStringNotContainsString('11122233344', json_encode($results));
        $this->assertStringNotContainsString('Özel Adres 99', json_encode($results));

        // Hassas veriyle arama eşleşmemeli
        $this->assertEmpty(Personnel::globalSearch('11122233344'));
    }
}
