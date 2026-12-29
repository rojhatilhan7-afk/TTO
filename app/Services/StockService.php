<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function in(
        StockItem $item,
        Warehouse $warehouse,
        float $quantity,
        ?float $unitPrice = null,
        ?string $reference = null,
        ?string $note = null,
    ): StockMovement {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Giriş miktarı 0\'dan büyük olmalıdır.']);
        }

        return DB::transaction(function () use ($item, $warehouse, $quantity, $unitPrice, $reference, $note) {
            $lockedItem = StockItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $level = $this->lockLevel($lockedItem->id, $warehouse->id);

            $before = (float) $level->quantity;
            $after = round($before + $quantity, 2);

            $level->quantity = $after;
            $level->save();

            $this->syncItemTotal($lockedItem);

            $movement = StockMovement::create([
                'stock_item_id' => $lockedItem->id,
                'warehouse_id' => $warehouse->id,
                'type' => 'giris',
                'quantity' => round($quantity, 2),
                'quantity_before' => $before,
                'quantity_after' => $after,
                'unit_price' => $unitPrice,
                'reference' => $reference,
                'note' => $note,
                'user_id' => Auth::id(),
                'created_at' => now(),
            ]);

            AuditLog::record(
                'stok',
                'stock_in',
                "{$lockedItem->name} ({$lockedItem->code}) için {$warehouse->name} deposuna {$quantity} {$lockedItem->unit} giriş yapıldı.",
                $lockedItem,
                ['warehouse_id' => $warehouse->id, 'quantity' => $before],
                ['warehouse_id' => $warehouse->id, 'quantity' => $after, 'delta' => $quantity, 'reference' => $reference],
            );

            return $movement;
        });
    }

    public function out(
        StockItem $item,
        Warehouse $warehouse,
        float $quantity,
        ?float $unitPrice = null,
        ?string $reference = null,
        ?string $note = null,
    ): StockMovement {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Çıkış miktarı 0\'dan büyük olmalıdır.']);
        }

        return DB::transaction(function () use ($item, $warehouse, $quantity, $unitPrice, $reference, $note) {
            $lockedItem = StockItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $level = $this->lockLevel($lockedItem->id, $warehouse->id);

            $before = (float) $level->quantity;
            if ($before < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Seçili depoda ({$warehouse->name}) yeterli stok bulunmuyor. Mevcut: ".number_format($before, 2, ',', '.')." {$lockedItem->unit}.",
                ]);
            }

            $after = round($before - $quantity, 2);
            $level->quantity = $after;
            $level->save();

            $this->syncItemTotal($lockedItem);

            $movement = StockMovement::create([
                'stock_item_id' => $lockedItem->id,
                'warehouse_id' => $warehouse->id,
                'type' => 'cikis',
                'quantity' => round($quantity, 2),
                'quantity_before' => $before,
                'quantity_after' => $after,
                'unit_price' => $unitPrice,
                'reference' => $reference,
                'note' => $note,
                'user_id' => Auth::id(),
                'created_at' => now(),
            ]);

            AuditLog::record(
                'stok',
                'stock_out',
                "{$lockedItem->name} ({$lockedItem->code}) için {$warehouse->name} deposundan {$quantity} {$lockedItem->unit} çıkış yapıldı.",
                $lockedItem,
                ['warehouse_id' => $warehouse->id, 'quantity' => $before],
                ['warehouse_id' => $warehouse->id, 'quantity' => $after, 'delta' => -$quantity, 'reference' => $reference],
            );

            return $movement;
        });
    }

    public function transfer(
        StockItem $item,
        Warehouse $fromWarehouse,
        Warehouse $toWarehouse,
        float $quantity,
        ?string $reference = null,
        ?string $note = null,
    ): StockMovement {
        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Transfer miktarı 0\'dan büyük olmalıdır.']);
        }
        if ($fromWarehouse->id === $toWarehouse->id) {
            throw ValidationException::withMessages(['to_warehouse_id' => 'Kaynak ve hedef depo aynı olamaz.']);
        }

        return DB::transaction(function () use ($item, $fromWarehouse, $toWarehouse, $quantity, $reference, $note) {
            $lockedItem = StockItem::whereKey($item->id)->lockForUpdate()->firstOrFail();

            // Deadlock önlemek için depo seviyelerini id sırasına göre kilitle
            $ids = [$fromWarehouse->id, $toWarehouse->id];
            sort($ids);
            $lockedLevels = [];
            foreach ($ids as $wId) {
                $lockedLevels[$wId] = $this->lockLevel($lockedItem->id, $wId);
            }

            $fromLevel = $lockedLevels[$fromWarehouse->id];
            $toLevel = $lockedLevels[$toWarehouse->id];

            $fromBefore = (float) $fromLevel->quantity;
            if ($fromBefore < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Kaynak depoda ({$fromWarehouse->name}) yeterli stok bulunmuyor. Mevcut: ".number_format($fromBefore, 2, ',', '.')." {$lockedItem->unit}.",
                ]);
            }

            $fromAfter = round($fromBefore - $quantity, 2);
            $toBefore = (float) $toLevel->quantity;
            $toAfter = round($toBefore + $quantity, 2);

            $fromLevel->quantity = $fromAfter;
            $fromLevel->save();

            $toLevel->quantity = $toAfter;
            $toLevel->save();

            $this->syncItemTotal($lockedItem);

            $movement = StockMovement::create([
                'stock_item_id' => $lockedItem->id,
                'warehouse_id' => $fromWarehouse->id,
                'to_warehouse_id' => $toWarehouse->id,
                'type' => 'transfer',
                'quantity' => round($quantity, 2),
                'quantity_before' => $fromBefore,
                'quantity_after' => $fromAfter,
                'reference' => $reference,
                'note' => $note,
                'user_id' => Auth::id(),
                'created_at' => now(),
            ]);

            AuditLog::record(
                'stok',
                'transfer',
                "{$lockedItem->name} ({$lockedItem->code}): {$fromWarehouse->name} → {$toWarehouse->name} ({$quantity} {$lockedItem->unit}) transfer edildi.",
                $lockedItem,
                ['from_warehouse_id' => $fromWarehouse->id, 'from_qty' => $fromBefore, 'to_warehouse_id' => $toWarehouse->id, 'to_qty' => $toBefore],
                ['from_warehouse_id' => $fromWarehouse->id, 'from_qty' => $fromAfter, 'to_warehouse_id' => $toWarehouse->id, 'to_qty' => $toAfter, 'reference' => $reference],
            );

            return $movement;
        });
    }

    public function count(
        StockItem $item,
        Warehouse $warehouse,
        float $countedQuantity,
        ?string $reference = null,
        ?string $note = null,
    ): StockMovement {
        if ($countedQuantity < 0) {
            throw ValidationException::withMessages(['quantity' => 'Sayılan miktar 0\'dan küçük olamaz.']);
        }

        return DB::transaction(function () use ($item, $warehouse, $countedQuantity, $reference, $note) {
            $lockedItem = StockItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $level = $this->lockLevel($lockedItem->id, $warehouse->id);

            $before = (float) $level->quantity;
            $after = round($countedQuantity, 2);
            $diff = round($after - $before, 2);

            $level->quantity = $after;
            $level->save();

            $this->syncItemTotal($lockedItem);

            $movement = StockMovement::create([
                'stock_item_id' => $lockedItem->id,
                'warehouse_id' => $warehouse->id,
                'type' => 'sayim',
                'quantity' => $diff,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference' => $reference,
                'note' => $note,
                'user_id' => Auth::id(),
                'created_at' => now(),
            ]);

            AuditLog::record(
                'stok',
                'count',
                "{$lockedItem->name} ({$lockedItem->code}) {$warehouse->name} deposunda sayıldı: {$before} → {$after} (fark: {$diff}).",
                $lockedItem,
                ['warehouse_id' => $warehouse->id, 'quantity' => $before],
                ['warehouse_id' => $warehouse->id, 'quantity' => $after, 'diff' => $diff, 'reference' => $reference],
            );

            return $movement;
        });
    }

    public function adjust(
        StockItem $item,
        Warehouse $warehouse,
        float $delta,
        ?string $reference = null,
        ?string $note = null,
    ): StockMovement {
        if ($delta == 0.0) {
            throw ValidationException::withMessages(['quantity' => 'Düzeltme miktarı 0 olamaz.']);
        }

        return DB::transaction(function () use ($item, $warehouse, $delta, $reference, $note) {
            $lockedItem = StockItem::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $level = $this->lockLevel($lockedItem->id, $warehouse->id);

            $before = (float) $level->quantity;
            $after = round($before + $delta, 2);

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Düzeltme sonrası stok sıfırın altına düşemez. Mevcut: ".number_format($before, 2, ',', '.')." {$lockedItem->unit}.",
                ]);
            }

            $level->quantity = $after;
            $level->save();

            $this->syncItemTotal($lockedItem);

            $movement = StockMovement::create([
                'stock_item_id' => $lockedItem->id,
                'warehouse_id' => $warehouse->id,
                'type' => 'duzeltme',
                'quantity' => round($delta, 2),
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reference' => $reference,
                'note' => $note,
                'user_id' => Auth::id(),
                'created_at' => now(),
            ]);

            AuditLog::record(
                'stok',
                'adjust',
                "{$lockedItem->name} ({$lockedItem->code}) {$warehouse->name} deposunda düzeltildi: {$before} → {$after} (fark: {$delta}).",
                $lockedItem,
                ['warehouse_id' => $warehouse->id, 'quantity' => $before],
                ['warehouse_id' => $warehouse->id, 'quantity' => $after, 'delta' => $delta, 'reference' => $reference],
            );

            return $movement;
        });
    }

    private function lockLevel(int $stockItemId, int $warehouseId): StockLevel
    {
        $level = StockLevel::where('stock_item_id', $stockItemId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        if (! $level) {
            $level = StockLevel::create([
                'stock_item_id' => $stockItemId,
                'warehouse_id' => $warehouseId,
                'quantity' => 0,
            ]);
            $level = StockLevel::whereKey($level->id)->lockForUpdate()->firstOrFail();
        }

        return $level;
    }

    private function syncItemTotal(StockItem $item): void
    {
        $total = (float) StockLevel::where('stock_item_id', $item->id)->sum('quantity');
        $item->quantity = round($total, 2);
        $item->saveQuietly();
    }
}
