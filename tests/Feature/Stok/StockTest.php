<?php

namespace Tests\Feature\Stok;

use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * Aşama 2.1: Stok Yönetimi aktif web erişiminden kaldırılmıştır;
 * ancak mevcut tablolar, geçmiş veriler ve veri bütünlüğü kuralları korunmaktadır.
 */
class StockTest extends TestCase
{
    use CreatesUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_deactivated_stock_routes_are_blocked_with_403(): void
    {
        $this->actingAsRole('super-admin');

        foreach (['/stok', '/stok/olustur', '/stok/depolar', '/stok-hareketleri'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/stok', ['name' => 'Test'])->assertForbidden();
    }

    public function test_stock_tables_and_service_integrity_are_preserved_for_historical_data(): void
    {
        $this->actingAsRole('yonetici');
        $service = app(StockService::class);

        $w1 = Warehouse::create(['name' => 'Arşiv Depo 1', 'code' => 'ARC-1', 'is_active' => true]);
        $w2 = Warehouse::create(['name' => 'Arşiv Depo 2', 'code' => 'ARC-2', 'is_active' => true]);
        $item = StockItem::create(['name' => 'Geçmiş Ürün', 'code' => 'ARC-001', 'unit' => 'Adet', 'min_stock' => 5, 'is_active' => true]);

        $service->in($item, $w1, 20, null, 'ARŞİV');
        $service->transfer($item, $w1, $w2, 8);
        $this->assertEquals(20.0, (float) $item->fresh()->quantity);

        $movement = StockMovement::firstOrFail();
        $this->assertFalse($movement->update(['quantity' => 999]));
        $this->assertFalse((bool) $movement->delete());

        $this->expectException(ValidationException::class);
        $service->out($item, $w2, 50);
    }
}
