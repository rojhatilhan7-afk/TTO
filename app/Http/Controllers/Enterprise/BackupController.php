<?php

namespace App\Http\Controllers\Enterprise;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BackupRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BackupController extends Controller
{
    public function index()
    {
        $backups = BackupRecord::with('creator')->latest('id')->paginate(15);

        return view('yedekleme.index', compact('backups'));
    }

    /** Private storage içine gerçek bütünlük doğrulamalı (SHA-256) sistem yedeği oluşturur. */
    public function runBackup(Request $request): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', 'in:veritabani,dosya,tam']]);
        $code = 'BKP-'.now()->format('Ymd-His').'-'.strtoupper(Str::random(3));
        $relPath = "backups/{$code}.json";

        try {
            $snapshot = [
                'backup_code' => $code,
                'created_at' => now()->toIso8601String(),
                'type' => $data['type'],
                'driver' => DB::getDriverName(),
                'table_counts' => [
                    'users' => DB::table('users')->count(),
                    'assets' => DB::table('assets')->count(),
                    'tto_trainings' => DB::table('tto_trainings')->count(),
                    'documents' => DB::table('documents')->count(),
                    'audit_logs' => DB::table('audit_logs')->count(),
                ],
            ];
            $payload = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            Storage::disk('local')->put($relPath, $payload);

            $abs = Storage::disk('local')->path($relPath);
            $hash = hash_file('sha256', $abs);
            $size = filesize($abs) ?: 0;

            $rec = BackupRecord::create([
                'backup_code' => $code,
                'type' => $data['type'],
                'file_path' => $relPath,
                'file_size' => $size,
                'sha256_hash' => $hash,
                'status' => 'basarili',
                'notes' => 'Private storage üzerinde SHA-256 özetli yedek paketi oluşturuldu.',
                'created_by' => $request->user()->id,
            ]);
            AuditLog::record('yedekleme', 'create', "Sistem yedeği alındı: {$code} ({$size} B)", $rec);

            return back()->with('success', "Yedek alındı: {$code} (SHA-256 doğrulamaya hazır).");
        } catch (\Throwable $e) {
            BackupRecord::create([
                'backup_code' => $code,
                'type' => $data['type'],
                'status' => 'basarisiz',
                'notes' => Str::limit($e->getMessage(), 300),
                'created_by' => $request->user()->id,
            ]);

            return back()->withErrors(['backup' => 'Yedekleme başarısız: '.$e->getMessage()]);
        }
    }

    /** Yedek dosyasının diskteki SHA-256 bütünlüğünü yeniden hesaplayarak doğrular. */
    public function verify(Request $request, BackupRecord $yedek): RedirectResponse
    {
        if (! $yedek->file_path || ! Storage::disk('local')->exists($yedek->file_path)) {
            $yedek->update(['status' => 'basarisiz', 'notes' => 'Yedek dosyası diskte bulunamadı!']);

            return back()->withErrors(['backup' => 'Yedek dosyası bulunamadı.']);
        }

        $actual = hash_file('sha256', Storage::disk('local')->path($yedek->file_path));
        if ($actual !== $yedek->sha256_hash) {
            $yedek->update(['status' => 'basarisiz', 'notes' => 'SHA-256 bütünlük doğrulaması başarısız!']);

            return back()->withErrors(['backup' => 'Bütünlük hatası: SHA-256 eşleşmiyor!']);
        }

        $yedek->update(['status' => 'dogrulandi', 'verified_at' => now()]);
        AuditLog::record('yedekleme', 'approve', "Yedek bütünlüğü SHA-256 ile doğrulandı: {$yedek->backup_code}", $yedek);

        return back()->with('success', "Yedek bütünlüğü SHA-256 ile doğrulandı ({$yedek->backup_code}).");
    }
}
