<?php

namespace Tests\Feature\Veri;

use App\Models\AuditLog;
use App\Models\DataCategory;
use App\Models\DataField;
use App\Models\DataRecord;
use Database\Seeders\DataCategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class DataManagementTest extends TestCase
{
    use CreatesUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_seeder_is_idempotent_and_creates_seven_categories_without_records(): void
    {
        $this->seed(DataCategorySeeder::class);
        $this->seed(DataCategorySeeder::class);

        $this->assertSame(7, DataCategory::count());
        $this->assertSame(0, DataRecord::count());
        $this->assertGreaterThanOrEqual(25, DataField::count());
    }

    public function test_veri_index_and_category_field_crud(): void
    {
        $this->actingAsRole('yonetici');

        $this->get(route('veri.index'))->assertOk();
        $this->get(route('veri.kategoriler.index'))->assertOk();

        // Kategori oluştur
        $this->post(route('veri.kategoriler.store'), [
            'name' => 'Özel Ar-Ge Kayıtları',
            'slug' => 'ozel-ar-ge',
            'description' => 'Test açıklaması',
            'icon' => 'bi-flask',
            'is_active' => 1,
        ])->assertRedirect();

        $category = DataCategory::where('slug', 'ozel-ar-ge')->firstOrFail();

        // Dinamik alan ekle
        $this->post(route('veri.alanlar.store', $category), [
            'label' => 'Bütçe',
            'key' => 'butce',
            'type' => 'number',
            'is_required' => 1,
            'show_in_list' => 1,
            'sort_order' => 10,
        ])->assertRedirect();

        $field = $category->fields()->where('key', 'butce')->firstOrFail();

        // Alan güncelle — key değiştirilemez
        $this->put(route('veri.alanlar.update', [$category, $field]), [
            'label' => 'Proje Bütçesi',
            'key' => 'degisen_key',
            'type' => 'number',
            'is_required' => 1,
            'show_in_list' => 1,
            'sort_order' => 20,
        ])->assertRedirect();

        $field->refresh();
        $this->assertSame('butce', $field->key);
        $this->assertSame('Proje Bütçesi', $field->label);

        // Alan sıralama
        $this->post(route('veri.alanlar.sirala', $category), [
            'orders' => [$field->id => 5],
        ])->assertRedirect();
        $this->assertSame(5, $field->fresh()->sort_order);

        // Kategori sil (kayıt yokken silinebilir)
        $this->delete(route('veri.kategoriler.destroy', $category))->assertRedirect();
        $this->assertDatabaseMissing('data_categories', ['id' => $category->id]);
    }

    public function test_category_with_records_cannot_be_deleted(): void
    {
        $this->actingAsRole('yonetici');
        $category = DataCategory::create(['name' => 'Projeler', 'slug' => 'projeler']);
        DataRecord::create([
            'data_category_id' => $category->id,
            'title' => 'Örnek Proje',
            'data' => [],
            'status' => 'aktif',
        ]);

        $this->delete(route('veri.kategoriler.destroy', $category))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('data_categories', ['id' => $category->id]);
    }

    public function test_dynamic_record_crud_validation_archive_and_search(): void
    {
        $this->actingAsRole('yonetici');
        $category = DataCategory::create(['name' => 'Patentler', 'slug' => 'patentler']);
        $category->fields()->createMany([
            ['label' => 'Başvuru No', 'key' => 'basvuru_no', 'type' => 'text', 'is_required' => true, 'sort_order' => 10],
            ['label' => 'Bütçe', 'key' => 'butce', 'type' => 'number', 'is_required' => false, 'sort_order' => 20],
            ['label' => 'Tarih', 'key' => 'tarih', 'type' => 'date', 'is_required' => false, 'sort_order' => 30],
            ['label' => 'E-posta', 'key' => 'eposta', 'type' => 'email', 'is_required' => false, 'sort_order' => 40],
            ['label' => 'Web', 'key' => 'web', 'type' => 'url', 'is_required' => false, 'sort_order' => 50],
            ['label' => 'Tür', 'key' => 'tur', 'type' => 'select', 'options' => ['Patent', 'Marka'], 'is_required' => true, 'sort_order' => 60],
            ['label' => 'Uluslararası', 'key' => 'uluslararasi', 'type' => 'boolean', 'is_required' => false, 'sort_order' => 70],
        ]);

        // Geçersiz alan değerleriyle doğrulama hatası
        $this->post(route('veri.kayit.store'), [
            'data_category_id' => $category->id,
            'title' => 'Akıllı Sensör',
            'fields' => [
                'basvuru_no' => '',
                'butce' => 'metin',
                'tarih' => 'gecersiz-tarih',
                'eposta' => 'yanlis-eposta',
                'web' => 'not-a-url',
                'tur' => 'OlmayanSecenek',
            ],
        ])->assertSessionHasErrors([
            'fields.basvuru_no',
            'fields.butce',
            'fields.tarih',
            'fields.eposta',
            'fields.web',
            'fields.tur',
        ]);

        // Geçerli kayıt oluştur
        $this->post(route('veri.kayit.store'), [
            'data_category_id' => $category->id,
            'title' => 'Akıllı Sensör Buluşu',
            'fields' => [
                'basvuru_no' => 'TR-2026-9988',
                'butce' => '150000',
                'tarih' => '2026-05-10',
                'eposta' => 'bulus@tto.local',
                'web' => 'https://tto.example.edu.tr',
                'tur' => 'Patent',
                'uluslararasi' => '1',
            ],
        ])->assertRedirect();

        $record = DataRecord::where('title', 'Akıllı Sensör Buluşu')->firstOrFail();
        $this->assertSame('TR-2026-9988', $record->data['basvuru_no']);
        $this->assertTrue($record->data['uluslararasi']);

        // Detay + Liste + JSON içi arama + globalSearch
        $this->get(route('veri.kayit.show', $record))->assertOk()->assertSee('TR-2026-9988');
        $this->get(route('veri.kayit.index', ['kategori' => $category->id, 'q' => '9988']))
            ->assertOk()
            ->assertSee('Akıllı Sensör Buluşu');

        $global = DataRecord::globalSearch('9988');
        $this->assertCount(1, $global);
        $this->assertSame('Akıllı Sensör Buluşu', $global[0]['title']);

        // Güncelleme
        $this->put(route('veri.kayit.update', $record), [
            'title' => 'Akıllı Sensör v2',
            'fields' => [
                'basvuru_no' => 'TR-2026-9988',
                'tur' => 'Marka',
                'uluslararasi' => '0',
            ],
        ])->assertRedirect();
        $this->assertSame('Akıllı Sensör v2', $record->fresh()->title);

        // Arşivle & Geri Al
        $this->post(route('veri.kayit.arsivle', $record))->assertRedirect();
        $this->assertSame('arsiv', $record->fresh()->status);
        $this->assertTrue(AuditLog::where('module', 'veri')->where('action', 'archive')->exists());

        $this->post(route('veri.kayit.arsivle', $record))->assertRedirect();
        $this->assertSame('aktif', $record->fresh()->status);

        // Sil
        $this->delete(route('veri.kayit.destroy', $record))->assertRedirect();
        $this->assertDatabaseMissing('data_records', ['id' => $record->id]);
    }

    public function test_csv_template_import_with_row_errors_and_export(): void
    {
        $this->actingAsRole('yonetici');
        $category = DataCategory::create(['name' => 'Eğitimler', 'slug' => 'egitimler']);
        $category->fields()->createMany([
            ['label' => 'Eğitmen', 'key' => 'egitmen', 'type' => 'text', 'is_required' => true, 'sort_order' => 10],
            ['label' => 'Katılımcı', 'key' => 'katilimci', 'type' => 'number', 'is_required' => false, 'sort_order' => 20],
        ]);

        // Şablon indirme
        $tplResp = $this->get(route('veri.sablon', $category));
        $tplResp->assertOk();
        $this->assertStringContainsString('Eğitmen', $tplResp->streamedContent());

        // CSV içe aktarma: 1 geçerli + 1 hatalı satır
        $csvContent = "Başlık,Eğitmen,Katılımcı\n"
            ."Fikri Mülkiyet 101,Dr. Ahmet Yılmaz,45\n"
            ."Hatalı Satır,,sayi_degil\n";

        $csvFile = UploadedFile::fake()->createWithContent('egitimler.csv', $csvContent);

        $this->post(route('veri.ice-aktar'), [
            'data_category_id' => $category->id,
            'file' => $csvFile,
        ])->assertRedirect()
            ->assertSessionHas('import_errors')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('data_records', [
            'data_category_id' => $category->id,
            'title' => 'Fikri Mülkiyet 101',
        ]);
        $this->assertSame(1, DataRecord::count());
        $this->assertTrue(AuditLog::where('module', 'veri')->where('action', 'import')->exists());

        // CSV ve XLSX dışa aktarma
        $this->get(route('veri.disa-aktar', ['kategori' => $category->id, 'format' => 'csv']))->assertOk();
        $this->get(route('veri.disa-aktar', ['kategori' => $category->id, 'format' => 'xlsx']))->assertOk();
        $this->assertTrue(AuditLog::where('module', 'veri')->where('action', 'export')->exists());
    }

    public function test_goruntuleme_role_receives_403_on_write_and_manage_routes(): void
    {
        $this->actingAsRole('goruntuleme');
        $category = DataCategory::create(['name' => 'Etkinlikler', 'slug' => 'etkinlikler']);
        $record = DataRecord::create([
            'data_category_id' => $category->id,
            'title' => 'Bilgi Günü',
            'data' => [],
            'status' => 'aktif',
        ]);

        $this->get(route('veri.index'))->assertOk();
        $this->get(route('veri.kayit.index'))->assertOk();
        $this->get(route('veri.kayit.show', $record))->assertOk();

        $this->get(route('veri.kategoriler.index'))->assertForbidden();
        $this->post(route('veri.kategoriler.store'), ['name' => 'X'])->assertForbidden();
        $this->get(route('veri.kayit.create'))->assertForbidden();
        $this->post(route('veri.kayit.store'), ['data_category_id' => $category->id, 'title' => 'Y'])->assertForbidden();
        $this->put(route('veri.kayit.update', $record), ['title' => 'Z'])->assertForbidden();
        $this->post(route('veri.kayit.arsivle', $record))->assertForbidden();
        $this->delete(route('veri.kayit.destroy', $record))->assertForbidden();
        $this->get(route('veri.ice-aktar.form'))->assertForbidden();
        $this->get(route('veri.disa-aktar', ['kategori' => $category->id]))->assertForbidden();
    }
}
