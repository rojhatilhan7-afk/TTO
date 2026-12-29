<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role_id', 'is_active', 'theme', 'sidebar_collapsed', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable;

    public static string $auditModule = 'kullanici';

    protected array $auditExclude = ['last_login_at', 'theme', 'sidebar_collapsed'];

    private ?array $rolePermissionCache = null;

    /** @var array<string, string>|null key => allow|deny */
    private ?array $userOverrideCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'sidebar_collapsed' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function userPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')
            ->withPivot(['effect', 'granted_by'])
            ->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->slug === 'super-admin';
    }

    public function clearPermissionCache(): void
    {
        $this->rolePermissionCache = null;
        $this->userOverrideCache = null;
    }

    /** @return array<int, string> */
    public function rolePermissionKeys(): array
    {
        return $this->rolePermissionCache ??= $this->role
            ? $this->role->permissions()->pluck('key')->all()
            : [];
    }

    /** @return array<string, string> */
    public function userOverrideMap(): array
    {
        if ($this->userOverrideCache !== null) {
            return $this->userOverrideCache;
        }

        if (! \Illuminate\Support\Facades\Schema::hasTable('user_permissions')) {
            return $this->userOverrideCache = [];
        }

        return $this->userOverrideCache = $this->userPermissions()
            ->get(['permissions.key'])
            ->mapWithKeys(fn ($p) => [$p->key => $p->pivot->effect])
            ->all();
    }

    /** @return array<int, string> Etkin tüm yetki anahtarları */
    public function permissionKeys(): array
    {
        $effective = array_flip($this->rolePermissionKeys());
        foreach ($this->userOverrideMap() as $key => $effect) {
            if ($effect === 'deny') {
                unset($effective[$key]);
            } else {
                $effective[$key] = true;
            }
        }

        return array_keys($effective);
    }

    /**
     * Özel istisna yetkiler (ör. dosya.self_approve) için Super Admin wildcard'ı olmadan açık atama kontrolü.
     */
    public function hasExplicitPermission(string $key): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $overrides = $this->userOverrideMap();
        if (isset($overrides[$key])) {
            return $overrides[$key] === 'allow';
        }

        return in_array($key, $this->rolePermissionKeys(), true);
    }

    public function hasPermission(string $key): bool
    {
        if (! $this->is_active) {
            return false;
        }

        // Özel güvenlik istisnaları (self_approve) Super Admin wildcard'ından muaf tutulur
        if (in_array($key, ['dosya.self_approve', 'is_akisi.self_approve'], true)) {
            return $this->hasExplicitPermission($key);
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        $overrides = $this->userOverrideMap();
        if (isset($overrides[$key])) {
            return $overrides[$key] === 'allow';
        }

        return in_array($key, $this->rolePermissionKeys(), true);
    }

    public function hasAnyPermission(array $keys): bool
    {
        foreach ($keys as $key) {
            if ($this->hasPermission($key)) {
                return true;
            }
        }

        return false;
    }

    public function getInitialsAttribute(): string
    {
        return collect(explode(' ', trim($this->name)))
            ->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    }
}
