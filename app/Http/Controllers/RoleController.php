<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public function index()
    {
        return view('rol.index', [
            'roles' => Role::withCount(['users', 'permissions'])->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        return view('rol.form', $this->formData(new Role()));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,key'],
        ]);
        $role = Role::create([
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name']),
            'description' => $data['description'] ?? null,
        ]);
        $this->syncPermissions($role, $data['permissions'] ?? []);

        return redirect()->route('rol.index')->with('success', 'Rol oluşturuldu.');
    }

    public function edit(Role $rol)
    {
        return view('rol.form', $this->formData($rol));
    }

    public function update(Request $request, Role $rol): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,key'],
        ]);

        if ($rol->slug === 'super-admin') {
            return back()->with('error', 'Super Admin rolü düzenlenemez; tüm yetkilere sahiptir.');
        }

        $rol->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
        $this->syncPermissions($rol, $data['permissions'] ?? []);

        return redirect()->route('rol.index')->with('success', 'Rol güncellendi.');
    }

    public function destroy(Role $rol): RedirectResponse
    {
        if ($rol->is_system) {
            return back()->with('error', 'Sistem rolleri silinemez.');
        }
        if ($rol->users()->exists()) {
            return back()->with('error', 'Bu role atanmış kullanıcılar var; önce kullanıcıların rolünü değiştirin.');
        }
        $rol->delete();

        return redirect()->route('rol.index')->with('success', 'Rol silindi.');
    }

    private function formData(Role $role): array
    {
        return [
            'role' => $role,
            'modules' => PermissionCatalog::modules(),
            'selected' => $role->exists ? $role->permissions()->pluck('key')->all() : [],
        ];
    }

    private function syncPermissions(Role $role, array $keys): void
    {
        $before = $role->permissions()->pluck('key')->sort()->values()->all();
        $role->permissions()->sync(Permission::whereIn('key', $keys)->pluck('id'));
        $after = collect($keys)->sort()->values()->all();

        if ($before !== $after) {
            AuditLog::record('rol', 'update', "“{$role->name}” rolünün yetkileri değiştirildi", $role,
                ['permissions' => $before], ['permissions' => $after]);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $slug = Str::slug($name) ?: 'rol';
        $base = $slug;
        $i = 2;
        while (Role::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
