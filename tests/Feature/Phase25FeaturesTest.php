<?php

namespace Tests\Feature;

use App\Jobs\GenerateDueNotificationsJob;
use App\Models\Asset;
use App\Models\CalculationHistory;
use App\Models\NotificationDelivery;
use App\Models\NotificationPreference;
use App\Models\NotificationRule;
use App\Models\OfficialCorrespondence;
use App\Models\TtoProject;
use App\Models\TtoTraining;
use App\Services\Calculator\CorporateCalculatorService;
use App\Services\Notifications\CentralNotificationEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class Phase25FeaturesTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_meal_calculations_single_bulk_vat_discount_decimals_and_negative_rejection(): void
    {
        $calc = app(CorporateCalculatorService::class);

        // 1. Kişi başı yemek: 250 TL × 2 öğün × 3 gün = 1500/kişi × 20 kişi = 30.000; %10 indirim -> 27.000; %10 KDV -> 29.700
        $res = $calc->compute('egitim', 'yemek_kisi_basi', [
            'meal_type' => 'ogle',
            'unit_price' => '250,00',
            'participants' => 20,
            'meal_count' => 2,
            'days' => 3,
            'discount_rate' => 10,
            'vat_rate' => 10,
        ]);
        $this->assertEquals(1500.0, $res['Kişi Başı Toplam (₺)']);
        $this->assertEquals(30000.0, $res['Ara Toplam (₺)']);
        $this->assertEquals(3000.0, $res['İndirim Tutarı (₺)']);
        $this->assertEquals(2700.0, $res['KDV Tutarı (₺)']);
        $this->assertEquals(29700.0, $res['Genel Toplam Maliyet (₺)']);

        // 2. Toplu yemek: 25×250 + 25×150 + 25×75 + 25×50 = 6250 + 3750 + 1875 + 1250 = 13.125
        $bulk = $calc->compute('egitim', 'yemek_toplu', [
            'items' => [
                ['meal_type' => 'ogle', 'participants' => 25, 'unit_price' => 250, 'meal_count' => 1, 'days' => 1],
                ['meal_type' => 'aksam', 'participants' => 25, 'unit_price' => 150, 'meal_count' => 1, 'days' => 1],
                ['meal_type' => 'kahvalti', 'participants' => 25, 'unit_price' => 75, 'meal_count' => 1, 'days' => 1],
                ['meal_type' => 'ikram', 'participants' => 25, 'unit_price' => 50, 'meal_count' => 1, 'days' => 1],
            ],
            'vat_rate' => 0,
            'discount_rate' => 0,
        ]);
        $this->assertEquals(13125.0, $bulk['Genel Toplam Maliyet (₺)']);
        $this->assertEquals(525.0, $bulk['Kişi Başı Ortalama (₺)']);

        // 3. Negatif değer reddedilmeli
        $this->expectException(\InvalidArgumentException::class);
        $calc->compute('egitim', 'yemek_kisi_basi', ['unit_price' => -50, 'participants' => 10]);
    }

    public function test_transport_calculations_one_way_round_trip_no_double_charge_and_vehicle_rental(): void
    {
        $calc = app(CorporateCalculatorService::class);

        // Tek yön fiyat + gidiş-dönüş (×2): 100 × 2 × 1 × 10 + 500 = 2500
        $rt = $calc->compute('egitim', 'ulasim_kisi_basi', [
            'transport_type' => 'otobus',
            'trip_mode' => 'tek_yon_gidis_donus',
            'unit_price' => 100,
            'participants' => 10,
            'days' => 1,
            'extra_cost' => 500,
        ]);
        $this->assertEquals(200.0, $rt['Kişi Başı Ulaşım (₺)']);
        $this->assertEquals(2500.0, $rt['Genel Toplam Ulaşım (₺)']);

        // Fiyat zaten gidiş-dönüş (×1 — iki kez çarpılmamalı!)
        $already = $calc->compute('egitim', 'ulasim_kisi_basi', [
            'transport_type' => 'ucak',
            'trip_mode' => 'fiyat_gidis_donus',
            'unit_price' => 3000,
            'participants' => 5,
            'days' => 1,
        ]);
        $this->assertEquals(3000.0, $already['Kişi Başı Ulaşım (₺)']);
        $this->assertEquals(15000.0, $already['Genel Toplam Ulaşım (₺)']);

        // Toplu ulaşım + araç kiralama: (20×150×2 = 6000) + (2×4500 = 9000) = 15.000
        $bulk = $calc->compute('egitim', 'ulasim_toplu', [
            'items' => [
                ['transport_type' => 'otobus', 'pricing_mode' => 'kisi_basi', 'quantity' => 20, 'unit_price' => 150, 'trip_mode' => 'tek_yon_gidis_donus', 'days' => 1],
                ['transport_type' => 'minibus', 'pricing_mode' => 'arac_kiralama', 'quantity' => 2, 'unit_price' => 4500, 'trip_mode' => 'fiyat_gidis_donus', 'days' => 1],
            ],
            'extra_cost' => 1000,
        ]);
        $this->assertEquals(16000.0, $bulk['Genel Toplam Ulaşım (₺)']);
    }

    public function test_event_total_budget_and_exports_preserve_history(): void
    {
        $admin = $this->userWithRole('super-admin');
        $training = TtoTraining::create([
            'code' => 'EGT-BGT-1',
            'title' => 'Bütçe Test Eğitimi',
            'type' => 'workshop',
            'start_date' => '2027-02-01',
            'status' => 'planlandi',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('hesaplama.compute'), [
            'category' => 'egitim',
            'operation' => 'etkinlik_butce',
            'source_module' => 'egitim',
            'source_record_id' => $training->id,
            'inputs' => [
                'participants' => 25,
                'meal_total' => 13125,
                'transport_total' => 16000,
                'trainer_cost' => 9000,
                'accommodation_cost' => 0,
                'venue_cost' => 5000,
                'equipment_cost' => 2500,
                'stationery_cost' => 1500,
                'other_cost' => 875,
            ],
        ])->assertRedirect();

        $hist = CalculationHistory::first();
        $this->assertNotNull($hist);
        $this->assertEquals(48000.0, $hist->outputs_json['Genel Etkinlik Bütçesi (₺)']);
        $this->assertEquals(1920.0, $hist->outputs_json['Kişi Başı Etkinlik Maliyeti (₺)']);

        $this->actingAs($admin)->get(route('hesaplama.export', 'pdf'))->assertOk();
        $this->actingAs($admin)->get(route('hesaplama.export', 'xlsx'))->assertOk();
    }

    public function test_central_notification_engine_deduplication_cancellation_rbac_and_unknown_warranty(): void
    {
        $today = Carbon::create(2027, 1, 10)->startOfDay();
        $admin = $this->userWithRole('super-admin');
        $noAccess = $this->userWithRole('goruntuleme');
        // Salt görüntüleme kullanıcısının tüm izinlerini kaldır -> hiçbir bildirim almamalı
        $noAccess->role->permissions()->detach();

        // 1. 7 gün sonra eğitim
        $training = TtoTraining::create([
            'code' => 'EGT-NTF-1',
            'title' => 'Yapay Zeka Eğitimi',
            'type' => 'egitim_programi',
            'start_date' => $today->copy()->addDays(7)->toDateString(),
            'start_time' => '09:30',
            'status' => 'planlandi',
            'created_by' => $admin->id,
        ]);

        // 2. İptal edilmiş eğitim (bildirim üretilmemeli!)
        TtoTraining::create([
            'code' => 'EGT-CANCEL',
            'title' => 'İptal Edilen Eğitim',
            'type' => 'seminer',
            'start_date' => $today->copy()->addDays(7)->toDateString(),
            'status' => 'iptal',
            'created_by' => $admin->id,
        ]);

        // 3. 3 gün sonra garanti bitişi + garanti bilgisi olmayan demirbaş (uyarı almamalı!)
        $assetWithWarranty = Asset::create([
            'asset_no' => 'TTO-WAR-1',
            'name' => 'Dell Latitude 5450',
            'serial_number' => 'SN-991',
            'has_warranty' => true,
            'warranty_end_date' => $today->copy()->addDays(3)->toDateString(),
            'status' => 'aktif',
        ]);
        $assetUnknown = Asset::create([
            'asset_no' => 'TTO-NOWAR',
            'name' => 'Garantisiz Masa',
            'has_warranty' => null,
            'warranty_end_date' => null,
            'status' => 'aktif',
        ]);

        // 4. Yarın son günü olan yazışma
        OfficialCorrespondence::create([
            'tracking_no' => 'YZS-NTF-1',
            'direction' => 'expected',
            'institution' => 'TÜBİTAK',
            'subject' => 'Proje Cevap Yazısı',
            'letter_date' => $today->copy()->subDays(5)->toDateString(),
            'due_date' => $today->copy()->addDay()->toDateString(),
            'status' => 'cevap_bekleniyor',
            'created_by' => $admin->id,
        ]);

        // 5. Tarihi geçmiş proje
        TtoProject::create([
            'project_no' => 'PRJ-NTF-1',
            'title' => 'Geciken Proje',
            'end_date' => $today->copy()->subDays(2)->toDateString(),
            'status' => 'devam_ediyor',
            'created_by' => $admin->id,
        ]);

        $engine = app(CentralNotificationEngine::class);
        $first = $engine->run($today);

        // 4 kayıt için 4 bildirim admin'e oluşmalı; yetkisiz kullanıcıya 0!
        $this->assertSame(4, $first['created']);
        $this->assertSame(4, $admin->unreadNotifications()->count());
        $this->assertSame(0, $noAccess->unreadNotifications()->count());
        $this->assertDatabaseMissing('notification_deliveries', ['source_type' => 'demirbas', 'source_id' => $assetUnknown->id]);
        $this->assertDatabaseHas('notification_deliveries', ['source_type' => 'demirbas', 'source_id' => $assetWithWarranty->id, 'reminder_type' => 'before_3d']);

        // Aynı gün 2. kez çalışınca TEKRAR bildirim oluşturmamalı (dedup_key UNIQUE)
        $second = $engine->run($today);
        $this->assertSame(0, $second['created']);

        // Eğitim tarihi değiştirilince eski tarihin bildirimi iptal edilmeli
        $training->update(['start_date' => $today->copy()->addDays(15)->toDateString()]);
        $third = $engine->run($today);
        $this->assertGreaterThanOrEqual(1, $third['cancelled']);
        $this->assertSame(1, $third['created']); // yeni 15 gün hatırlatması

        // Bildirim açma -> okundu işaretleme ve yönlendirme + polling JSON
        $firstNotif = $admin->unreadNotifications()->first();
        $this->actingAs($admin)->get(route('bildirim.ac', $firstNotif->id))->assertRedirect();
        $this->assertNotNull($firstNotif->fresh()->read_at);

        $this->actingAs($admin)->getJson(route('bildirim.durum'))->assertOk()->assertJsonStructure(['unread', 'latest']);

        // Zorunlu güvenlik bildirimi kullanıcı tarafından kapatılamamalı
        $this->actingAs($admin)->post(route('bildirim.tercihler'), ['prefs' => ['guvenlik' => []]])->assertRedirect();
        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $admin->id,
            'category' => 'guvenlik',
            'in_app_enabled' => true,
        ]);

        // Queue dispatch testi
        Queue::fake();
        GenerateDueNotificationsJob::dispatch();
        Queue::assertPushed(GenerateDueNotificationsJob::class);
    }
}
