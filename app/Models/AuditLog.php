<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Değiştirilemez, hash zincirli işlem geçmişi kaydı. Güncelleme ve silme engellenir.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    private const SENSITIVE_KEYS = [
        'password', 'remember_token', 'token', 'access_token', 'refresh_token',
        'api_key', 'secret', 'client_secret', 'cookie', 'tc_no', 'identity_no',
        'imap_password', 'smtp_password', 'oauth_token',
    ];

    protected $fillable = [
        'user_id', 'user_name', 'role_name', 'module', 'record_type', 'record_id',
        'action', 'result', 'description', 'old_values', 'new_values',
        'ip_address', 'session_id', 'browser', 'os', 'device_type', 'prev_hash', 'entry_hash',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        string $module,
        string $action,
        ?string $description = null,
        ?Model $record = null,
        ?array $old = null,
        ?array $new = null,
        string $result = 'basarili',
    ): self {
        $user = Auth::user();
        $ip = Request::ip();
        $ua = UserSession::parseUserAgent(Request::userAgent());
        $cleanOld = $old ? self::redactSensitive($old) : null;
        $cleanNew = $new ? self::redactSensitive($new) : null;

        $payload = [
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Sistem',
            'module' => $module,
            'record_type' => $record ? class_basename($record) : null,
            'record_id' => $record?->getKey(),
            'action' => $action,
            'description' => $description,
            'old_values' => $cleanOld,
            'new_values' => $cleanNew,
            'ip_address' => $ip,
        ];

        // Aşama 2.4 zenginleştirilmiş sütunlar mevcutsa doldur ve SHA-256 hash zinciri hesapla
        if (Schema::hasColumn('audit_logs', 'entry_hash')) {
            $prevHash = static::query()->latest('id')->value('entry_hash') ?? 'GENESIS';
            $entryHash = self::computeHash($prevHash, $payload['user_id'], $module, $action, $result, $description, $ip);

            $payload = array_merge($payload, [
                'role_name' => $user?->role?->name,
                'result' => $result,
                'session_id' => Request::hasSession() ? Request::session()->getId() : null,
                'browser' => $ua['browser'],
                'os' => $ua['os'],
                'device_type' => $ua['device_type'],
                'prev_hash' => $prevHash,
                'entry_hash' => $entryHash,
            ]);
        }

        return static::create($payload);
    }

    public static function computeHash(
        string $prevHash,
        ?int $userId,
        string $module,
        string $action,
        string $result,
        ?string $description,
        ?string $ip,
    ): string {
        return hash('sha256', implode('|', [
            $prevHash,
            (string) ($userId ?? 0),
            $module,
            $action,
            $result,
            (string) ($description ?? ''),
            (string) ($ip ?? ''),
        ]));
    }

    /** Son N kaydın hash zinciri bütünlüğünü doğrular. */
    public static function verifyIntegrity(int $limit = 200): array
    {
        if (! Schema::hasColumn('audit_logs', 'entry_hash')) {
            return ['checked' => 0, 'valid' => true, 'broken_id' => null];
        }

        $logs = static::whereNotNull('entry_hash')->orderBy('id')->limit($limit)->get();
        $checked = 0;
        $prev = null;

        foreach ($logs as $log) {
            $checked++;
            $expectedPrev = $prev ?? $log->prev_hash ?? 'GENESIS';
            $expected = self::computeHash(
                $expectedPrev,
                $log->user_id,
                $log->module,
                $log->action,
                $log->result ?? 'basarili',
                $log->description,
                $log->ip_address
            );
            if ($log->entry_hash !== $expected) {
                return ['checked' => $checked, 'valid' => false, 'broken_id' => $log->id];
            }
            $prev = $log->entry_hash;
        }

        return ['checked' => $checked, 'valid' => true, 'broken_id' => null];
    }

    private static function redactSensitive(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            $lk = strtolower((string) $k);
            if (in_array($lk, self::SENSITIVE_KEYS, true) || str_contains($lk, 'password') || str_contains($lk, 'secret') || str_contains($lk, 'token')) {
                continue;
            }
            $out[$k] = $v;
        }

        return $out;
    }

    public static function actionLabels(): array
    {
        return [
            'create' => 'Oluşturma', 'update' => 'Güncelleme', 'delete' => 'Silme',
            'login' => 'Giriş', 'logout' => 'Çıkış', 'login_failed' => 'Başarısız Giriş',
            'access_denied' => 'Yetkisiz Erişim', 'approve' => 'Onaylama', 'reject' => 'Reddetme',
            'audit_view' => 'Denetim Görüntüleme', 'stock_in' => 'Stok Girişi',
            'stock_out' => 'Stok Çıkışı', 'transfer' => 'Transfer', 'count' => 'Sayım',
            'adjust' => 'Düzeltme', 'assign' => 'Zimmet', 'return' => 'İade',
            'upload' => 'Yükleme', 'download' => 'İndirme', 'archive' => 'Arşivleme',
            'import' => 'İçe Aktarma', 'export' => 'Dışa Aktarma', 'restore' => 'Geri Yükleme',
        ];
    }

    public function getActionLabelAttribute(): string
    {
        return self::actionLabels()[$this->action] ?? ucfirst($this->action);
    }
}
