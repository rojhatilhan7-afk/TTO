<?php

namespace App\Http\Controllers\Dosya;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Folder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $currentFolder = $request->filled('klasor')
            ? Folder::with('parent')->findOrFail($request->integer('klasor'))
            : null;

        $q = trim((string) $request->query('q', ''));
        $status = $request->query('durum', 'aktif');
        $type = $request->query('tur', '');
        $attachableType = $request->query('attachable_type');
        $attachableId = $request->filled('attachable_id') ? $request->integer('attachable_id') : null;
        $isFiltering = $q !== '' || $type !== '' || $status === 'arsiv' || ($attachableType && $attachableId);

        $folders = collect();
        if (! $isFiltering) {
            $folders = Folder::query()
                ->when($currentFolder, fn ($query) => $query->where('parent_id', $currentFolder->id), fn ($query) => $query->whereNull('parent_id'))
                ->withCount(['children', 'documents' => fn ($dq) => $dq->where('status', 'aktif')])
                ->orderBy('name')
                ->get();
        }

        $documents = Document::query()
            ->with(['folder', 'uploader'])
            ->when(! $isFiltering, function ($query) use ($currentFolder) {
                if ($currentFolder) {
                    $query->where('folder_id', $currentFolder->id);
                } else {
                    $query->whereNull('folder_id');
                }
            })
            ->when($isFiltering && $currentFolder, fn ($query) => $query->where('folder_id', $currentFolder->id))
            ->when(in_array($status, ['aktif', 'arsiv'], true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('original_name', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->when($type !== '', fn ($query) => $this->applyTypeFilter($query, $type))
            ->when($attachableType && $attachableId, function ($query) use ($attachableType, $attachableId) {
                $query->where('attachable_type', $attachableType)->where('attachable_id', $attachableId);
            })
            ->latest('updated_at')
            ->paginate(24)
            ->withQueryString();

        $allFolders = Folder::query()->orderBy('name')->get();
        $breadcrumbs = $currentFolder ? $currentFolder->breadcrumbs() : [];

        $attachedLabel = null;
        if ($attachableType && $attachableId) {
            $attachedModel = $this->resolveAttachable($attachableType, $attachableId);
            if ($attachedModel) {
                $attachedLabel = ($attachedModel->full_name ?? $attachedModel->name ?? $attachedModel->title ?? "#{$attachableId}");
            }
        }

        return view('dosya.index', compact(
            'currentFolder',
            'folders',
            'documents',
            'allFolders',
            'breadcrumbs',
            'q',
            'status',
            'type',
            'attachableType',
            'attachableId',
            'attachedLabel',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'folder_id' => ['nullable', 'integer', 'exists:folders,id'],
            'description' => ['nullable', 'string', 'max:1000'],
            'name' => ['nullable', 'string', 'max:200'],
            'attachable_type' => ['nullable', 'string', 'max:50'],
            'attachable_id' => ['nullable', 'integer'],
            'files' => ['required_without:file', 'array', 'max:20'],
            'files.*' => ['file', 'max:'.Document::MAX_SIZE_KB],
            'file' => ['required_without:files', 'file', 'max:'.Document::MAX_SIZE_KB],
        ], [
            'files.required_without' => 'En az bir dosya seçmelisiniz.',
            'file.required_without' => 'En az bir dosya seçmelisiniz.',
            'files.*.max' => 'Her dosya en fazla 20 MB olabilir.',
            'file.max' => 'Dosya boyutu en fazla 20 MB olabilir.',
        ]);

        $uploadedFiles = $request->hasFile('files')
            ? $request->file('files')
            : [$request->file('file')];

        foreach ($uploadedFiles as $file) {
            if (! $this->isAllowedUpload($file)) {
                return back()->withErrors([
                    'files' => 'İzin verilmeyen dosya türü: '.$file->getClientOriginalName().'. Yalnızca '.implode(', ', Document::ALLOWED_EXTENSIONS).' uzantılı güvenli dosyalar yüklenebilir.',
                ])->withInput();
            }
        }

        $attachableType = $request->input('attachable_type') ?: null;
        $attachableId = $request->filled('attachable_id') ? $request->integer('attachable_id') : null;

        if ($attachableType !== null || $attachableId !== null) {
            if (! $attachableType || ! $attachableId || ! $this->resolveAttachable($attachableType, $attachableId)) {
                return back()->withErrors([
                    'attachable_id' => 'Bağlanmak istenen kayıt bulunamadı veya desteklenmiyor.',
                ])->withInput();
            }
        }

        $folderId = $request->filled('folder_id') ? $request->integer('folder_id') : null;
        $customName = count($uploadedFiles) === 1 && $request->filled('name') ? trim($request->input('name')) : null;
        $description = $request->input('description');
        $userId = Auth::id();
        $created = [];

        DB::transaction(function () use ($uploadedFiles, $folderId, $customName, $description, $attachableType, $attachableId, $userId, &$created) {
            foreach ($uploadedFiles as $file) {
                $stored = $this->storePrivateFile($file);

                $document = Document::withoutEvents(fn () => Document::create([
                    'folder_id' => $folderId,
                    'name' => $customName ?: pathinfo($stored['original_name'], PATHINFO_FILENAME),
                    'original_name' => $stored['original_name'],
                    'path' => $stored['path'],
                    'mime' => $stored['mime'],
                    'size' => $stored['size'],
                    'extension' => $stored['extension'],
                    'current_version' => 1,
                    'status' => 'aktif',
                    'attachable_type' => $attachableType,
                    'attachable_id' => $attachableId,
                    'description' => $description,
                    'uploaded_by' => $userId,
                ]));

                DocumentVersion::create([
                    'document_id' => $document->id,
                    'version' => 1,
                    'path' => $stored['path'],
                    'original_name' => $stored['original_name'],
                    'mime' => $stored['mime'],
                    'size' => $stored['size'],
                    'uploaded_by' => $userId,
                    'note' => 'İlk yükleme',
                    'created_at' => now(),
                ]);

                AuditLog::record(
                    'dosya',
                    'upload',
                    "Belge “{$document->name}” yüklendi ({$document->formatted_size})",
                    $document,
                    null,
                    ['original_name' => $document->original_name, 'version' => 1, 'size' => $document->size]
                );

                $created[] = $document;
            }
        });

        $msg = count($created) === 1
            ? 'Belge başarıyla yüklendi.'
            : count($created).' belge başarıyla yüklendi.';

        return back()->with('success', $msg);
    }

    public function show(Document $belge): View
    {
        abort_unless($belge->canBeAccessedBy(Auth::user()), 403, 'Onaylanmamış belgeye erişim yetkiniz yok.');
        $belge->load(['folder.parent', 'uploader', 'approver', 'versions.uploader']);
        $allFolders = Folder::query()->orderBy('name')->get();
        $attachedModel = ($belge->attachable_type && $belge->attachable_id)
            ? $this->resolveAttachable($belge->attachable_type, $belge->attachable_id)
            : null;

        return view('dosya.show', [
            'document' => $belge,
            'allFolders' => $allFolders,
            'attachedModel' => $attachedModel,
        ]);
    }

    public function download(Request $request, Document $belge): StreamedResponse
    {
        abort_unless($belge->canBeAccessedBy($request->user()), 403, 'Onaylanmamış veya yetkisiz belge indirilemez.');
        $path = $belge->path;
        $downloadName = $belge->original_name;
        $versionNum = $belge->current_version;

        if ($request->filled('version')) {
            $ver = $belge->versions()->where('version', $request->integer('version'))->firstOrFail();
            $path = $ver->path;
            $downloadName = $ver->original_name;
            $versionNum = $ver->version;
        }

        $this->assertSafePrivatePath($path);
        abort_unless(Storage::disk('local')->exists($path), 404, 'Dosya depolama alanında bulunamadı.');

        AuditLog::record(
            'dosya',
            'download',
            "Belge “{$belge->name}” (v{$versionNum}) indirildi",
            $belge,
            null,
            ['version' => $versionNum]
        );

        return Storage::disk('local')->download($path, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadVersion(Request $request, Document $belge, DocumentVersion $surum): StreamedResponse
    {
        abort_unless($belge->canBeAccessedBy($request->user()), 403, 'Onaylanmamış veya yetkisiz belge sürümü indirilemez.');
        abort_if($surum->document_id !== $belge->id, 404);
        $this->assertSafePrivatePath($surum->path);
        abort_unless(Storage::disk('local')->exists($surum->path), 404, 'Sürüm dosyası bulunamadı.');

        AuditLog::record(
            'dosya',
            'download',
            "Belge “{$belge->name}” (v{$surum->version}) indirildi",
            $belge,
            null,
            ['version' => $surum->version]
        );

        return Storage::disk('local')->download($surum->path, $surum->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function preview(Document $belge): Response
    {
        abort_unless($belge->canBeAccessedBy(Auth::user()), 403, 'Onaylanmamış belge önizlenemez.');
        if (! $belge->isPreviewable()) {
            return redirect()->route('dosya.indir', $belge);
        }

        $this->assertSafePrivatePath($belge->path);
        abort_unless(Storage::disk('local')->exists($belge->path), 404, 'Dosya depolama alanında bulunamadı.');

        return Storage::disk('local')->response($belge->path, $belge->original_name, [
            'Content-Type' => $belge->mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($belge->original_name).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Private storage dışına çıkış (path traversal, benzer isimli dizin ve symlink) denemelerini engeller. */
    private function assertSafePrivatePath(string $path): void
    {
        $normalized = str_replace('\\', '/', $path);
        if (
            $normalized === ''
            || str_contains($normalized, "\0")
            || str_contains($normalized, '..')
            || str_starts_with($normalized, '/')
            || preg_match('/^[a-zA-Z]:/', $normalized)
        ) {
            abort(404, 'Geçersiz dosya yolu.');
        }

        $root = realpath(Storage::disk('local')->path(''));
        $full = realpath(Storage::disk('local')->path($path));
        if ($root === false || $full === false) {
            abort(404, 'Dosya depolama alanında bulunamadı.');
        }

        $rootPrefix = rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        if ($full === $root || ! str_starts_with($full, $rootPrefix) || is_dir($full)) {
            abort(404, 'Geçersiz dosya yolu.');
        }
    }

    public function uploadVersion(Request $request, Document $belge): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:'.Document::MAX_SIZE_KB],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'file.required' => 'Yeni sürüm için dosya seçmelisiniz.',
            'file.max' => 'Dosya boyutu en fazla 20 MB olabilir.',
        ]);

        $file = $request->file('file');
        if (! $this->isAllowedUpload($file)) {
            return back()->withErrors([
                'file' => 'İzin verilmeyen dosya türü. Yalnızca '.implode(', ', Document::ALLOWED_EXTENSIONS).' uzantılı dosyalar yüklenebilir.',
            ]);
        }

        $stored = $this->storePrivateFile($file);
        $userId = Auth::id();

        DB::transaction(function () use ($belge, $stored, $request, $userId) {
            $locked = Document::whereKey($belge->id)->lockForUpdate()->firstOrFail();
            $nextVersion = $locked->current_version + 1;

            DocumentVersion::create([
                'document_id' => $locked->id,
                'version' => $nextVersion,
                'path' => $stored['path'],
                'original_name' => $stored['original_name'],
                'mime' => $stored['mime'],
                'size' => $stored['size'],
                'uploaded_by' => $userId,
                'note' => $request->input('note'),
                'created_at' => now(),
            ]);

            // Yeni sürüm yüklendiğinde önceki sürümün onayı taşınmaz; genel belgeler dahil yeniden onay gerekir.
            Document::withoutEvents(fn () => $locked->update([
                'original_name' => $stored['original_name'],
                'path' => $stored['path'],
                'mime' => $stored['mime'],
                'size' => $stored['size'],
                'extension' => $stored['extension'],
                'current_version' => $nextVersion,
                'approval_status' => 'onay_bekliyor',
                'approved_by' => null,
                'approved_at' => null,
                'rejection_reason' => null,
            ]));

            AuditLog::record(
                'dosya',
                'upload',
                "Belge “{$locked->name}” için yeni sürüm (v{$nextVersion}) yüklendi",
                $locked,
                null,
                ['version' => $nextVersion, 'note' => $request->input('note')]
            );
        });

        return redirect()
            ->route('dosya.show', $belge)
            ->with('success', 'Yeni sürüm yüklendi.');
    }

    public function update(Request $request, Document $belge): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'folder_id' => ['nullable', 'integer', 'exists:folders,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Belge adı zorunludur.',
            'folder_id.exists' => 'Seçilen klasör bulunamadı.',
        ]);

        $belge->update([
            'name' => trim($validated['name']),
            'folder_id' => $request->filled('folder_id') ? (int) $validated['folder_id'] : null,
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('success', 'Belge bilgileri güncellendi.');
    }

    public function archive(Document $belge): RedirectResponse
    {
        $oldStatus = $belge->status;
        $newStatus = $oldStatus === 'arsiv' ? 'aktif' : 'arsiv';

        Document::withoutEvents(fn () => $belge->update(['status' => $newStatus]));

        $action = $newStatus === 'arsiv' ? 'archive' : 'restore';
        AuditLog::record(
            'dosya',
            $action,
            $newStatus === 'arsiv' ? "Belge “{$belge->name}” arşivlendi" : "Belge “{$belge->name}” arşivden geri alındı",
            $belge,
            ['status' => $oldStatus],
            ['status' => $newStatus]
        );

        return back()->with('success', $newStatus === 'arsiv' ? 'Belge arşivlendi.' : 'Belge arşivden geri alındı.');
    }

    public function destroy(Document $belge): RedirectResponse
    {
        $folderId = $belge->folder_id;
        $paths = $belge->versions()->pluck('path')->push($belge->path)->unique()->filter()->all();
        $name = $belge->name;

        DB::transaction(function () use ($belge, $name) {
            AuditLog::record(
                'dosya',
                'delete',
                "Belge “{$name}” ve tüm sürümleri silindi",
                $belge,
                ['original_name' => $belge->original_name, 'versions' => $belge->current_version],
                null
            );

            Document::withoutEvents(fn () => $belge->delete());
        });

        foreach ($paths as $path) {
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }

        return redirect()
            ->route('dosya.index', $folderId ? ['klasor' => $folderId] : [])
            ->with('success', 'Belge ve tüm sürümleri kalıcı olarak silindi.');
    }

    private function isAllowedUpload(UploadedFile $file): bool
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, Document::ALLOWED_EXTENSIONS, true)) {
            return false;
        }

        // Çift uzantı / tehlikeli ad koruması (ör. shell.php.jpg değil ama .php, .phtml, .exe, .svg kesin yasak)
        if (in_array($ext, ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'html', 'htm', 'svg'], true)) {
            return false;
        }

        $mime = strtolower((string) $file->getMimeType());
        if (str_contains($mime, 'svg') || str_contains($mime, 'php') || str_contains($mime, 'executable') || str_contains($mime, 'html') || str_contains($mime, 'javascript')) {
            return false;
        }

        return in_array($mime, Document::ALLOWED_MIMES, true);
    }

    /**
     * @return array{path: string, original_name: string, mime: string, size: int, extension: string}
     */
    private function storePrivateFile(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $originalName = Document::sanitizeOriginalName($file->getClientOriginalName());
        $dir = 'documents/'.date('Y/m');
        $hashedName = Str::random(40).'.'.$ext;

        $path = Storage::disk('local')->putFileAs($dir, $file, $hashedName);

        return [
            'path' => $path,
            'original_name' => $originalName,
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
            'extension' => $ext,
        ];
    }

    private function resolveAttachable(string $alias, int $id): ?object
    {
        $morphClass = Relation::getMorphedModel($alias);
        if (! $morphClass || ! class_exists($morphClass)) {
            return null;
        }

        return $morphClass::find($id);
    }

    private function applyTypeFilter($query, string $type): void
    {
        match ($type) {
            'pdf' => $query->where('extension', 'pdf'),
            'belge' => $query->whereIn('extension', ['doc', 'docx', 'txt']),
            'tablo' => $query->whereIn('extension', ['xls', 'xlsx', 'csv']),
            'sunum' => $query->whereIn('extension', ['ppt', 'pptx']),
            'gorsel' => $query->whereIn('extension', ['png', 'jpg', 'jpeg', 'gif', 'webp']),
            'arsiv' => $query->where('extension', 'zip'),
            default => null,
        };
    }
}
