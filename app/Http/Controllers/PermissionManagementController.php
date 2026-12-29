<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Kullanıcı ve sekme bazlı gelişmiş yetkilendirme paneli.
 * Admin tam yetkiye sahiptir; yetkili Yönetici kendi yetki sınırları içinde ve yalnızca alt rollerdeki kullanıcıları yönetebilir.
 */
class PermissionManagementController extends Controller
{
    public function index(Request $request)
    {
        $actor = $request->user();
        $users = User::with('role')->orderBy('name')->get();
        $selectedUser = $request->filled('user_id')
            ? User::with(['role.permissions', 'userPermissions'])->findOrFail($request->integer('user_id'))
            : $users->first();

        $canManageTarget = $selectedUser ? $this->canManageUser($actor, $selectedUser) : false;
        $modules = PermissionCatalog::modules();
        $actorPermKeys = $actor->isSuperAdmin() ? PermissionCatalog::keys() : $actor->permissionKeys();

        $effectiveKeys = $selectedUser ? $selectedUser->permissionKeys() : [];
        $overrideMap = $selectedUser ? $selectedUser->userOverrideMap() : [];

        $assignableRoles = Role::orderBy('id')
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->whereNotIn('slug', ['super-admin', 'yonetici']))
            ->get();

        $history = AuditLog::where('module', 'yetki')->latest('id')->limit(20)->get();

        return view('yetki.index', compact(
            'users', 'selectedUser', 'canManageTarget', 'modules',
            'actorPermKeys', 'effectiveKeys', 'overrideMap', 'assignableRoles', 'history'
        ));
    }

    public function update(Request $request, User $kullanici): RedirectResponse
    {
        $actor = $request->user();
        if (! $this->canManageUser($actor, $kullanici)) {
            abort(403, 'Bu kullanıcının yetkilerini değiştirme yetkiniz bulunmuyor.');
        }

        $data = $request->validate([
            'role_id' => ['nullable', 'exists:roles,id'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,key'],
            'reason' => ['nullable', 'string', 'max:300'],
        ]);

        // Yönetici, rol yükseltme yapamaz
        if (! empty($data['role_id'])) {
            $newRole = Role::findOrFail($data['role_id']);
            if (! $actor->isSuperAdmin() && in_array($newRole->slug, ['super-admin', 'yonetici'], true)) {
                abort(403, 'Yönetici, Admin veya Yönetici rolü atayamaz.');
            }
        }

        $requestedKeys = collect($data['permissions'] ?? [])->unique()->values()->all();

        // Yönetici kendi sahip olmadığı bir yetkiyi başkasına veremez
        if (! $actor->isSuperAdmin()) {
            $actorKeys = $actor->permissionKeys();
            $unauthorized = array_diff($requestedKeys, $actorKeys);
            if (! empty($unauthorized)) {
                abort(403, 'Sahip olmadığınız yetkileri başka bir kullanıcıya atayamazsınız.');
            }
        }

        $before = $kullanici->permissionKeys();
        sort($before);

        DB::transaction(function () use ($kullanici, $data, $requestedKeys, $actor) {
            if (! empty($data['role_id']) && (int) $data['role_id'] !== (int) $kullanici->role_id) {
                $kullanici->update(['role_id' => $data['role_id']]);
                $kullanici->refresh();
                $kullanici->clearPermissionCache();
            }

            $roleKeys = $kullanici->role ? $kullanici->role->permissions()->pluck('key')->all() : [];
            $allPerms = Permission::pluck('id', 'key');

            // Rolde olup istenmeyenler -> explicit 'deny', rolde olmayıp istenenler -> explicit 'allow'
            $syncData = [];
            foreach ($roleKeys as $rk) {
                if (! in_array($rk, $requestedKeys, true) && isset($allPerms[$rk])) {
                    $syncData[$allPerms[$rk]] = ['effect' => 'deny', 'granted_by' => $actor->id];
                }
            }
            foreach ($requestedKeys as $rq) {
                if (! in_array($rq, $roleKeys, true) && isset($allPerms[$rq])) {
                    $syncData[$allPerms[$rq]] = ['effect' => 'allow', 'granted_by' => $actor->id];
                }
            }

            $kullanici->userPermissions()->sync($syncData);
        });

        $kullanici->clearPermissionCache();
        $after = $kullanici->permissionKeys();
        sort($after);

        AuditLog::record(
            'yetki',
            'update',
            "{$kullanici->name} kullanıcısının yetkileri güncellendi".(! empty($data['reason']) ? " (Gerekçe: {$data['reason']})" : ''),
            $kullanici,
            ['permissions_count' => count($before), 'permissions' => $before],
            ['permissions_count' => count($after), 'permissions' => $after]
        );

        return redirect()->route('yetki.index', ['user_id' => $kullanici->id])
            ->with('success', "{$kullanici->name} için yetkiler kaydedildi.");
    }

    private function canManageUser(User $actor, User $target): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }
        // Yönetici kendi yetkisini yükseltemez, Admin veya başka Yöneticiyi düzenleyemez
        if ($actor->id === $target->id) {
            return false;
        }
        if (in_array($target->role?->slug, ['super-admin', 'yonetici'], true)) {
            return false;
        }

        return $actor->can('yetki.manage');
    }
}
