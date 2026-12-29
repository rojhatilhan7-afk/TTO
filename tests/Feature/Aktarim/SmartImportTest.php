<?php

namespace Tests\Feature\Aktarim;

use App\Jobs\ProcessSmartImportJob;
use App\Models\Asset;
use App\Models\ImportBatch;
use App\Models\ImportTemplate;
use App\Models\Personnel;
use App\Models\TtoCollaboration;
use App\Models\TtoIpRecord;
use App\Models\TtoSupportRequest;
use App\Models\TtoTraining;
use App\Models\TtoVenture;
use App\Services\Import\SmartImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class SmartImportTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function makeSpreadsheetFile(string $filename, array $sheets, string $format = 'xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        foreach ($sheets as $title => $rows) {
            $ws = $spreadsheet->createSheet();
            $ws->setTitle($title);
            foreach ($rows as $rIdx => $row) {
                foreach ($row as $cIdx => $val) {
                    $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx + 1);
                    $ws->setCellValueExplicit($col.($rIdx + 1), (string) $val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
        }

        $tmp = tempnam(sys_get_temp_dir(), 'tto_test_').'.'.$format;
        if ($format === 'xls') {
            (new Xls($spreadsheet))->save($tmp);
            $mime = 'application/vnd.ms-excel';
        } else {
            (new Xlsx($spreadsheet))->save($tmp);
            $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        }
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile($tmp, $filename, $mime, null, true);
    }

    public function test_multi_sheet_xlsx_auto_detects_assets_handles_turkish_dates_currency_formula_injection_and_duplicates(): void
    {
        Storage::fake('local');
        $this->actingAsRole('yonetici');

        $person = Personnel::create(['first_name' => 'Ayşe', 'last_name' => 'Yılmaz', 'status' => 'aktif']);
        $existingAsset = Asset::create([
            'asset_no' => 'DMB-MEVCUT-1', 'name' => 'Eski Monitör', 'serial_number' => 'SN-999',
            'status' => 'aktif', 'price' => 5000,
        ]);

        // Çok sayfalı gerçek XLSX: 1. sayfa özet, 2. sayfa gerçek demirbaş listesi
        $file = $this->makeSpreadsheetFile('demirbas_envanter.xlsx', [
            'Özet' => [['Bilgi'], ['2026 TTO Envanteri']],
            'Demirbaşlar' => [
                ['Demirbaş Adı', 'Demirbaş Kodu', 'Seri No', 'Kategori', 'Bulunduğu Birim', 'Konum', 'Sorumlu Personel', 'Alım Tarihi', 'Tutar', 'Açıklama'],
                ['MacBook Pro 16', 'DMB-2026-101', 'SN-101', 'Bilgisayar', 'Proje Ofisi', 'Oda 204', 'Ayşe Yılmaz', '15.03.2026', '85.500,50 TL', '=SUM(1+1) Tehlikeli formül'],
                ['Güncellenmiş Monitör', 'DMB-MEVCUT-1', 'SN-999', 'Ekran', 'Ar-Ge', 'Oda 101', 'Ayşe Yılmaz', '10.02.2026', '₺7.250,00', 'Mevcut eşleşme'],
                ['', 'DMB-HATA-1', 'SN-ERR', 'Diğer', '', '', '', 'gecersiz-tarih', 'abc', 'Eksik ad ve hatalı tarih'],
                ['Mükerrer Cihaz', 'DMB-2026-101', 'SN-DUP', 'Bilgisayar', 'Ofis', 'Oda 1', '', '01.01.2026', '1000', 'Dosya içi mükerrer'],
            ],
        ], 'xlsx');

        // Adım 1: Yükle
        $this->post('/veri-aktarimi/yukle', ['file' => $file])->assertRedirect();
        $batch = ImportBatch::latest('id')->firstOrFail();
        $this->assertCount(2, $batch->sheets_json);

        // Adım 3-5: 2. sayfayı ('Demirbaşlar') seç, şablon kaydet ve analiz et
        $this->post("/veri-aktarimi/{$batch->id}/analiz", [
            'target_module' => 'demirbas',
            'selected_sheet' => 'Demirbaşlar',
            'save_template_name' => 'TTO Demirbaş Şablonu',
        ])->assertRedirect();

        $batch->refresh();
        $this->assertSame(4, $batch->total_rows);
        $this->assertSame(1, $batch->new_rows);
        $this->assertSame(1, $batch->update_candidate_rows);
        $this->assertSame(1, $batch->error_rows);
        $this->assertSame(1, $batch->duplicate_rows);
        $this->assertDatabaseHas('import_templates', ['name' => 'TTO Demirbaş Şablonu', 'target_module' => 'demirbas']);

        // Onay kutusu işaretlenmeden aktarım yapılamaz
        $this->post("/veri-aktarimi/{$batch->id}/aktar", [])->assertSessionHasErrors('confirm_import');
        $this->assertDatabaseMissing('assets', ['asset_no' => 'DMB-2026-101']);

        // Onayla ve aktar (update_existing = false -> mevcut kayıt korunur!)
        $this->post("/veri-aktarimi/{$batch->id}/aktar", ['confirm_import' => 1, 'update_existing' => 0])->assertRedirect();

        $batch->refresh();
        $this->assertSame(1, $batch->imported_count);
        $this->assertSame(0, $batch->updated_count);
        $this->assertSame(1, $batch->skipped_count);
        $this->assertSame(2, $batch->failed_count);

        $created = Asset::where('asset_no', 'DMB-2026-101')->firstOrFail();
        $this->assertSame($person->id, $created->personnel_id);
        $this->assertEquals(85500.50, (float) $created->price);
        $this->assertSame('2026-03-15', $created->purchase_date->format('Y-m-d'));
        // Formül enjeksiyonu temizlenmiş olmalı (= ile başlamamalı)
        $this->assertFalse(str_starts_with((string) $created->notes, '='));
        // Mevcut kayıt değiştirilmemiş olmalı
        $this->assertSame('Eski Monitör', $existingAsset->fresh()->name);

        // Raporlarda ve hata raporunda görünmeli (PDF, XLSX, CSV)
        $this->get('/raporlar?tur=demirbas_analiz')->assertOk()->assertSee('Bilgisayar');
        $this->get('/raporlar/demirbas_analiz/disa-aktar/xlsx')->assertOk();
        $this->get('/raporlar/demirbas_analiz/disa-aktar/pdf')->assertOk();
        $this->get("/veri-aktarimi/{$batch->id}/hata-raporu")->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_legacy_xls_and_turkish_csv_are_read_and_controlled_rollback_preserves_modified_records(): void
    {
        Storage::fake('local');
        $this->actingAsRole('yonetici');

        // 1. Gerçek binary .xls (BIFF8) dosyası ile 2 yeni demirbaş aktar
        $xlsFile = $this->makeSpreadsheetFile('eski_envanter.xls', [
            'Sayfa1' => [
                ['Demirbaş Adı', 'Demirbaş Kodu', 'Kategori', 'Tutar'],
                ['Projeksiyon Cihazı', 'DMB-XLS-1', 'Görüntü', '15.000,00 TL'],
                ['Lazer Yazıcı', 'DMB-XLS-2', 'Baskı', '9.500,00 TL'],
            ],
        ], 'xls');

        $this->post('/veri-aktarimi/yukle', ['file' => $xlsFile])->assertRedirect();
        $batch = ImportBatch::latest('id')->firstOrFail();
        $this->assertSame('demirbas', $batch->detected_module);

        $this->post("/veri-aktarimi/{$batch->id}/aktar", ['confirm_import' => 1])->assertRedirect();
        $this->assertSame(2, $batch->fresh()->imported_count);

        $a1 = Asset::where('asset_no', 'DMB-XLS-1')->firstOrFail();
        $a2 = Asset::where('asset_no', 'DMB-XLS-2')->firstOrFail();

        // a2 kaydını sonradan başka bir işlemle değiştir -> geri alma a2'yi KORUMALI, sadece a1'i silmeli!
        $this->travel(5)->seconds();
        $a2->update(['location' => 'Toplantı Salonu']);

        $this->post("/veri-aktarimi/{$batch->id}/geri-al")->assertRedirect();
        $this->assertDatabaseMissing('assets', ['id' => $a1->id]);
        $this->assertDatabaseHas('assets', ['id' => $a2->id, 'location' => 'Toplantı Salonu']);
        $this->assertSame('geri_alindi', $batch->fresh()->status);

        // 2. Türkçe karakterli CSV ile Eğitim modülüne aktarım
        $csvContent = "\xEF\xBB\xBFEğitim Başlığı;Eğitim Kodu;Başlangıç Tarihi;Eğitmen\nFikrî Mülkiyet Atölyesi;EGT-CSV-1;20.05.2026;Prof. Dr. Özgür Şahin\n";
        $csvFile = UploadedFile::fake()->createWithContent('egitimler.csv', $csvContent);

        $this->post('/veri-aktarimi/yukle', ['file' => $csvFile, 'target_module' => 'egitim'])->assertRedirect();
        $csvBatch = ImportBatch::latest('id')->firstOrFail();
        $this->post("/veri-aktarimi/{$csvBatch->id}/aktar", ['confirm_import' => 1])->assertRedirect();
        $this->assertDatabaseHas('tto_trainings', ['code' => 'EGT-CSV-1', 'title' => 'Fikrî Mülkiyet Atölyesi']);
    }

    public function test_large_file_dispatches_queue_job_and_unauthorized_users_are_blocked(): void
    {
        Storage::fake('local');
        Queue::fake();

        // Salt görüntüleme rolü yükleme/aktarım/geri alma yapamaz (403)
        $this->actingAsRole('goruntuleme');
        $small = UploadedFile::fake()->createWithContent('test.csv', "Başlık\nDeneme\n");
        $this->post('/veri-aktarimi/yukle', ['file' => $small])->assertForbidden();

        // 210 satırlı büyük CSV -> otomatik olarak ProcessSmartImportJob kuyruğuna alınır
        $this->actingAsRole('yonetici');
        $lines = ["Buluş Adı;Kayıt No;Buluşçular"];
        for ($i = 1; $i <= 210; $i++) {
            $lines[] = "Buluş {$i};FSMH-BIG-{$i};Buluşçu {$i}";
        }
        $bigCsv = UploadedFile::fake()->createWithContent('buyuk_fsmh.csv', implode("\n", $lines));
        $this->post('/veri-aktarimi/yukle', ['file' => $bigCsv, 'target_module' => 'fsmh'])->assertRedirect();

        $bigBatch = ImportBatch::latest('id')->firstOrFail();
        $this->assertSame(210, $bigBatch->total_rows);

        $this->post("/veri-aktarimi/{$bigBatch->id}/aktar", ['confirm_import' => 1])->assertRedirect();
        Queue::assertPushed(ProcessSmartImportJob::class);
        $this->assertSame('kuyrukta', $bigBatch->fresh()->status);

        // Job'ı gerçek servisle çalıştır ve 210 kaydın aktarıldığını doğrula
        app(SmartImportService::class)->processBatch($bigBatch);
        $this->assertSame(210, $bigBatch->fresh()->imported_count);
        $this->assertSame(210, TtoIpRecord::count());
    }
}
