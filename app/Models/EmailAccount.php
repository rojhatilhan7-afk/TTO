<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailAccount extends Model
{
    use Auditable;

    public static string $auditModule = 'yazisma';

    protected array $auditExclude = ['encrypted_password', 'encrypted_oauth_tokens'];

    protected $hidden = ['encrypted_password', 'encrypted_oauth_tokens'];

    protected $fillable = [
        'name', 'email', 'provider',
        'imap_host', 'imap_port', 'imap_encryption',
        'smtp_host', 'smtp_port', 'smtp_encryption',
        'username', 'encrypted_password', 'encrypted_oauth_tokens',
        'oauth_status', 'is_active', 'sync_interval_minutes',
        'last_synced_at', 'last_error', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'encrypted_password' => 'encrypted',
            'encrypted_oauth_tokens' => 'encrypted:array',
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public static function providers(): array
    {
        return [
            'imap_smtp' => 'IMAP / SMTP (Kurumsal Sunucu)',
            'gmail_oauth' => 'Gmail API / OAuth 2.0',
            'microsoft_graph' => 'Microsoft 365 / Graph OAuth 2.0',
            'custom' => 'Diğer / Özel Sağlayıcı',
        ];
    }

    public static function oauthStatuses(): array
    {
        return [
            'disconnected' => 'Bağlı Değil',
            'connected' => 'Bağlı',
            'expired' => 'Süresi Doldu',
            'error' => 'Hata',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function emails(): HasMany
    {
        return $this->hasMany(Email::class);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(EmailSyncLog::class)->latest('id');
    }

    public function hasCredentialsConfigured(): bool
    {
        if ($this->provider === 'imap_smtp') {
            return filled($this->smtp_host) && filled($this->username) && filled($this->encrypted_password);
        }

        return $this->oauth_status === 'connected' && ! empty($this->encrypted_oauth_tokens);
    }
}
