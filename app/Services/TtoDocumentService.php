<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use App\Notifications\AlertNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Beş yeni TTO modülüne yüklenen dosyaları private storage'a "onay_bekliyor" durumunda kaydeder.
 * Yükleyen kullanıcı kendi dosyasını onaylayamaz; yönetici onayı gerekir.
 */
class TtoDocumentService
{
    public function uploadForApproval(
        UploadedFile $file,
        Model $attachable,
        string $moduleKey,
        ?string $customName = null,
        ?string $description = null,
    ): Document {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, Document::ALLOWED_EXTENSIONS, true) || in_array($ext, ['php', 'phtml', 'exe', 'svg', 'js', 'html'], true)) {
            throw new \InvalidArgumentException("İzin verilmeyen dosya uzantısı: .{$ext}");
        }

        $mime = strtolower((string) $file->getMimeType());
        if (! in_array($mime, Document::ALLOWED_MIMES, true) || str_contains($mime, 'svg') || str_contains($mime, 'php')) {
            throw new \InvalidArgumentException('İzin verilmeyen dosya içeriği (MIME).');
        }

        $originalName = Document::sanitizeOriginalName($file->getClientOriginalName());
        $storedPath = Storage::disk('local')->putFileAs(
            'documents/tto/'.$moduleKey.'/'.date('Y/m'),
            $file,
            Str::random(40).'.'.$ext
        );

        $userId = Auth::id();

        $doc = DB::transaction(function () use ($storedPath, $originalName, $file, $ext, $attachable, $moduleKey, $customName, $description, $userId) {
            $doc = Document::withoutEvents(fn () => Document::create([
                'name' => $customName ? trim($customName) : (pathinfo($originalName, PATHINFO_FILENAME) ?: 'Belge'),
                'original_name' => $originalName,
                'path' => $storedPath,
                'mime' => (string) $file->getMimeType(),
                'size' => (int) $file->getSize(),
                'extension' => $ext,
                'current_version' => 1,
                'status' => 'aktif',
                'approval_status' => 'onay_bekliyor',
                'module_key' => $moduleKey,
                'attachable_type' => $moduleKey,
                'attachable_id' => $attachable->getKey(),
                'description' => $description,
                'uploaded_by' => $userId,
            ]));

            DocumentVersion::create([
                'document_id' => $doc->id,
                'version' => 1,
                'path' => $storedPath,
                'original_name' => $originalName,
                'mime' => $doc->mime,
                'size' => $doc->size,
                'uploaded_by' => $userId,
                'note' => 'Onay bekleyen ilk yükleme',
                'created_at' => now(),
            ]);

            AuditLog::record('dosya', 'upload', "Onay bekleyen belge yüklendi ({$moduleKey}): {$doc->name}", $doc, null, [
                'module_key' => $moduleKey,
                'approval_status' => 'onay_bekliyor',
            ]);

            return $doc;
        });

        // Onay yetkisi olan yöneticilere (yükleyen hariç) bildirim gönder
        User::with('role.permissions')->where('is_active', true)->where('id', '!=', $userId)->get()
            ->filter(fn (User $u) => $u->can('dosya.approve'))
            ->each(function (User $approver) use ($doc, $moduleKey) {
                $approver->notify(new AlertNotification([
                    'key' => "doc-pending-{$doc->id}-u{$approver->id}",
                    'title' => "Onay bekleyen belge ({$moduleKey}): {$doc->name}",
                    'body' => 'Dosya Onay Merkezinden inceleyebilirsiniz.',
                    'tone' => 'warning',
                    'icon' => 'bi-file-earmark-check',
                    'url' => route('dosya.onay.index'),
                    'permission' => 'dosya.approve',
                ]));
            });

        return $doc;
    }
}
