<?php

namespace Tests\Feature\Core;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class RbacAndAuditTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_viewer_cannot_open_admin_pages(): void
    {
        $this->actingAsRole('goruntuleme');
        foreach (['/kullanicilar', '/roller', '/islem-gecmisi', '/sistem-ayarlari'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/roller', ['name' => 'X'])->assertForbidden();
    }

    public function test_manager_can_view_users_and_logs_but_not_manage_roles(): void
    {
        $this->actingAsRole('yonetici');
        $this->get('/kullanicilar')->assertOk();
        $this->get('/islem-gecmisi')->assertOk();
        $this->get('/roller')->assertOk();
        $this->get('/roller/olustur')->assertForbidden();
        $this->get('/sistem-ayarlari')->assertOk();
    }

    public function test_super_admin_can_do_everything(): void
    {
        $this->actingAsRole('super-admin');
        $this->get('/roller/olustur')->assertOk();
        $this->get('/sistem-ayarlari')->assertOk();
    }

    public function test_user_crud_and_validation(): void
    {
        $this->actingAsRole('super-admin');
        $roleId = Role::where('slug', 'personel')->value('id');

        $this->post('/kullanicilar', ['name' => '', 'email' => 'bad', 'role_id' => $roleId, 'is_active' => 1, 'password' => 'x'])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post('/kullanicilar', [
            'name' => 'Ayşe Demir', 'email' => 'ayse@tto.test', 'role_id' => $roleId, 'is_active' => 1,
            'password' => 'Parola123', 'password_confirmation' => 'Parola123',
        ])->assertRedirect(route('kullanici.index'));

        $user = User::where('email', 'ayse@tto.test')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['module' => 'kullanici', 'action' => 'create', 'record_id' => $user->id]);

        $this->put("/kullanicilar/{$user->id}", [
            'name' => 'Ayşe D.', 'email' => 'ayse@tto.test', 'role_id' => $roleId, 'is_active' => 0,
        ])->assertRedirect(route('kullanici.index'));
        $this->assertFalse($user->fresh()->is_active);

        $this->delete("/kullanicilar/{$user->id}")->assertRedirect(route('kullanici.index'));
        $this->assertModelMissing($user);
    }

    public function test_cannot_delete_self_or_assign_super_admin_as_manager(): void
    {
        $manager = $this->actingAsRole('yonetici');
        $this->delete("/kullanicilar/{$manager->id}")->assertSessionHas('error');
        $this->assertModelExists($manager);

        $superRole = Role::where('slug', 'super-admin')->value('id');
        $this->post('/kullanicilar', [
            'name' => 'Sızma', 'email' => 's@tto.test', 'role_id' => $superRole, 'is_active' => 1,
            'password' => 'Parola123', 'password_confirmation' => 'Parola123',
        ])->assertForbidden();
    }

    public function test_role_permissions_are_editable_and_audited(): void
    {
        $this->actingAsRole('super-admin');
        $this->post('/roller', ['name' => 'Demirbaş Sorumlusu', 'permissions' => ['demirbas.view', 'demirbas.assign']])
            ->assertRedirect(route('rol.index'));
        $role = Role::where('slug', 'demirbas-sorumlusu')->firstOrFail();
        $this->assertEqualsCanonicalizing(['demirbas.view', 'demirbas.assign'], $role->permissions()->pluck('key')->all());

        $this->put("/roller/{$role->id}", ['name' => 'Demirbaş Sorumlusu', 'permissions' => ['demirbas.view']])->assertRedirect();
        $this->assertSame(['demirbas.view'], $role->permissions()->pluck('key')->all());
        $this->assertDatabaseHas('audit_logs', ['module' => 'rol', 'action' => 'update']);

        $this->delete("/roller/{$role->id}")->assertRedirect(route('rol.index'));
        $this->delete('/roller/'.Role::where('slug', 'yonetici')->value('id'))->assertSessionHas('error');
    }

    public function test_user_permission_check_follows_role(): void
    {
        $viewer = $this->userWithRole('goruntuleme');
        $this->assertTrue($viewer->hasPermission('demirbas.view'));
        $this->assertFalse($viewer->hasPermission('demirbas.create'));
        $this->assertTrue($this->userWithRole('super-admin')->hasPermission('herhangi.bir'));
    }

    public function test_audit_logs_are_immutable(): void
    {
        $log = AuditLog::record('test', 'create', 'deneme');
        $log->description = 'değişti';
        $this->assertFalse($log->save());
        $this->assertFalse($log->delete());
        $this->assertSame('deneme', $log->fresh()->description);
    }

    public function test_model_changes_are_audited_with_old_and_new_values(): void
    {
        $actor = $this->actingAsRole('super-admin');
        $user = $this->userWithRole('personel', ['name' => 'Eski Ad']);
        $user->update(['name' => 'Yeni Ad']);

        $log = AuditLog::where('record_type', 'User')->where('record_id', $user->id)->where('action', 'update')->latest('id')->first();
        $this->assertSame($actor->id, $log->user_id);
        $this->assertSame('Eski Ad', $log->old_values['name']);
        $this->assertSame('Yeni Ad', $log->new_values['name']);
        $this->assertArrayNotHasKey('password', $log->new_values ?? []);
    }

    public function test_audit_log_page_filters(): void
    {
        $this->actingAsRole('yonetici');
        AuditLog::record('stok', 'stock_in', 'Giriş yapıldı');
        $this->get('/islem-gecmisi?module=stok')->assertOk()->assertSee('Giriş yapıldı');
        $this->get('/islem-gecmisi?module=baska')->assertOk()->assertDontSee('Giriş yapıldı');
    }

    public function test_notifications_are_private_to_each_user(): void
    {
        $a = $this->userWithRole('yonetici');
        $b = $this->userWithRole('yonetici');
        $a->notify(new \App\Notifications\AlertNotification(['key' => 'k1', 'title' => 'Gizli uyarı', 'permission' => 'stok.view']));

        $this->actingAs($b)->get('/bildirimler')->assertOk()->assertDontSee('Gizli uyarı');
        $id = $a->notifications()->first()->id;
        $this->get("/bildirimler/{$id}/ac")->assertNotFound();
        $this->actingAs($a)->get('/bildirimler')->assertSee('Gizli uyarı');
    }

    public function test_global_search_requires_auth_and_min_length(): void
    {
        $this->getJson('/arama?q=ab')->assertUnauthorized();
        $this->actingAsRole('yonetici');
        $this->getJson('/arama?q=a')->assertOk()->assertJson(['groups' => []]);
    }
}
