<?php

namespace Tests\Feature\Aktarim;

use App\Models\Asset;
use App\Models\Document;
use App\Models\ImportBatch;
use App\Models\Role;
use App\Models\TtoProject;
use App\Models\TtoTraining;
use App\Models\TtoTrainingParticipant;
use App\Models\User;
use App\Services\Import\SmartImportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;
use ZipArchive;

class Phase23RealFilesTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = $this->userWithRole('super-admin');
    }

    private function fixtureUpload(string $filename): UploadedFile
    {
        $source = base_path('tests/Fixtures/phase23/'.$filename);
        $this->assertFileExists($source, "Gerçek test dosyası bulunamadı: {$source}");
        $tmp = tempnam(sys_get_temp_dir(), 'tto_real_').'.xlsx';
        copy($source, $tmp);

        return new UploadedFile(
            $tmp,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_real_demirbas_excel_detects_row3_headers_imports_all_10_assets_with_names_and_unknown_warranty(): void
    {
        $service = app(SmartImportService::class);
        $batch = $service->uploadAndAnalyze($this->fixtureUpload('TTO_Tahmini_Demirbas_Listesi.xlsx'), $this->admin);

        $this->assertSame('demirbas', $batch->detected_module);
        $this->assertSame(3, $batch->header_row_index);
        $this->assertSame(10, $batch->total_rows);
        $this->assertSame(10, $batch->new_rows);
        $this->assertSame(0, $batch->error_rows);
        $this->assertSame('Demirbaş Adı', $batch->mapping_json['name'] ?? null);
        $this->assertSame('Demirbaş Kodu', $batch->mapping_json['asset_no'] ?? null);

        $executed = $service->confirmAndExecute($batch, $this->admin);
        $this->assertSame('tamamlandi', $executed->status);
        $this->assertSame(10, $executed->imported_count);
        $this->assertSame(0, $executed->failed_count);

        $this->assertSame(10, Asset::count());
        $this->assertSame(0, Asset::whereNull('name')->orWhere('name', '')->count());

        $laptop = Asset::where('asset_no', 'TTO-DM-2026-001')->first();
        $this->assertNotNull($laptop);
        $this->assertStringContainsString('Dizüstü Bilgisayar', $laptop->name);
        $this->assertSame('Dell', $laptop->brand);
        $this->assertSame('DL5450-8K21', $laptop->serial_number);
        $this->assertSame('aktif', $laptop->status);
        // Garanti bilgisi dosyada yok → 'bilinmiyor' olmalı, ASLA 'yok' olmamalı!
        $this->assertNull($laptop->has_warranty);
        $this->assertSame('bilinmiyor', $laptop->warranty_status);
    }

    public function test_real_garanti_excel_zero_errors_computes_expired_approaching_and_active_statuses(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 29, 10, 0, 0));

        try {
            $service = app(SmartImportService::class);
            $batch = $service->uploadAndAnalyze($this->fixtureUpload('TTO_Garanti_Suresi_Yaklasan_Demirbaslar.xlsx'), $this->admin);

            $this->assertSame('demirbas', $batch->detected_module);
            $this->assertSame(3, $batch->header_row_index);
            $this->assertSame(7, $batch->total_rows);
            $this->assertSame(0, $batch->error_rows);
            $this->assertSame(7, $batch->new_rows);

            $executed = $service->confirmAndExecute($batch, $this->admin);
            $this->assertSame('tamamlandi', $executed->status);
            $this->assertSame(7, $executed->imported_count);
            $this->assertSame(0, $executed->failed_count);

            // 15.11.2026 → süresi dolmuş
            $expired = Asset::where('asset_no', 'TTO-DM-2024-018')->first();
            $this->assertNotNull($expired);
            $this->assertTrue($expired->has_warranty);
            $this->assertSame('suresi_dolmus', $expired->warranty_status);
            $this->assertSame('Tekno Ofis A.Ş.', $expired->supplier);

            // 08.01.2027 (10 gün) ve 25.01.2027 (27 gün — Excel metni '30 günden fazla' dese bile dinamik yaklasiyor!)
            $soon = Asset::where('asset_no', 'TTO-DM-2025-014')->first();
            $this->assertSame('yaklasiyor', $soon->warranty_status);

            $row10 = Asset::where('asset_no', 'TTO-DM-2025-041')->first();
            $this->assertSame('yaklasiyor', $row10->warranty_status);

            // 14.02.2027 (47 gün) → aktif
            $active = Asset::where('asset_no', 'TTO-DM-2025-033')->first();
            $this->assertSame('aktif', $active->warranty_status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_real_egitim_katilimci_excel_creates_parent_training_and_6_linked_participants_without_duplicates(): void
    {
        $service = app(SmartImportService::class);
        $batch = $service->uploadAndAnalyze($this->fixtureUpload('TTO_Yapay_Zeka_Egitim_Katilimci_Listesi.xlsx'), $this->admin);

        $this->assertSame('egitim', $batch->detected_module);
        $this->assertSame(3, $batch->header_row_index);
        $this->assertSame(6, $batch->total_rows);
        $this->assertSame(6, $batch->new_rows);
        $this->assertSame(0, $batch->error_rows);
        $this->assertSame(0, $batch->duplicate_rows);

        $executed = $service->confirmAndExecute($batch, $this->admin);
        $this->assertSame('tamamlandi', $executed->status);
        $this->assertSame(6, $executed->imported_count);

        $this->assertSame(1, TtoTraining::count());
        $training = TtoTraining::where('code', 'EGT-2027-001')->first();
        $this->assertNotNull($training);
        $this->assertStringContainsString('Yapay Zek', $training->title);
        $this->assertSame(25, $training->capacity);
        $this->assertSame(6, $training->participants()->count());
        $this->assertSame(5, $training->participants()->where('registration_status', 'kesin_kayit')->count());
        $this->assertSame(1, $training->participants()->where('registration_status', 'beklemede')->count());

        // Aynı dosyanın tekrar yüklenmesinde SHA-256 uyarısı ve mevcut katılımcı eşleşmesi oluşmalı
        $secondBatch = $service->uploadAndAnalyze($this->fixtureUpload('TTO_Yapay_Zeka_Egitim_Katilimci_Listesi.xlsx'), $this->admin);
        $this->assertNotNull($secondBatch->analysis_summary_json['duplicate_file_batch'] ?? null);
        $this->assertSame(6, $secondBatch->update_candidate_rows);
        $this->assertSame(0, $secondBatch->new_rows);
    }

    public function test_docx_and_pdf_project_import_extracts_fields_and_attaches_source_document(): void
    {
        // Gerçek minimal DOCX oluştur
        $docxPath = tempnam(sys_get_temp_dir(), 'tto_proj_').'.docx';
        $zip = new ZipArchive();
        $zip->open($docxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $xml = '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .'<w:p><w:r><w:t>Proje Adı: Akıllı Kampüs Enerji İzleme Platformu</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t>Proje Numarası: PRJ-2026-801</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t>Proje Yürütücüsü: Prof. Dr. Ayşe Kaya</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t>İlgili Kurum: Üniversite TTO</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t>Toplam Bütçe: 450.000,00 TL</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t>Başlangıç Tarihi: 01.02.2027</w:t></w:r></w:p>'
            .'</w:body></w:document>';
        $zip->addFromString('word/document.xml', $xml);
        $zip->close();

        $docxUpload = new UploadedFile(
            $docxPath,
            'proje_basvurusu.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );

        $service = app(SmartImportService::class);
        $batch = $service->uploadAndAnalyze($docxUpload, $this->admin);

        $this->assertSame('proje', $batch->detected_module);
        $this->assertSame(1, $batch->total_rows);
        $this->assertNotEmpty($batch->content_preview_text);

        $executed = $service->confirmAndExecute($batch, $this->admin);
        $this->assertSame('tamamlandi', $executed->status);
        $this->assertSame(1, $executed->imported_count);

        $project = TtoProject::where('project_no', 'PRJ-2026-801')->first();
        $this->assertNotNull($project);
        $this->assertSame('Akıllı Kampüs Enerji İzleme Platformu', $project->title);
        $this->assertSame('Prof. Dr. Ayşe Kaya', $project->coordinator_name);
        $this->assertEquals(450000.00, (float) $project->total_budget);
        $this->assertNotNull($project->source_document_id);
        $this->assertDatabaseHas('documents', [
            'id' => $project->source_document_id,
            'module_key' => 'proje',
            'attachable_type' => 'proje',
            'attachable_id' => $project->id,
        ]);

        // Gerçek minimal PDF (metin katmanlı) testi
        $pdfPath = tempnam(sys_get_temp_dir(), 'tto_proj_').'.pdf';
        $pdfContent = "%PDF-1.4\n1 0 obj << /Length 120 >> stream\nBT /F1 12 Tf 72 720 Td (Proje Adi: PDF Biyoteknoloji Projesi) Tj 0 -20 Td (Proje Numarasi: PRJ-2026-902) Tj ET\nendstream endobj\n%%EOF";
        file_put_contents($pdfPath, $pdfContent);

        $pdfUpload = new UploadedFile($pdfPath, 'proje_ozeti.pdf', 'application/pdf', null, true);
        $pdfBatch = $service->uploadAndAnalyze($pdfUpload, $this->admin, 'proje');
        $this->assertSame('pdf', $pdfBatch->extension);
        $this->assertStringContainsString('PDF Biyoteknoloji Projesi', (string) $pdfBatch->content_preview_text);
    }

    public function test_corrupt_xlsx_and_invalid_extension_are_rejected_safely(): void
    {
        $corrupt = UploadedFile::fake()->createWithContent('bozuk.xlsx', 'this is not a valid zip archive');
        $this->actingAs($this->admin)
            ->post(route('aktarim.upload'), ['file' => $corrupt])
            ->assertSessionHasErrors('file');

        $phpFile = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->actingAs($this->admin)
            ->post(route('aktarim.upload'), ['file' => $phpFile])
            ->assertSessionHasErrors('file');
    }

    public function test_conflicting_warranty_dates_are_flagged_and_not_silently_imported(): void
    {
        $csv = "Demirbaş Kodu;Demirbaş Adı;Garanti Var mı?;Garanti Başlangıç;Garanti Bitiş\n"
            ."DMB-ERR-1;Test Cihazı;Hayır;01.01.2026;01.01.2028\n";
        $upload = UploadedFile::fake()->createWithContent('celiskili_garanti.csv', $csv);

        $service = app(SmartImportService::class);
        $batch = $service->uploadAndAnalyze($upload, $this->admin, 'demirbas');

        $this->assertSame(1, $batch->error_rows);
        $this->assertSame(0, $batch->new_rows);
    }

    public function test_project_module_routes_and_rollback_work(): void
    {
        $this->actingAs($this->admin)
            ->get(route('proje.index'))
            ->assertOk()
            ->assertSee('Proje Yönetimi');

        // Rollback test on real demirbas batch
        $service = app(SmartImportService::class);
        $batch = $service->uploadAndAnalyze($this->fixtureUpload('TTO_Tahmini_Demirbas_Listesi.xlsx'), $this->admin);
        $service->confirmAndExecute($batch, $this->admin);
        $this->assertSame(10, Asset::count());

        $res = $service->rollbackBatch($batch->fresh(), $this->admin);
        $this->assertSame(10, $res['deleted']);
        $this->assertSame(0, Asset::count());
    }
}
