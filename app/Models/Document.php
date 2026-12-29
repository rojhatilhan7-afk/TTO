<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Document extends Model
{
    use Auditable;

    public static string $auditModule = 'dosya';

    public const MAX_SIZE_KB = 20480; // 20 MB

    public const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'csv', 'txt', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'zip',
    ];

    public const ALLOWED_MIMES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/csv',
        'text/plain',
        'application/csv',
        'image/png',
        'image/jpeg',
        'image/gif',
        'image/webp',
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream', // bazı tarayıcılar docx/xlsx/zip için gönderebilir; uzantı beyaz listesiyle kısıtlı
    ];

    public const INLINE_PREVIEW_EXTENSIONS = [
        'pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'txt',
    ];

    public const INLINE_PREVIEW_MIMES = [
        'application/pdf',
        'image/png',
        'image/jpeg',
        'image/gif',
        'image/webp',
        'text/plain',
    ];

    protected $fillable = [
        'folder_id', 'name', 'original_name', 'path', 'mime', 'size', 'extension',
        'current_version', 'status', 'approval_status', 'module_key',
        'attachable_type', 'attachable_id',
        'description', 'uploaded_by', 'approved_by', 'approved_at', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'current_version' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public static function approvalStatuses(): array
    {
        return [
            'taslak' => 'Taslak',
            'onay_bekliyor' => 'Onay Bekliyor',
            'onaylandi' => 'Onaylandı',
            'reddedildi' => 'Reddedildi',
            'arsivlendi' => 'Arşivlendi',
        ];
    }

    public function getApprovalStatusLabelAttribute(): string
    {
        return self::approvalStatuses()[$this->approval_status ?? 'onaylandi'] ?? ($this->approval_status ?? 'Onaylandı');
    }

    public function isApproved(): bool
    {
        return ($this->approval_status ?? 'onaylandi') === 'onaylandi';
    }

    /** Onaysız dosyalar yalnızca yükleyen kullanıcı veya onay yetkisi olan yöneticilerce görüntülenebilir/indirilebilir; modül bazlı erişim de doğrulanır. */
    public function canBeAccessedBy(User $user): bool
    {
        $modulePermissions = [
            'egitim' => 'egitim.view',
            'destek' => 'destek.view',
            'girisimcilik' => 'girisimcilik.view',
            'usi' => 'usi.view',
            'fsmh' => 'fsmh.view',
            'proje' => 'proje.view',
            'demirbas' => 'demirbas.view',
            'personel' => 'personel.view',
            'stajyer' => 'stajyer.view',
            'yazisma' => 'correspondence.view',
        ];

        if ($this->module_key && isset($modulePermissions[$this->module_key]) && ! $user->isSuperAdmin()) {
            if (! $user->can($modulePermissions[$this->module_key])) {
                return false;
            }
        }

        if ($this->isApproved()) {
            return true;
        }

        return $this->uploaded_by === $user->id || $user->can('dosya.approve');
    }

    /** 4-göz kuralı: yükleyen kişi kendi dosyasını onaylayamaz (özel dosya.self_approve istisnası hariç). */
    public function canBeApprovedBy(User $user): bool
    {
        if (! $user->can('dosya.approve')) {
            return false;
        }
        if ($this->uploaded_by === $user->id && ! $user->hasExplicitPermission('dosya.self_approve')) {
            return false;
        }

        return true;
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('version');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isPreviewable(): bool
    {
        $ext = strtolower($this->extension);

        return in_array($ext, self::INLINE_PREVIEW_EXTENSIONS, true)
            && $ext !== 'svg'
            && ! str_contains(strtolower($this->mime), 'svg');
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) $this->size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.').' KB';
        }

        return $bytes.' B';
    }

    public function getIconClassAttribute(): string
    {
        return match (strtolower($this->extension)) {
            'pdf' => 'bi-file-earmark-pdf text-danger',
            'doc', 'docx' => 'bi-file-earmark-word text-primary',
            'xls', 'xlsx', 'csv' => 'bi-file-earmark-excel text-success',
            'ppt', 'pptx' => 'bi-file-earmark-ppt text-warning',
            'png', 'jpg', 'jpeg', 'gif', 'webp' => 'bi-file-earmark-image text-info',
            'zip' => 'bi-file-earmark-zip text-secondary',
            'txt' => 'bi-file-earmark-text text-muted',
            default => 'bi-file-earmark',
        };
    }

    public static function sanitizeOriginalName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F<>:"\/\\\\|?*]+/u', '_', $name) ?? 'dosya';

        return mb_substr(trim($name) ?: 'dosya', 0, 180);
    }

    public static function globalSearch(string $q): array
    {
        $like = '%'.addcslashes($q, '%_\\').'%';

        return static::query()
            ->with('folder')
            ->where(function ($query) use ($like) {
                $query->where('name', 'like', $like)
                    ->orWhere('original_name', 'like', $like)
                    ->orWhere('description', 'like', $like);
            })
            ->latest('updated_at')
            ->limit(5)
            ->get()
            ->map(fn (self $d) => [
                'title' => $d->name,
                'subtitle' => strtoupper($d->extension).' · '.$d->formatted_size.($d->folder ? ' · '.$d->folder->name : ''),
                'url' => route('dosya.show', $d),
            ])
            ->all();
    }

    public static function notificationAlerts(): array
    {
        return static::query()
            ->where('status', 'aktif')
            ->where('created_at', '>=', now()->subHours(24))
            ->latest('created_at')
            ->limit(20)
            ->get()
            ->map(fn (self $d) => [
                'key' => "belge-{$d->id}",
                'title' => 'Yeni belge yüklendi',
                'body' => "{$d->name} ({$d->formatted_size})",
                'tone' => 'info',
                'icon' => 'bi-file-earmark-arrow-up',
                'url' => route('dosya.show', $d),
                'permission' => 'dosya.view',
            ])
            ->all();
    }
}
