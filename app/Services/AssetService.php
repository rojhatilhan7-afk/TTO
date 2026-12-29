<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetMaintenance;
use App\Models\AuditLog;
use App\Models\Personnel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetService
{
    public function assign(
        Asset $asset,
        Personnel $personnel,
        ?string $deliveryNote = null,
        ?string $assignedAt = null,
    ): AssetAssignment {
        return DB::transaction(function () use ($asset, $personnel, $deliveryNote, $assignedAt) {
            $locked = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'aktif' || $locked->personnel_id !== null || $locked->assignments()->whereNull('returned_at')->exists()) {
                throw ValidationException::withMessages([
                    'personnel_id' => 'Bu demirbaş şu anda zimmetlenemez. Yalnızca aktif (boşta) durumdaki demirbaşlar zimmetlenebilir.',
                ]);
            }

            $assignment = AssetAssignment::create([
                'asset_id' => $locked->id,
                'personnel_id' => $personnel->id,
                'assigned_at' => $assignedAt ? now()->parse($assignedAt) : now(),
                'assigned_by' => Auth::id(),
                'delivery_note' => $deliveryNote,
            ]);

            $old = ['status' => $locked->status, 'personnel_id' => $locked->personnel_id];
            $locked->personnel_id = $personnel->id;
            $locked->status = 'zimmetli';
            $locked->saveQuietly();

            AuditLog::record(
                'demirbas',
                'assign',
                "{$locked->name} ({$locked->asset_no}) → {$personnel->full_name} personeline zimmetlendi.",
                $locked,
                $old,
                ['status' => $locked->status, 'personnel_id' => $personnel->id, 'assignment_id' => $assignment->id],
            );

            return $assignment;
        });
    }

    public function returnAsset(
        Asset $asset,
        ?string $returnNote = null,
        ?string $conditionOnReturn = null,
        ?string $returnedAt = null,
        string $newStatus = 'aktif',
    ): AssetAssignment {
        return DB::transaction(function () use ($asset, $returnNote, $conditionOnReturn, $returnedAt, $newStatus) {
            $locked = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();

            $assignment = $locked->assignments()
                ->whereNull('returned_at')
                ->lockForUpdate()
                ->first();

            if (! $assignment) {
                throw ValidationException::withMessages([
                    'return_note' => 'Bu demirbaşta iade alınacak aktif bir zimmet kaydı bulunmuyor.',
                ]);
            }

            $assignment->update([
                'returned_at' => $returnedAt ? now()->parse($returnedAt) : now(),
                'return_note' => $returnNote,
                'condition_on_return' => $conditionOnReturn,
            ]);

            $targetStatus = in_array($newStatus, ['aktif', 'bakimda', 'ariza', 'hurda'], true) ? $newStatus : 'aktif';
            $old = ['status' => $locked->status, 'personnel_id' => $locked->personnel_id];

            $locked->personnel_id = null;
            $locked->status = $targetStatus;
            $locked->saveQuietly();

            $personnelName = $assignment->personnel?->full_name ?? ('#'.$assignment->personnel_id);
            AuditLog::record(
                'demirbas',
                'return',
                "{$locked->name} ({$locked->asset_no}), {$personnelName} personelinden iade alındı.",
                $locked,
                $old,
                ['status' => $locked->status, 'personnel_id' => null, 'condition_on_return' => $conditionOnReturn],
            );

            return $assignment;
        });
    }

    public function transfer(
        Asset $asset,
        Personnel $newPersonnel,
        ?string $returnNote = null,
        ?string $conditionOnReturn = null,
        ?string $deliveryNote = null,
    ): AssetAssignment {
        return DB::transaction(function () use ($asset, $newPersonnel, $returnNote, $conditionOnReturn, $deliveryNote) {
            $locked = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();

            $current = $locked->assignments()
                ->whereNull('returned_at')
                ->lockForUpdate()
                ->first();

            if (! $current) {
                throw ValidationException::withMessages([
                    'personnel_id' => 'Devir işlemi için demirbaşın mevcut aktif bir zimmeti olmalıdır.',
                ]);
            }

            if ($current->personnel_id === $newPersonnel->id) {
                throw ValidationException::withMessages([
                    'personnel_id' => 'Demirbaş zaten seçili personele zimmetli.',
                ]);
            }

            $now = now();
            $current->update([
                'returned_at' => $now,
                'return_note' => $returnNote ?: 'Personel devri ile kapatıldı.',
                'condition_on_return' => $conditionOnReturn,
            ]);

            $newAssignment = AssetAssignment::create([
                'asset_id' => $locked->id,
                'personnel_id' => $newPersonnel->id,
                'assigned_at' => $now,
                'assigned_by' => Auth::id(),
                'delivery_note' => $deliveryNote,
            ]);

            $oldPersonnelId = $locked->personnel_id;
            $locked->personnel_id = $newPersonnel->id;
            $locked->status = 'zimmetli';
            $locked->saveQuietly();

            $oldName = $current->personnel?->full_name ?? ('#'.$oldPersonnelId);
            AuditLog::record(
                'demirbas',
                'assign',
                "{$locked->name} ({$locked->asset_no}) zimmeti devredildi: {$oldName} → {$newPersonnel->full_name}.",
                $locked,
                ['personnel_id' => $oldPersonnelId],
                ['personnel_id' => $newPersonnel->id, 'assignment_id' => $newAssignment->id],
            );

            return $newAssignment;
        });
    }

    public function changeLocation(Asset $asset, ?string $location, ?string $unit = null): Asset
    {
        return DB::transaction(function () use ($asset, $location, $unit) {
            $locked = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();
            $old = ['location' => $locked->location, 'unit' => $locked->unit];

            $locked->location = $location;
            $locked->unit = $unit;
            $locked->saveQuietly();

            AuditLog::record(
                'demirbas',
                'update',
                "{$locked->name} ({$locked->asset_no}) konumu güncellendi: ".($location ?: '—'),
                $locked,
                $old,
                ['location' => $location, 'unit' => $unit],
            );

            return $locked;
        });
    }

    public function openMaintenance(Asset $asset, array $data): AssetMaintenance
    {
        return DB::transaction(function () use ($asset, $data) {
            $locked = Asset::whereKey($asset->id)->lockForUpdate()->firstOrFail();

            $status = $data['status'] ?? 'devam';
            $maintenance = AssetMaintenance::create([
                'asset_id' => $locked->id,
                'type' => $data['type'],
                'started_at' => $data['started_at'],
                'completed_at' => $status === 'tamamlandi' ? ($data['completed_at'] ?? now()->toDateString()) : ($data['completed_at'] ?? null),
                'cost' => $data['cost'] ?? null,
                'vendor' => $data['vendor'] ?? null,
                'description' => $data['description'],
                'status' => $status,
                'created_by' => Auth::id(),
            ]);

            $oldStatus = $locked->status;
            if ($status === 'devam' && $locked->status !== 'hurda') {
                $locked->status = 'bakimda';
                $locked->saveQuietly();
            }

            AuditLog::record(
                'demirbas',
                'update',
                "{$locked->name} ({$locked->asset_no}) için {$maintenance->type_label} kaydı açıldı.",
                $locked,
                ['status' => $oldStatus],
                ['status' => $locked->status, 'maintenance_id' => $maintenance->id, 'maintenance_status' => $status],
            );

            return $maintenance;
        });
    }

    public function completeMaintenance(AssetMaintenance $maintenance, array $data = []): AssetMaintenance
    {
        return DB::transaction(function () use ($maintenance, $data) {
            $lockedMaint = AssetMaintenance::whereKey($maintenance->id)->lockForUpdate()->firstOrFail();
            $lockedAsset = Asset::whereKey($lockedMaint->asset_id)->lockForUpdate()->firstOrFail();

            $lockedMaint->update([
                'status' => 'tamamlandi',
                'completed_at' => $data['completed_at'] ?? now()->toDateString(),
                'cost' => array_key_exists('cost', $data) && $data['cost'] !== null ? $data['cost'] : $lockedMaint->cost,
                'description' => ! empty($data['description']) ? $data['description'] : $lockedMaint->description,
            ]);

            $oldStatus = $lockedAsset->status;
            if ($lockedAsset->status === 'bakimda') {
                $hasOtherOngoing = $lockedAsset->maintenances()
                    ->where('id', '!=', $lockedMaint->id)
                    ->where('status', 'devam')
                    ->exists();

                if (! $hasOtherOngoing) {
                    $lockedAsset->status = $lockedAsset->personnel_id ? 'zimmetli' : 'aktif';
                    $lockedAsset->saveQuietly();
                }
            }

            AuditLog::record(
                'demirbas',
                'update',
                "{$lockedAsset->name} ({$lockedAsset->asset_no}) {$lockedMaint->type_label} kaydı tamamlandı.",
                $lockedAsset,
                ['status' => $oldStatus],
                ['status' => $lockedAsset->status, 'maintenance_id' => $lockedMaint->id],
            );

            return $lockedMaint;
        });
    }
}
