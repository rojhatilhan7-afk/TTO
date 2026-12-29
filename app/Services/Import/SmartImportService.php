<?php

namespace App\Services\Import;

use App\Jobs\ProcessSmartImportJob;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\DataCategory;
use App\Models\DataRecord;
use App\Models\Document;
use App\Models\DocumentRegister;
use App\Models\ImportBatch;
use App\Models\ImportBatchItem;
use App\Models\ImportTemplate;
use App\Models\Intern;
use App\Models\OfficialCorrespondence;
use App\Models\Personnel;
use App\Models\TtoCollaboration;
use App\Models\TtoIpRecord;
use App\Models\TtoOrganization;
use App\Models\TtoProject;
use App\Models\TtoSupportRequest;
use App\Models\TtoTraining;
use App\Models\TtoTrainingParticipant;
use App\Models\TtoVenture;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Merkezi Akıllı Veri Alım ve Belge İşleme Motoru (Aşama 2.3).
 * 12 TTO modülü + çok formatlı belge okuma + sıfır sessiz hata + kontrollü geri alma.
 */
class SmartImportService
{
    public function __construct(
        private SmartSpreadsheetReader $reader,
        private DocumentParserRegistry $parserRegistry,
    ) {}

    /**
     * Adım 1–2: Dosyayı private storage'a kaydeder, güvenlik/hash kontrolü yapar, içeriği ve hedef modülü analiz eder.
     */
    public function uploadAndAnalyze(UploadedFile $file, User $user, ?string $preferredModule = null): ImportBatch
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ImportBatch::ALLOWED_EXTENSIONS, true)) {
            throw new \InvalidArgumentException("Desteklenmeyen dosya türü: .{$ext}.");
        }

        $storedPath = Storage::disk('local')->putFileAs(
            'imports/'.date('Y/m'),
            $file,
            Str::random(40).'.'.$ext
        );
        $absPath = Storage::disk('local')->path($storedPath);

        try {
            $parsed = $this->parserRegistry->parse($absPath, $ext);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($storedPath);
            throw $e;
        }

        $fileHash = hash_file('sha256', $absPath) ?: null;
        $warnings = $parsed['warnings'] ?? [];
        $duplicateFileBatch = null;

        if ($fileHash) {
            $previous = ImportBatch::where('file_hash', $fileHash)
                ->whereNotIn('status', ['geri_alindi', 'basarisiz'])
                ->latest('id')
                ->first();
            if ($previous) {
                $duplicateFileBatch = $previous->batch_code;
                $warnings[] = "Aynı dosya daha önce ({$previous->batch_code} · {$previous->created_at->format('d.m.Y H:i')}) yüklenmiş. Mükerrer aktarım riskine karşı dikkatli olun.";
            }
        }

        $detection = ModuleImportRegistry::detectModule($parsed['headers'], $parsed['preview_text']);
        $targetModule = $preferredModule ?: $detection['module'];
        $autoMap = $targetModule
            ? ModuleImportRegistry::autoMapHeaders($targetModule, $parsed['headers'])
            : ['mapping' => [], 'confidence' => []];

        $batch = ImportBatch::create([
            'batch_code' => 'IMP-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 180, ''),
            'stored_path' => $storedPath,
            'file_hash' => $fileHash,
            'extension' => $ext,
            'mime' => $file->getMimeType(),
            'file_size' => (int) $file->getSize(),
            'detected_module' => $detection['module'],
            'detection_confidence' => $detection['confidence'],
            'target_module' => $targetModule,
            'related_modules_json' => $detection['related_modules'] ?? [],
            'selected_sheet' => $parsed['selected_sheet'],
            'header_row_index' => $parsed['header_row_index'] ?? 1,
            'sheets_json' => $parsed['sheets'],
            'headers_json' => $parsed['headers'],
            'mapping_json' => $autoMap['mapping'],
            'mapping_confidence_json' => $autoMap['confidence'],
            'content_preview_text' => $parsed['preview_text'],
            'status' => 'analiz_edildi',
            'analysis_summary_json' => [
                'column_types' => $parsed['column_types'],
                'module_scores' => $detection['scores'],
                'skipped_banner_rows' => $parsed['skipped_banner_rows'] ?? 0,
                'warnings' => $warnings,
                'duplicate_file_batch' => $duplicateFileBatch,
            ],
            'user_id' => $user->id,
        ]);

        if ($targetModule) {
            $this->evaluateRows($batch, $parsed['rows']);
        } else {
            $batch->update(['total_rows' => count($parsed['rows'])]);
        }

        AuditLog::record('aktarim', 'upload', "Akıllı aktarım dosyası yüklendi ve analiz edildi: {$batch->original_name}", $batch);

        return $batch->fresh();
    }

    /**
     * Adım 3–6: Kullanıcının seçtiği modül, çalışma sayfası ve sütun eşleştirmesiyle yeniden analiz eder.
     */
    public function reanalyze(
        ImportBatch $batch,
        string $targetModule,
        ?string $selectedSheet,
        array $mapping,
        ?string $saveTemplateName = null,
        ?User $user = null,
    ): ImportBatch {
        if (! isset(ModuleImportRegistry::modules()[$targetModule])) {
            throw new \InvalidArgumentException('Geçersiz hedef modül.');
        }

        $absPath = Storage::disk('local')->path($batch->stored_path);
        abort_unless(file_exists($absPath), 404, 'Kaynak dosya depolama alanında bulunamadı.');

        $parsed = $this->parserRegistry->parse($absPath, $batch->extension, $selectedSheet);

        $cleanMapping = array_filter($mapping, fn ($v) => $v !== null && $v !== '');
        if (empty($cleanMapping)) {
            $auto = ModuleImportRegistry::autoMapHeaders($targetModule, $parsed['headers']);
            $mapping = $auto['mapping'];
            $confidence = $auto['confidence'];
        } else {
            $confidence = collect($mapping)->mapWithKeys(fn ($h, $f) => [$f => $h ? 100 : 0])->all();
        }

        $existingWarnings = $batch->analysis_summary_json['warnings'] ?? [];
        $mergedWarnings = array_values(array_unique(array_merge($parsed['warnings'] ?? [], array_filter($existingWarnings, fn ($w) => str_contains($w, 'daha önce')))));

        $batch->update([
            'target_module' => $targetModule,
            'selected_sheet' => $parsed['selected_sheet'],
            'header_row_index' => $parsed['header_row_index'] ?? 1,
            'headers_json' => $parsed['headers'],
            'mapping_json' => $mapping,
            'mapping_confidence_json' => $confidence,
            'status' => 'onay_bekliyor',
            'analysis_summary_json' => array_merge($batch->analysis_summary_json ?? [], [
                'column_types' => $parsed['column_types'],
                'skipped_banner_rows' => $parsed['skipped_banner_rows'] ?? 0,
                'warnings' => $mergedWarnings,
            ]),
        ]);

        if ($saveTemplateName && $user && $user->can('aktarim.templates')) {
            ImportTemplate::updateOrCreate(
                ['name' => trim($saveTemplateName), 'target_module' => $targetModule],
                ['mapping_json' => $mapping, 'created_by' => $user->id]
            );
        }

        $this->evaluateRows($batch, $parsed['rows']);

        return $batch->fresh();
    }

    /**
     * Adım 5: Satır bazlı veri kalitesi, garanti/tarih tutarlılığı, mükerrerlik ve mevcut kayıt karşılaştırması.
     */
    public function evaluateRows(ImportBatch $batch, array $rows): void
    {
        $modKey = $batch->target_module;
        $def = ModuleImportRegistry::modules()[$modKey] ?? null;
        if (! $def) {
            return;
        }

        $mapping = $batch->mapping_json ?? [];
        $seenKeys = [];
        $trainingParticipantCounts = [];

        $isTrainingParticipantMode = $modKey === 'egitim'
            && (! empty($mapping['participant_name']) || ! empty($mapping['participant_email']));

        $counts = [
            'total_rows' => count($rows),
            'valid_rows' => 0,
            'missing_rows' => 0,
            'error_rows' => 0,
            'duplicate_rows' => 0,
            'new_rows' => 0,
            'update_candidate_rows' => 0,
        ];

        DB::transaction(function () use ($batch, $rows, $modKey, $def, $mapping, $isTrainingParticipantMode, &$seenKeys, &$trainingParticipantCounts, &$counts) {
            $batch->items()->delete();

            foreach ($rows as $rowEntry) {
                $rowNum = $rowEntry['row_number'];
                $raw = $rowEntry['data'];
                $normalized = [];
                $errors = [];
                $suggestions = [];
                $hasMissing = false;

                foreach ($def['fields'] as $fieldKey => $fieldDef) {
                    $header = $mapping[$fieldKey] ?? null;
                    $val = ($header && array_key_exists($header, $raw)) ? trim((string) $raw[$header]) : '';

                    if ($val === '') {
                        if (! empty($fieldDef['required'])) {
                            $errors[] = "Zorunlu alan eksik: {$fieldDef['label']}";
                            $hasMissing = true;
                        }
                        $normalized[$fieldKey] = null;
                        continue;
                    }

                    if ($fieldDef['type'] === 'date') {
                        $parsed = SmartSpreadsheetReader::parseDate($val);
                        if ($parsed === null) {
                            $errors[] = "Geçersiz tarih formatı ({$fieldDef['label']}): “{$val}”";
                        } else {
                            if ($parsed !== $val) {
                                $suggestions[] = "{$fieldDef['label']}: “{$val}” → {$parsed}";
                            }
                            $normalized[$fieldKey] = $parsed;
                        }
                    } elseif ($fieldDef['type'] === 'money' || $fieldDef['type'] === 'number') {
                        $parsed = SmartSpreadsheetReader::parseMoney($val);
                        if ($parsed === null || $parsed < 0) {
                            $errors[] = "Geçersiz sayısal/tutar değeri ({$fieldDef['label']}): “{$val}”";
                        } else {
                            if ((string) $parsed !== $val) {
                                $suggestions[] = "{$fieldDef['label']}: “{$val}” → {$parsed}";
                            }
                            $normalized[$fieldKey] = $parsed;
                        }
                    } elseif ($fieldDef['type'] === 'boolean') {
                        $parsedBool = SmartSpreadsheetReader::parseBoolean($val);
                        if ($parsedBool === null) {
                            $errors[] = "Geçersiz evet/hayır değeri ({$fieldDef['label']}): “{$val}”";
                        } else {
                            $normalized[$fieldKey] = $parsedBool;
                        }
                    } elseif ($fieldDef['type'] === 'email') {
                        if (! filter_var($val, FILTER_VALIDATE_EMAIL)) {
                            $errors[] = "Geçersiz e-posta ({$fieldDef['label']}): “{$val}”";
                        } else {
                            $normalized[$fieldKey] = mb_strtolower($val);
                        }
                    } elseif ($fieldDef['type'] === 'enum') {
                        $normVal = $this->normalizeEnumValue($modKey, $fieldKey, $val);
                        $allowed = $fieldDef['allowed'] ?? [];
                        if (in_array($normVal, $allowed, true)) {
                            $normalized[$fieldKey] = $normVal;
                        } else {
                            $suggestions[] = "{$fieldDef['label']} değeri “{$val}” standart dışı; varsayılan “{$allowed[0]}” önerilir.";
                            $normalized[$fieldKey] = $allowed[0];
                        }
                    } else {
                        $normalized[$fieldKey] = $val;
                    }
                }

                // Çelişen tarih kontrolleri
                if (! empty($normalized['start_date']) && ! empty($normalized['end_date']) && $normalized['end_date'] < $normalized['start_date']) {
                    $errors[] = 'Çelişen tarih: Bitiş tarihi başlangıç tarihinden önce olamaz.';
                }
                if (! empty($normalized['purchase_date']) && ! empty($normalized['warranty_end_date']) && $normalized['warranty_end_date'] < $normalized['purchase_date']) {
                    $errors[] = 'Çelişen tarih: Garanti bitiş tarihi alım tarihinden önce olamaz.';
                }

                // Demirbaş garanti tutarlılık kontrolleri (bilinmiyor ≠ yok)
                if ($modKey === 'demirbas') {
                    if (! empty($normalized['warranty_start_date']) && ! empty($normalized['warranty_end_date']) && $normalized['warranty_end_date'] < $normalized['warranty_start_date']) {
                        $errors[] = 'Çelişen tarih: Garanti bitiş tarihi garanti başlangıç tarihinden önce olamaz.';
                    }
                    if (($normalized['has_warranty'] ?? null) === false && (! empty($normalized['warranty_end_date']) || ! empty($normalized['warranty_start_date']))) {
                        $errors[] = 'Çelişkili garanti bilgisi: Garanti yok işaretlenmiş ancak garanti tarihi girilmiş.';
                    }
                    if (! empty($normalized['warranty_end_date'])) {
                        $normalized['has_warranty'] = $normalized['has_warranty'] ?? true;
                        $tempAsset = new Asset([
                            'has_warranty' => true,
                            'warranty_end_date' => $normalized['warranty_end_date'],
                        ]);
                        $computed = $tempAsset->computeWarrantyStatus();
                        $normalized['computed_warranty_status'] = $computed;
                        if (! empty($normalized['warranty_status'])) {
                            $excelNorm = ModuleImportRegistry::normalize((string) $normalized['warranty_status']);
                            if ($computed === 'yaklasiyor' && str_contains($excelNorm, '30 gunden fazla')) {
                                $suggestions[] = "Garanti bitiş tarihi ({$normalized['warranty_end_date']}) 30 günden az kaldığı için dinamik durum “Süresi Yaklaşıyor” olarak hesaplandı.";
                            }
                        }
                    } elseif (($normalized['has_warranty'] ?? null) === false) {
                        $normalized['computed_warranty_status'] = 'yok';
                    } else {
                        $normalized['computed_warranty_status'] = 'bilinmiyor';
                    }
                }

                // Dosya içi mükerrer kontrolü
                $isFileDuplicate = false;
                if ($isTrainingParticipantMode) {
                    $tKey = mb_strtolower(trim((string) ($normalized['code'] ?: $normalized['title'] ?: 'egitim')));
                    $pKey = mb_strtolower(trim((string) ($normalized['participant_email'] ?: $normalized['participant_name'] ?: '')));
                    if ($pKey !== '') {
                        $composite = "egitim_katilimci:{$tKey}:{$pKey}";
                        if (isset($seenKeys[$composite])) {
                            $isFileDuplicate = true;
                            $errors[] = "Aynı eğitimde mükerrer katılımcı ({$pKey}, satır #{$seenKeys[$composite]}).";
                        } else {
                            $seenKeys[$composite] = $rowNum;
                        }
                    }
                    // Kontenjan kontrolü
                    $trainingParticipantCounts[$tKey] = ($trainingParticipantCounts[$tKey] ?? 0) + 1;
                    if (! empty($normalized['capacity']) && $trainingParticipantCounts[$tKey] > (int) $normalized['capacity']) {
                        $suggestions[] = "Kontenjan uyarısı: {$trainingParticipantCounts[$tKey]} / {$normalized['capacity']} katılımcı.";
                    }
                } else {
                    foreach ($def['unique_keys'] ?? [] as $uk) {
                        $uVal = mb_strtolower(trim((string) ($normalized[$uk] ?? '')));
                        if ($uVal !== '') {
                            $keyTag = "{$uk}:{$uVal}";
                            if (isset($seenKeys[$keyTag])) {
                                $isFileDuplicate = true;
                                $errors[] = "Dosya içinde mükerrer kayıt ({$uk}: {$normalized[$uk]}, satır #{$seenKeys[$keyTag]}).";
                            } else {
                                $seenKeys[$keyTag] = $rowNum;
                            }
                        }
                    }
                }

                // Veritabanındaki mevcut kayıtla karşılaştırma
                $matchedId = $isTrainingParticipantMode
                    ? $this->findExistingTrainingParticipantId($normalized)
                    : $this->findExistingRecordId($modKey, $normalized);

                if (! empty($errors)) {
                    $classification = $isFileDuplicate ? 'duplicate' : 'error';
                    if ($isFileDuplicate) {
                        $counts['duplicate_rows']++;
                    } else {
                        $counts['error_rows']++;
                    }
                    if ($hasMissing) {
                        $counts['missing_rows']++;
                    }
                } elseif ($matchedId !== null) {
                    $classification = 'existing_match';
                    $counts['valid_rows']++;
                    $counts['update_candidate_rows']++;
                    $suggestions[] = "Sistemde mevcut kayıt (#{$matchedId}) ile eşleşti; onaylarsanız güncellenebilir.";
                } else {
                    $classification = 'new';
                    $counts['valid_rows']++;
                    $counts['new_rows']++;
                }

                ImportBatchItem::create([
                    'import_batch_id' => $batch->id,
                    'sheet_name' => $batch->selected_sheet,
                    'row_number' => $rowNum,
                    'classification' => $classification,
                    'action' => 'pending',
                    'matched_record_id' => $matchedId,
                    'raw_data_json' => $raw,
                    'normalized_data_json' => $normalized,
                    'errors_json' => $errors ?: null,
                    'suggestions_json' => $suggestions ?: null,
                ]);
            }

            $batch->update(array_merge($counts, ['status' => 'onay_bekliyor']));
        });
    }

    /**
     * Adım 7–8: Kullanıcı onayıyla aktarımı başlatır (küçük dosyalar anlık, büyük dosyalar Queue üzerinden).
     */
    public function confirmAndExecute(
        ImportBatch $batch,
        User $user,
        array $selectedRowNumbers = [],
        bool $updateExisting = false,
        bool $forceQueue = false,
    ): ImportBatch {
        $def = ModuleImportRegistry::modules()[$batch->target_module] ?? null;
        if (! $def) {
            throw new \InvalidArgumentException('Hedef modül seçilmemiş.');
        }

        // Başka kullanıcının aktarımını yetkisiz onaylamayı engelle
        abort_unless($batch->user_id === $user->id || $user->isSuperAdmin(), 403, 'Başka bir kullanıcının aktarım paketini onaylayamazsınız.');

        // Hedef modül RBAC kontrolü
        abort_unless($user->can($def['create_permission']), 403, "Hedef modül ({$def['label']}) için oluşturma yetkiniz yok.");
        if ($updateExisting) {
            abort_unless($user->can($def['update_permission']), 403, "Hedef modül ({$def['label']}) için güncelleme yetkiniz yok.");
        }

        if (in_array($batch->status, ['tamamlandi', 'kismi_tamamlandi', 'kuyrukta', 'isleniyor'], true)) {
            throw new \RuntimeException('Bu aktarım zaten işleme alınmış veya tamamlanmış.');
        }

        $batch->update([
            'selected_rows_json' => ! empty($selectedRowNumbers) ? array_map('intval', $selectedRowNumbers) : null,
            'update_existing' => $updateExisting,
            'confirmed_by' => $user->id,
            'confirmed_at' => now(),
            'status' => ($forceQueue || $batch->total_rows > 200) ? 'kuyrukta' : 'isleniyor',
            'last_error' => null,
        ]);

        if ($forceQueue || $batch->total_rows > 200) {
            ProcessSmartImportJob::dispatch($batch->id);

            return $batch->fresh();
        }

        return $this->processBatch($batch);
    }

    /**
     * Onaylanmış batch'in satırlarını kontrollü transaction'larla veritabanına aktarır.
     */
    public function processBatch(ImportBatch $batch): ImportBatch
    {
        $batch->refresh();
        if (! $batch->confirmed_at || ! $batch->confirmed_by) {
            throw new \RuntimeException('Kullanıcı onayı olmadan aktarım çalıştırılamaz.');
        }

        $modKey = $batch->target_module;
        $mapping = $batch->mapping_json ?? [];
        $isTrainingParticipantMode = $modKey === 'egitim'
            && (! empty($mapping['participant_name']) || ! empty($mapping['participant_email']));
        $selectedRows = $batch->selected_rows_json;
        $updateExisting = (bool) $batch->update_existing;
        $actorId = $batch->confirmed_by;

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $failed = 0;

        $batch->update(['status' => 'isleniyor']);

        $batch->items()->chunkById(100, function ($items) use ($batch, $modKey, $isTrainingParticipantMode, $selectedRows, $updateExisting, $actorId, &$imported, &$updated, &$skipped, &$failed) {
            foreach ($items as $item) {
                if ($selectedRows !== null && ! in_array($item->row_number, $selectedRows, true)) {
                    $item->update(['action' => 'skipped']);
                    $skipped++;
                    continue;
                }

                if (in_array($item->classification, ['error', 'duplicate'], true)) {
                    $item->update(['action' => 'failed']);
                    $failed++;
                    continue;
                }

                if ($item->classification === 'existing_match' && ! $updateExisting) {
                    $item->update(['action' => 'skipped']);
                    $skipped++;
                    continue;
                }

                try {
                    DB::transaction(function () use ($batch, $item, $modKey, $isTrainingParticipantMode, $actorId, &$imported, &$updated) {
                        $data = $item->normalized_data_json ?? [];
                        if ($isTrainingParticipantMode) {
                            [$targetType, $record, $wasUpdate] = $this->upsertTrainingWithParticipant($data, $actorId);
                            $item->update([
                                'action' => $wasUpdate ? 'updated' : 'created',
                                'target_type' => $targetType,
                                'target_id' => $record->getKey(),
                                'record_updated_at_snapshot' => $record->updated_at,
                            ]);
                            $wasUpdate ? $updated++ : $imported++;
                        } elseif ($item->classification === 'existing_match' && $item->matched_record_id) {
                            $record = $this->updateTargetRecord($modKey, $item->matched_record_id, $data);
                            $item->update([
                                'action' => 'updated',
                                'target_type' => $modKey,
                                'target_id' => $record->getKey(),
                                'record_updated_at_snapshot' => $record->updated_at,
                            ]);
                            $updated++;
                        } else {
                            $record = $this->createTargetRecord($modKey, $data, $actorId, $batch);
                            $item->update([
                                'action' => 'created',
                                'target_type' => $modKey,
                                'target_id' => $record->getKey(),
                                'record_updated_at_snapshot' => $record->updated_at,
                            ]);
                            $imported++;
                        }
                    });
                } catch (\Throwable $e) {
                    $item->update([
                        'action' => 'failed',
                        'errors_json' => array_merge($item->errors_json ?? [], [Str::limit($e->getMessage(), 250)]),
                    ]);
                    $failed++;
                }
            }
        });

        $finalStatus = ($failed > 0 && ($imported + $updated) > 0)
            ? 'kismi_tamamlandi'
            : (($imported + $updated) === 0 && $failed > 0 ? 'basarisiz' : 'tamamlandi');

        $batch->update([
            'status' => $finalStatus,
            'imported_count' => $imported,
            'updated_count' => $updated,
            'skipped_count' => $skipped,
            'failed_count' => $failed,
            'completed_at' => now(),
        ]);

        AuditLog::record(
            'aktarim',
            'import',
            "Aktarım tamamlandı ({$batch->batch_code} / {$modKey}): {$imported} eklendi, {$updated} güncellendi, {$skipped} atlandı, {$failed} hatalı",
            $batch
        );

        return $batch->fresh();
    }

    /**
     * Kontrollü geri alma: yalnızca bu batch tarafından oluşturulan ve sonradan değiştirilmemiş kayıtları siler.
     *
     * @return array{deleted: int, preserved_modified: int}
     */
    public function rollbackBatch(ImportBatch $batch, User $user): array
    {
        abort_unless($batch->user_id === $user->id || $user->isSuperAdmin(), 403, 'Başka bir kullanıcının aktarımını geri alamazsınız.');
        abort_unless($batch->canRollback(), 422, 'Bu aktarım geri alınamaz.');

        $defaultModelClass = ModuleImportRegistry::modules()[$batch->target_module]['model'] ?? null;
        abort_unless($defaultModelClass && class_exists($defaultModelClass), 422, 'Hedef model bulunamadı.');

        $deleted = 0;
        $preserved = 0;

        DB::transaction(function () use ($batch, $defaultModelClass, $user, &$deleted, &$preserved) {
            $createdItems = $batch->items()->where('action', 'created')->whereNotNull('target_id')->get();

            foreach ($createdItems as $item) {
                $modelClass = $item->target_type === 'egitim_katilimci'
                    ? TtoTrainingParticipant::class
                    : $defaultModelClass;

                $record = $modelClass::find($item->target_id);
                if (! $record) {
                    continue;
                }

                if ($item->record_updated_at_snapshot && $record->updated_at && ! $record->updated_at->equalTo($item->record_updated_at_snapshot)) {
                    $preserved++;
                    continue;
                }

                $record->delete();
                $item->update(['action' => 'rolled_back']);
                $deleted++;
            }

            $batch->update([
                'status' => 'geri_alindi',
                'rolled_back_by' => $user->id,
                'rolled_back_at' => now(),
            ]);

            AuditLog::record(
                'aktarim',
                'restore',
                "Aktarım geri alındı ({$batch->batch_code}): {$deleted} yeni kayıt silindi, {$preserved} sonradan değiştirilmiş kayıt korundu.",
                $batch
            );
        });

        return ['deleted' => $deleted, 'preserved_modified' => $preserved];
    }

    private function normalizeEnumValue(string $modKey, string $fieldKey, string $raw): string
    {
        $n = str_replace(' ', '_', ModuleImportRegistry::normalize($raw));
        if ($modKey === 'demirbas' && $fieldKey === 'status') {
            return match (true) {
                str_contains($n, 'kullanimda'), str_contains($n, 'aktif'), str_contains($n, 'calisiyor') => 'aktif',
                str_contains($n, 'zimmet') => 'zimmetli',
                str_contains($n, 'bakim') => 'bakimda',
                str_contains($n, 'ariza') => 'ariza',
                str_contains($n, 'hurda'), str_contains($n, 'pasif') => 'hurda',
                default => $n,
            };
        }

        return $n;
    }

    private function findExistingTrainingParticipantId(array $data): ?int
    {
        $training = ! empty($data['code'])
            ? TtoTraining::where('code', $data['code'])->first()
            : (! empty($data['title']) && ! empty($data['start_date'])
                ? TtoTraining::where('title', $data['title'])->whereDate('start_date', $data['start_date'])->first()
                : null);

        if (! $training) {
            return null;
        }
        if (! empty($data['participant_email'])) {
            return TtoTrainingParticipant::where('training_id', $training->id)
                ->where('email', $data['participant_email'])
                ->value('id');
        }
        if (! empty($data['participant_name'])) {
            return TtoTrainingParticipant::where('training_id', $training->id)
                ->where('full_name', $data['participant_name'])
                ->value('id');
        }

        return null;
    }

    /** @return array{0: string, 1: TtoTrainingParticipant, 2: bool} */
    private function upsertTrainingWithParticipant(array $data, int $userId): array
    {
        $startDate = $data['start_date'] ?? now()->toDateString();
        $isPast = $startDate < now()->toDateString();

        $training = ! empty($data['code'])
            ? TtoTraining::firstOrCreate(
                ['code' => $data['code']],
                [
                    'title' => $data['title'],
                    'category_label' => $data['category_label'] ?? null,
                    'type' => $data['type'] ?? 'egitim_programi',
                    'trainer_name' => $data['trainer_name'] ?? null,
                    'location' => $data['location'] ?? null,
                    'start_date' => $startDate,
                    'start_time' => $data['start_time'] ?? null,
                    'end_date' => $data['end_date'] ?? $startDate,
                    'end_time' => $data['end_time'] ?? null,
                    'capacity' => isset($data['capacity']) ? (int) $data['capacity'] : null,
                    'status' => $isPast ? 'tamamlandi' : 'planlandi',
                    'description' => $data['description'] ?? null,
                    'created_by' => $userId,
                ]
            )
            : TtoTraining::firstOrCreate(
                ['title' => $data['title'], 'start_date' => $startDate],
                [
                    'code' => 'EGT-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                    'category_label' => $data['category_label'] ?? null,
                    'type' => $data['type'] ?? 'egitim_programi',
                    'trainer_name' => $data['trainer_name'] ?? null,
                    'location' => $data['location'] ?? null,
                    'start_time' => $data['start_time'] ?? null,
                    'end_date' => $data['end_date'] ?? $startDate,
                    'end_time' => $data['end_time'] ?? null,
                    'capacity' => isset($data['capacity']) ? (int) $data['capacity'] : null,
                    'status' => $isPast ? 'tamamlandi' : 'planlandi',
                    'description' => $data['description'] ?? null,
                    'created_by' => $userId,
                ]
            );

        $regRaw = ModuleImportRegistry::normalize((string) ($data['registration_status'] ?? ''));
        $regStatus = match (true) {
            str_contains($regRaw, 'bekle') => 'beklemede',
            str_contains($regRaw, 'iptal') => 'iptal',
            default => 'kesin_kayit',
        };

        $lookup = ! empty($data['participant_email'])
            ? ['training_id' => $training->id, 'email' => $data['participant_email']]
            : ['training_id' => $training->id, 'full_name' => $data['participant_name'] ?: 'İsimsiz Katılımcı'];

        $existing = TtoTrainingParticipant::where($lookup)->first();
        if ($existing) {
            $existing->update([
                'full_name' => $data['participant_name'] ?: $existing->full_name,
                'phone' => $data['participant_phone'] ?? $existing->phone,
                'institution' => $data['participant_unit'] ?? $existing->institution,
                'registration_status' => $regStatus,
                'notes' => $data['description'] ?? $existing->notes,
            ]);

            return ['egitim_katilimci', $existing->fresh(), true];
        }

        if ($training->capacity && $training->participants()->where('registration_status', '!=', 'iptal')->count() >= $training->capacity) {
            throw new \RuntimeException("Eğitim kontenjanı dolu ({$training->capacity}).");
        }

        $participant = TtoTrainingParticipant::create(array_merge($lookup, [
            'full_name' => $data['participant_name'] ?: ($data['participant_email'] ?? 'Katılımcı'),
            'email' => $data['participant_email'] ?? null,
            'phone' => $data['participant_phone'] ?? null,
            'institution' => $data['participant_unit'] ?? null,
            'registration_status' => $regStatus,
            'attendance_status' => 'kayitli',
            'notes' => $data['description'] ?? null,
        ]));

        return ['egitim_katilimci', $participant, false];
    }

    private function findExistingRecordId(string $modKey, array $data): ?int
    {
        return match ($modKey) {
            'demirbas' => (! empty($data['asset_no']) ? Asset::where('asset_no', $data['asset_no'])->value('id') : null)
                ?? (! empty($data['serial_number']) ? Asset::where('serial_number', $data['serial_number'])->value('id') : null),
            'egitim' => ! empty($data['code']) ? TtoTraining::where('code', $data['code'])->value('id') : null,
            'proje' => ! empty($data['project_no']) ? TtoProject::where('project_no', $data['project_no'])->value('id') : null,
            'destek' => ! empty($data['request_no']) ? TtoSupportRequest::where('request_no', $data['request_no'])->value('id') : null,
            'girisimcilik' => ! empty($data['code']) ? TtoVenture::where('code', $data['code'])->value('id') : null,
            'usi' => ! empty($data['code']) ? TtoCollaboration::where('code', $data['code'])->value('id') : null,
            'fsmh' => (! empty($data['record_no']) ? TtoIpRecord::where('record_no', $data['record_no'])->value('id') : null)
                ?? (! empty($data['application_no']) ? TtoIpRecord::where('application_no', $data['application_no'])->value('id') : null),
            'personel' => ! empty($data['email']) ? Personnel::where('email', $data['email'])->value('id') : null,
            'stajyer' => ! empty($data['email']) ? Intern::where('email', $data['email'])->value('id') : null,
            'yazisma' => ! empty($data['tracking_no']) ? OfficialCorrespondence::where('tracking_no', $data['tracking_no'])->value('id') : null,
            'evrak' => ! empty($data['register_no']) ? DocumentRegister::where('register_no', $data['register_no'])->value('id') : null,
            default => null,
        };
    }

    private function createTargetRecord(string $modKey, array $data, int $userId, ?ImportBatch $batch = null)
    {
        return match ($modKey) {
            'demirbas' => $this->createAssetRecord($data),
            'egitim' => TtoTraining::create([
                'code' => ! empty($data['code']) ? $data['code'] : 'EGT-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'title' => $data['title'],
                'category_label' => $data['category_label'] ?? null,
                'type' => $data['type'] ?? 'egitim_programi',
                'trainer_name' => $data['trainer_name'] ?? null,
                'location' => $data['location'] ?? null,
                'start_date' => $data['start_date'],
                'start_time' => $data['start_time'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'end_time' => $data['end_time'] ?? null,
                'capacity' => isset($data['capacity']) ? (int) $data['capacity'] : null,
                'status' => ($data['start_date'] ?? '') < now()->toDateString() ? 'tamamlandi' : 'planlandi',
                'description' => $data['description'] ?? null,
                'created_by' => $userId,
            ]),
            'proje' => $this->createProjectRecord($data, $userId, $batch),
            'destek' => TtoSupportRequest::create([
                'request_no' => ! empty($data['request_no']) ? $data['request_no'] : 'DST-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'title' => $data['title'],
                'requester_name' => $data['requester_name'],
                'requester_email' => $data['requester_email'] ?? null,
                'requester_type' => $data['requester_type'] ?? 'akademisyen',
                'category' => $data['category'] ?? 'proje_hazirlama',
                'priority' => $data['priority'] ?? 'normal',
                'status' => $data['status'] ?? 'basvuru_alindi',
                'due_date' => $data['due_date'] ?? null,
                'description' => $data['description'] ?? null,
                'created_by' => $userId,
            ]),
            'girisimcilik' => TtoVenture::create([
                'code' => ! empty($data['code']) ? $data['code'] : 'GRS-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'name' => $data['name'],
                'founder_name' => $data['founder_name'],
                'founder_email' => $data['founder_email'] ?? null,
                'founder_phone' => $data['founder_phone'] ?? null,
                'sector' => $data['sector'] ?? null,
                'stage' => $data['stage'] ?? 'basvuru',
                'applied_at' => $data['applied_at'] ?? now()->toDateString(),
                'evaluation_score' => isset($data['evaluation_score']) ? min(100, (int) $data['evaluation_score']) : null,
                'business_idea' => $data['business_idea'] ?? null,
                'created_by' => $userId,
            ]),
            'usi' => TtoCollaboration::create([
                'code' => ! empty($data['code']) ? $data['code'] : 'USI-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'title' => $data['title'],
                'type' => $data['type'] ?? 'is_birligi_talebi',
                'organization_id' => TtoOrganization::firstOrCreate(['name' => $data['organization_name']], ['created_by' => $userId])->id,
                'academic_name' => $data['academic_name'] ?? null,
                'academic_department' => $data['academic_department'] ?? null,
                'start_date' => $data['start_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'budget' => $data['budget'] ?? null,
                'status' => $data['status'] ?? 'talep',
                'description' => $data['description'] ?? null,
                'created_by' => $userId,
            ]),
            'fsmh' => TtoIpRecord::create([
                'record_no' => ! empty($data['record_no']) ? $data['record_no'] : 'FSMH-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'title' => $data['title'],
                'ip_type' => $data['ip_type'] ?? 'bulus_bildirimi',
                'inventors' => $data['inventors'],
                'application_no' => $data['application_no'] ?? null,
                'application_date' => $data['application_date'] ?? null,
                'deadline_date' => $data['deadline_date'] ?? null,
                'attorney_name' => $data['attorney_name'] ?? null,
                'registry_office' => $data['registry_office'] ?? null,
                'status' => $data['status'] ?? 'bildirim_alindi',
                'created_by' => $userId,
            ]),
            'personel' => $this->createPersonnelRecord($data),
            'stajyer' => Intern::create([
                'full_name' => $data['full_name'],
                'university' => $data['university'] ?? null,
                'department' => $data['department'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'start_date' => $data['start_date'] ?? now()->toDateString(),
                'end_date' => $data['end_date'] ?? now()->addMonth()->toDateString(),
                'status' => 'basvuru_alindi',
            ]),
            'yazisma' => OfficialCorrespondence::create([
                'tracking_no' => ! empty($data['tracking_no']) ? $data['tracking_no'] : 'YZS-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'direction' => $data['direction'] ?? 'expected',
                'institution' => $data['institution'],
                'subject' => $data['subject'],
                'letter_date' => $data['letter_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? null,
                'status' => ($data['direction'] ?? 'expected') === 'outgoing' ? 'taslak' : 'cevap_bekleniyor',
                'created_by' => $userId,
            ]),
            'evrak' => DocumentRegister::create([
                'register_no' => ! empty($data['register_no']) ? $data['register_no'] : 'EVR-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
                'direction' => $data['direction'] ?? 'incoming',
                'document_date' => $data['document_date'],
                'institution' => $data['institution'],
                'subject' => $data['subject'],
                'status' => 'kaydedildi',
                'created_by' => $userId,
            ]),
            'veri' => $this->createDataRecord($data, $userId),
        };
    }

    private function createAssetRecord(array $data): Asset
    {
        $qty = isset($data['quantity']) && $data['quantity'] > 0 ? (int) $data['quantity'] : 1;
        $unitPrice = $data['unit_price'] ?? null;
        $totalPrice = $data['price'] ?? ($unitPrice !== null ? round((float) $unitPrice * $qty, 2) : null);

        $asset = new Asset([
            'asset_no' => ! empty($data['asset_no']) ? $data['asset_no'] : 'DMB-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
            'name' => $data['name'],
            'category' => $data['category'] ?? null,
            'brand' => $data['brand'] ?? null,
            'model' => $data['model'] ?? null,
            'serial_number' => $data['serial_number'] ?? null,
            'supplier' => $data['supplier'] ?? null,
            'purchase_date' => $data['purchase_date'] ?? null,
            'quantity' => $qty,
            'unit_price' => $unitPrice,
            'price' => $totalPrice,
            'has_warranty' => $data['has_warranty'] ?? (! empty($data['warranty_end_date']) ? true : null),
            'warranty_start_date' => $data['warranty_start_date'] ?? null,
            'warranty_end_date' => $data['warranty_end_date'] ?? null,
            'warranty_months' => isset($data['warranty_months']) ? (int) $data['warranty_months'] : null,
            'invoice_no' => $data['invoice_no'] ?? null,
            'unit' => $data['unit'] ?? null,
            'location' => $data['location'] ?? null,
            'personnel_id' => $this->resolvePersonnelId($data['responsible_person'] ?? null),
            'status' => $data['status'] ?? 'aktif',
            'notes' => $data['notes'] ?? null,
        ]);
        $asset->warranty_status = $asset->computeWarrantyStatus();
        $asset->save();

        return $asset;
    }

    private function createProjectRecord(array $data, int $userId, ?ImportBatch $batch): TtoProject
    {
        $project = TtoProject::create([
            'project_no' => ! empty($data['project_no']) ? $data['project_no'] : 'PRJ-'.now()->format('Y').'-'.strtoupper(Str::random(5)),
            'title' => $data['title'],
            'project_type' => $data['project_type'] ?? null,
            'program_name' => $data['program_name'] ?? null,
            'applicant_name' => $data['applicant_name'] ?? null,
            'coordinator_name' => $data['coordinator_name'] ?? null,
            'institution' => $data['institution'] ?? null,
            'partners' => $data['partners'] ?? null,
            'objective' => $data['objective'] ?? null,
            'summary' => $data['summary'] ?? ($batch?->content_preview_text ? Str::limit($batch->content_preview_text, 4000) : null),
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'duration_months' => isset($data['duration_months']) ? (int) $data['duration_months'] : null,
            'total_budget' => $data['total_budget'] ?? null,
            'grant_amount' => $data['grant_amount'] ?? null,
            'co_financing' => $data['co_financing'] ?? null,
            'expected_outputs' => $data['expected_outputs'] ?? null,
            'expected_results' => $data['expected_results'] ?? null,
            'status' => $data['status'] ?? 'basvuru',
            'created_by' => $userId,
        ]);

        // Belge tabanlı aktarımda (DOCX, PDF, PPTX, TXT, MD, RTF) orijinal dosyayı projeye private belge olarak bağla
        if ($batch && in_array($batch->extension, ['docx', 'pdf', 'pptx', 'txt', 'md', 'rtf'], true) && Storage::disk('local')->exists($batch->stored_path)) {
            $docPath = 'documents/'.date('Y/m').'/'.Str::random(40).'.'.$batch->extension;
            Storage::disk('local')->copy($batch->stored_path, $docPath);
            $doc = Document::create([
                'name' => pathinfo($batch->original_name, PATHINFO_FILENAME),
                'original_name' => $batch->original_name,
                'path' => $docPath,
                'mime' => $batch->mime ?: 'application/octet-stream',
                'extension' => $batch->extension,
                'size' => $batch->file_size,
                'current_version' => 1,
                'status' => 'aktif',
                'approval_status' => 'onay_bekliyor',
                'module_key' => 'proje',
                'attachable_type' => 'proje',
                'attachable_id' => $project->id,
                'uploaded_by' => $userId,
            ]);
            $project->update(['source_document_id' => $doc->id]);
        }

        return $project->fresh();
    }

    private function createPersonnelRecord(array $data): Personnel
    {
        $parts = preg_split('/\s+/', trim((string) $data['full_name']));
        $last = count($parts) > 1 ? array_pop($parts) : '-';
        $first = implode(' ', $parts) ?: $last;

        return Personnel::create([
            'first_name' => $first,
            'last_name' => $last,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'department' => $data['department'] ?? null,
            'title' => $data['title'] ?? null,
            'status' => 'aktif',
        ]);
    }

    private function createDataRecord(array $data, int $userId): DataRecord
    {
        $catName = $data['category_name'] ?? 'Genel Kurumsal Veriler';
        $cat = DataCategory::firstOrCreate(
            ['slug' => Str::slug($catName)],
            ['name' => $catName, 'description' => 'Akıllı Veri Aktarımı ile oluşturuldu']
        );

        return DataRecord::create([
            'data_category_id' => $cat->id,
            'title' => $data['title'],
            'values' => $data,
            'created_by' => $userId,
        ]);
    }

    private function updateTargetRecord(string $modKey, int $id, array $data)
    {
        $modelClass = ModuleImportRegistry::modules()[$modKey]['model'];
        $record = $modelClass::findOrFail($id);

        $fillable = array_filter($data, fn ($v) => $v !== null && $v !== '');
        unset($fillable['computed_warranty_status']);

        if ($modKey === 'demirbas') {
            if (isset($fillable['responsible_person'])) {
                $pid = $this->resolvePersonnelId($fillable['responsible_person']);
                if ($pid) {
                    $fillable['personnel_id'] = $pid;
                }
                unset($fillable['responsible_person']);
            }
            if (! empty($fillable['warranty_end_date']) && ! array_key_exists('has_warranty', $fillable)) {
                $fillable['has_warranty'] = true;
            }
            $record->fill($fillable);
            $record->warranty_status = $record->computeWarrantyStatus();
            $record->save();

            return $record->fresh();
        }

        if ($modKey === 'usi' && isset($fillable['organization_name'])) {
            $fillable['organization_id'] = TtoOrganization::firstOrCreate(['name' => $fillable['organization_name']])->id;
            unset($fillable['organization_name']);
        }

        $record->update($fillable);

        return $record->fresh();
    }

    private function resolvePersonnelId(?string $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        $parts = preg_split('/\s+/', $name);
        if (count($parts) >= 2) {
            $last = array_pop($parts);
            $first = implode(' ', $parts);

            return Personnel::where('first_name', 'like', $first)->where('last_name', 'like', $last)->value('id');
        }

        return Personnel::where('first_name', 'like', "%{$name}%")->orWhere('last_name', 'like', "%{$name}%")->value('id');
    }
}
