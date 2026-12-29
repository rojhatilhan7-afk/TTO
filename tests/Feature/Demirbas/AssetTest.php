<?php

namespace Tests\Feature\Demirbas;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMaintenance;
use App\Models\AuditLog;
use App\Models\Personnel;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AssetTest extends TestCase
{
    use CreatesUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function makePersonnel(string $first = 'Ahmet', string $last = 'Yılmaz'): Personnel
    {
        return Personnel::create([
            'first_name' => $first,
            'last_name' => $last,
            'email' => strtolower($first.'.'.$last).rand(10, 99).'@tto.local',
            'department' => 'Proje Birimi',
            'title' => 'Uzman',
            'status' => 'aktif',
        ]);
    }

    public function test_asset_crud_with_private_invoice_upload_and_download(): void
    {
        Storage::fake('local');
        $this->actingAsRole('yonetici');

        $invoice = UploadedFile::fake()->create('fatura.pdf', 120, 'application/pdf');

        $this->post(route('demirbas.store'), [
            'asset_no' => 'DMB-2026-001',
            'name' => 'Dell Latitude 5540',
            'category' => 'Bilgisayar',
            'brand' => 'Dell',
            'model' => 'Latitude 5540',
            'serial_number' => 'SN-DELL-123',
            'purchase_date' => '2026-01-10',
            'price' => 45000,
            'invoice_no' => 'FTR-2026-99',
            'invoice' => $invoice,
            'warranty_end_date' => now()->addDays(15)->toDateString(),
            'location' => 'Kat 2 Oda 204',
            'unit' => 'TTO Merkez',
            'status' => 'aktif',
        ])->assertRedirect();

        $asset = Asset::where('asset_no', 'DMB-2026-001')->firstOrFail();
        $this->assertNotEmpty($asset->qr_token);
        $this->assertNotNull($asset->invoice_path);
        Storage::disk('local')->assertExists($asset->invoice_path);

        // Sayfalar 200
        $this->get(route('demirbas.index'))->assertOk()->assertSee('Dell Latitude 5540');
        $this->get(route('demirbas.show', $asset))->assertOk()->assertSee('SN-DELL-123');
        $this->get(route('demirbas.edit', $asset))->assertOk();
        $this->get(route('demirbas.zimmetler'))->assertOk();
        $this->get(route('demirbas.bakimlar'))->assertOk();

        // Fatura indir
        $this->get(route('demirbas.fatura', $asset))->assertOk();

        // Güncelle
        $this->put(route('demirbas.update', $asset), [
            'asset_no' => 'DMB-2026-001',
            'name' => 'Dell Latitude 5540 Pro',
            'status' => 'aktif',
        ])->assertRedirect(route('demirbas.show', $asset));
        $this->assertSame('Dell Latitude 5540 Pro', $asset->fresh()->name);

        // Sil (boşta olduğu için silinebilir)
        $this->delete(route('demirbas.destroy', $asset))->assertRedirect(route('demirbas.index'));
        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
    }

    public function test_viewer_role_cannot_modify_or_assign_assets(): void
    {
        $this->actingAsRole('goruntuleme');

        $personnel = $this->makePersonnel();
        $asset = Asset::create(['asset_no' => 'DMB-VIEW-1', 'name' => 'Monitör', 'status' => 'aktif']);

        // Görüntüleme izinli
        $this->get(route('demirbas.index'))->assertOk();
        $this->get(route('demirbas.show', $asset))->assertOk();
        $this->get(route('demirbas.zimmetler'))->assertOk();
        $this->get(route('demirbas.bakimlar'))->assertOk();
        $this->get(route('demirbas.qr', $asset))->assertOk();
        $this->get(route('demirbas.etiket', $asset))->assertOk();

        // Değişiklik / zimmet yasak (403)
        $this->get(route('demirbas.create'))->assertForbidden();
        $this->post(route('demirbas.store'), ['asset_no' => 'DMB-X', 'name' => 'X', 'status' => 'aktif'])->assertForbidden();
        $this->get(route('demirbas.edit', $asset))->assertForbidden();
        $this->put(route('demirbas.update', $asset), ['asset_no' => 'DMB-VIEW-1', 'name' => 'Y', 'status' => 'aktif'])->assertForbidden();
        $this->delete(route('demirbas.destroy', $asset))->assertForbidden();
        $this->post(route('demirbas.zimmetle', $asset), ['personnel_id' => $personnel->id])->assertForbidden();
        $this->post(route('demirbas.iade', $asset))->assertForbidden();
        $this->post(route('demirbas.devir', $asset), ['personnel_id' => $personnel->id])->assertForbidden();
        $this->post(route('demirbas.konum', $asset), ['location' => 'Yeni'])->assertForbidden();
        $this->post(route('demirbas.bakim.store', $asset), ['type' => 'bakim', 'started_at' => now()->toDateString(), 'description' => 'Test', 'status' => 'devam'])->assertForbidden();
    }

    public function test_assignment_double_assign_block_transfer_return_and_delete_guard(): void
    {
        $this->actingAsRole('yonetici');

        $p1 = $this->makePersonnel('Ali', 'Kaya');
        $p2 = $this->makePersonnel('Ayşe', 'Demir');
        $asset = Asset::create(['asset_no' => 'DMB-ZMT-1', 'name' => 'MacBook Pro', 'status' => 'aktif']);

        // Zimmetle
        $this->post(route('demirbas.zimmetle', $asset), [
            'personnel_id' => $p1->id,
            'delivery_note' => 'Şarj cihazı ile teslim edildi.',
        ])->assertRedirect(route('demirbas.show', $asset));

        $asset->refresh();
        $this->assertSame('zimmetli', $asset->status);
        $this->assertSame($p1->id, $asset->personnel_id);

        // Çift zimmet engeli
        $this->post(route('demirbas.zimmetle', $asset), [
            'personnel_id' => $p2->id,
        ])->assertSessionHasErrors('personnel_id');
        $this->assertSame($p1->id, $asset->fresh()->personnel_id);

        // Zimmetli demirbaş silinemez
        $this->delete(route('demirbas.destroy', $asset))->assertSessionHas('error');
        $this->assertDatabaseHas('assets', ['id' => $asset->id]);

        // Personel devri (tek transaction: p1 iade + p2 zimmet)
        $this->post(route('demirbas.devir', $asset), [
            'personnel_id' => $p2->id,
            'condition_on_return' => 'Sağlam',
            'delivery_note' => 'Devir teslim',
        ])->assertRedirect(route('demirbas.show', $asset));

        $asset->refresh();
        $this->assertSame($p2->id, $asset->personnel_id);
        $this->assertSame('zimmetli', $asset->status);
        $this->assertSame(2, AssetAssignment::where('asset_id', $asset->id)->count());
        $this->assertSame(1, AssetAssignment::where('asset_id', $asset->id)->whereNull('returned_at')->count());

        // İade al -> durum aktif, personnel_id null
        $this->post(route('demirbas.iade', $asset), [
            'condition_on_return' => 'Temiz',
            'return_note' => 'Görev değişikliği',
            'new_status' => 'aktif',
        ])->assertRedirect(route('demirbas.show', $asset));

        $asset->refresh();
        $this->assertSame('aktif', $asset->status);
        $this->assertNull($asset->personnel_id);
        $this->assertSame(0, AssetAssignment::where('asset_id', $asset->id)->whereNull('returned_at')->count());

        // AuditLog kayıtları
        $actions = AuditLog::where('module', 'demirbas')->where('record_id', $asset->id)->pluck('action')->all();
        $this->assertContains('assign', $actions);
        $this->assertContains('return', $actions);
    }

    public function test_location_and_maintenance_lifecycle(): void
    {
        $this->actingAsRole('yonetici');

        $asset = Asset::create(['asset_no' => 'DMB-BKM-1', 'name' => 'Projeksiyon', 'status' => 'aktif']);

        // Konum değiştir
        $this->post(route('demirbas.konum', $asset), [
            'location' => 'Toplantı Salonu 2',
            'unit' => 'İdari İşler',
        ])->assertRedirect(route('demirbas.show', $asset));
        $this->assertSame('Toplantı Salonu 2', $asset->fresh()->location);

        // Bakım aç (devam -> demirbaş durumu bakimda)
        $this->post(route('demirbas.bakim.store', $asset), [
            'type' => 'onarim',
            'started_at' => now()->toDateString(),
            'vendor' => 'Yetkili Servis',
            'cost' => 1500,
            'description' => 'Lamba değişimi',
            'status' => 'devam',
        ])->assertRedirect(route('demirbas.show', $asset));

        $this->assertSame('bakimda', $asset->fresh()->status);
        $maint = AssetMaintenance::where('asset_id', $asset->id)->firstOrFail();

        // Bakımı tamamla -> demirbaş durumu aktif
        $this->post(route('demirbas.bakim.tamamla', $maint))->assertRedirect();
        $this->assertSame('tamamlandi', $maint->fresh()->status);
        $this->assertSame('aktif', $asset->fresh()->status);
    }

    public function test_qr_svg_label_and_pdf_receipt_endpoints(): void
    {
        $this->actingAsRole('yonetici');

        $p = $this->makePersonnel('Mehmet', 'Öz');
        $asset = Asset::create(['asset_no' => 'DMB-PDF-1', 'name' => 'Yazıcı', 'status' => 'aktif']);

        $this->post(route('demirbas.zimmetle', $asset), [
            'personnel_id' => $p->id,
            'delivery_note' => 'Teslim edildi',
        ]);

        // QR SVG
        $qrResp = $this->get(route('demirbas.qr', $asset));
        $qrResp->assertOk();
        $this->assertStringContainsString('image/svg+xml', (string) $qrResp->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $qrResp->getContent());

        // Etiket
        $this->get(route('demirbas.etiket', $asset))->assertOk()->assertSee('DMB-PDF-1');

        // PDF tutanak
        $pdfResp = $this->get(route('demirbas.tutanak', $asset));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));
    }

    public function test_global_search_and_warranty_notification_alerts(): void
    {
        $expiring = Asset::create([
            'asset_no' => 'DMB-WRN-1',
            'name' => 'Sunucu Rack',
            'status' => 'aktif',
            'warranty_end_date' => now()->addDays(10)->toDateString(),
        ]);
        Asset::create([
            'asset_no' => 'DMB-WRN-2',
            'name' => 'Sunucu Yedek',
            'status' => 'aktif',
            'warranty_end_date' => now()->addDays(90)->toDateString(),
        ]);

        $this->assertCount(2, Asset::globalSearch('Sunucu'));

        $alerts = Asset::notificationAlerts();
        $this->assertCount(1, $alerts);
        $this->assertSame("demirbas-garanti-{$expiring->id}-{$expiring->warranty_end_date->format('Y-m-d')}", $alerts[0]['key']);
        $this->assertSame('demirbas.view', $alerts[0]['permission']);
    }
}
