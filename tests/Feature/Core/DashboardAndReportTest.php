<?php

namespace Tests\Feature\Core;

use App\Models\Personnel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class DashboardAndReportTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_dashboard_renders_real_counts(): void
    {
        $this->actingAsRole('yonetici');
        Personnel::create([
            'first_name' => 'Zeynep', 'last_name' => 'Kaya', 'department' => 'Proje Ofisi', 'status' => 'aktif',
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Eğitim ve Farkındalık')
            ->assertDontSee('Toplam Stok')
            ->assertSee('Aktif Personel');
    }

    public function test_reports_index_and_exports_work_with_permissions(): void
    {
        $this->actingAsRole('yonetici');
        Personnel::create([
            'first_name' => 'Ali', 'last_name' => 'Yılmaz', 'department' => 'Ar-Ge', 'status' => 'aktif',
            'national_id' => '12345678901',
        ]);

        $this->get('/raporlar')->assertOk()->assertSee('Personel Raporu');
        $this->get('/raporlar?tur=personel')->assertOk()->assertSee('Ali Yılmaz')->assertDontSee('12345678901');

        $this->get('/raporlar/personel/disa-aktar/csv')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->get('/raporlar/personel/disa-aktar/xlsx')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->get('/raporlar/personel/disa-aktar/pdf')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_viewer_can_view_reports_but_cannot_export(): void
    {
        $this->actingAsRole('goruntuleme');
        $this->get('/raporlar?tur=personel')->assertOk();
        $this->get('/raporlar/personel/disa-aktar/csv')->assertForbidden();
        $this->get('/raporlar/personel/disa-aktar/pdf')->assertForbidden();
    }
}
