<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('role')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$request->q}%")->orWhere('email', 'like', "%{$request->q}%")))
            ->when($request->filled('role_id'), fn ($q) => $q->where('role_id', $request->role_id))
            ->orderBy('name')
            ->paginate(15)->withQueryString();

        return view('kullanici.index', ['users' => $users, 'roles' => Role::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('kullanici.form', ['user' => new User(['is_active' => true]), 'roles' => $this->assignableRoles()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        User::create($data);

        return redirect()->route('kullanici.index')->with('success', 'Kullanıcı oluşturuldu.');
    }

    public function edit(User $kullanici)
    {
        return view('kullanici.form', ['user' => $kullanici, 'roles' => $this->assignableRoles()]);
    }

    public function update(Request $request, User $kullanici): RedirectResponse
    {
        if ($kullanici->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403);
        }
        $data = $this->validated($request, $kullanici);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($kullanici->id === $request->user()->id) {
            unset($data['is_active'], $data['role_id']); // kendi hesabını pasifleştiremez / rolünü değiştiremez
        }
        $this->guardLastSuperAdmin($kullanici, $data);
        $kullanici->update($data);

        return redirect()->route('kullanici.index')->with('success', 'Kullanıcı güncellendi.');
    }

    public function destroy(Request $request, User $kullanici): RedirectResponse
    {
        if ($kullanici->id === $request->user()->id) {
            return back()->with('error', 'Kendi hesabınızı silemezsiniz.');
        }
        if ($kullanici->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403);
        }
        if ($kullanici->isSuperAdmin() && User::whereHas('role', fn ($q) => $q->where('slug', 'super-admin'))->count() <= 1) {
            return back()->with('error', 'Son Super Admin silinemez.');
        }
        $kullanici->delete();

        return redirect()->route('kullanici.index')->with('success', 'Kullanıcı silindi.');
    }

    private function assignableRoles()
    {
        return Role::orderBy('name')
            ->when(! auth()->user()->isSuperAdmin(), fn ($q) => $q->where('slug', '!=', 'super-admin'))
            ->get();
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'.($user ? ",{$user->id}" : '')],
            'phone' => ['nullable', 'string', 'max:30'],
            'role_id' => ['required', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ]);

        $role = Role::find($data['role_id']);
        if ($role->slug === 'super-admin' && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Super Admin rolünü yalnızca Super Admin atayabilir.');
        }

        return $data;
    }

    private function guardLastSuperAdmin(User $user, array $data): void
    {
        if (! $user->isSuperAdmin()) {
            return;
        }
        $demoting = (isset($data['role_id']) && Role::find($data['role_id'])?->slug !== 'super-admin')
            || (isset($data['is_active']) && ! $data['is_active']);
        $count = User::where('is_active', true)->whereHas('role', fn ($q) => $q->where('slug', 'super-admin'))->count();
        if ($demoting && $count <= 1) {
            abort(422, 'Son aktif Super Admin pasifleştirilemez veya rolü değiştirilemez.');
        }
    }
}
