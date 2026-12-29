<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;

/**
 * Idempotent: mevcut rol/yetki atamalarını korur, yeni eklenen modül ve sekme yetkilerini ekler.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionCatalog::modules() as $module => $def) {
            foreach ($def['permissions'] as $action => $label) {
                Permission::updateOrCreate(
                    ['key' => "$module.$action"],
                    ['label' => $def['label'].' - '.$label, 'module' => $module]
                );
            }
        }

        $all = Permission::pluck('id', 'key');
        $newModules = ['egitim', 'destek', 'girisimcilik', 'usi', 'fsmh', 'proje', 'correspondence', 'yetki', 'aktarim', 'document-studio', 'calculator', 'audit', 'dashboard', 'asistan', 'karar', 'is_akisi', 'takvim', 'finans', 'ik', 'eimza', 'yedekleme'];

        $definitions = [
            'super-admin' => ['Super Admin', 'Tüm yetkilere sahip sistem yöneticisi.',
                collect($all->keys())->reject(fn ($k) => $k === 'dosya.self_approve')->all()],
            'yonetici' => ['Yönetici', 'Sistem ayarları, rol yönetimi, yedekleme ve süper admin denetimi hariç tüm operasyonel yetkiler.',
                collect($all->keys())->reject(fn ($k) => in_array($k, ['rol.manage', 'ayar.manage', 'dosya.self_approve', 'yedekleme.manage'], true) || str_starts_with($k, 'audit.'))->all()],
            'personel' => ['Personel', 'Günlük operasyonel işlemler; silme, onay ve yönetim yetkisi yok.',
                collect($all->keys())->filter(fn ($k) => preg_match('/^(demirbas|stajyer|veri|dosya)\.(view|create|update|assign|upload|download|import|export)$/', $k)
                    || preg_match('/^(egitim|destek|girisimcilik|usi|fsmh|proje)\.(view|create|update|dashboard\.view|liste\.view|katilimci\.view|katilimci\.create|talep\.view|girisim\.view|mentorluk\.view|mentorluk\.create|firma\.view|firma\.create|toplanti\.create|bulus\.view|belge\.view|belge\.upload|belge\.download|rapor\.view)$/', $k)
                    || in_array($k, ['personel.view', 'rapor.view', 'correspondence.view', 'correspondence.create', 'correspondence.update', 'correspondence.send', 'document-studio.view', 'document-studio.create', 'document-studio.edit', 'document-studio.export', 'calculator.view', 'calculator.use', 'calculator.history', 'dashboard.view', 'dashboard.details', 'dashboard.analytics', 'asistan.view', 'takvim.view', 'takvim.create', 'ik.view', 'ik.create', 'finans.view', 'is_akisi.view', 'eimza.view'], true))->all()],
            'goruntuleme' => ['Sadece Görüntüleme', 'Salt okunur erişim (veri değiştirme, yükleme, onaylama ve dışa aktarma kapalı).',
                collect($all->keys())->filter(fn ($k) => (str_ends_with($k, '.view') || $k === 'dashboard.details')
                    && ! in_array($k, ['log.view', 'kullanici.view', 'rol.view', 'ayar.view', 'correspondence.private.view', 'audit.view', 'yedekleme.view'], true))->all()],
        ];

        foreach ($definitions as $slug => [$name, $description, $keys]) {
            $role = Role::firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description, 'is_system' => true]);
            $ids = collect($keys)->filter(fn ($k) => isset($all[$k]))->map(fn ($k) => $all[$k])->all();

            if ($role->wasRecentlyCreated || $slug === 'super-admin') {
                $role->permissions()->sync($ids);
            } else {
                // Yeni eklenen modül ve dosya.approve yetkilerini mevcut atamaları bozmadan ekle
                $newIds = collect($keys)
                    ->filter(fn ($k) => isset($all[$k]) && (in_array(explode('.', $k)[0], $newModules, true) || $k === 'dosya.approve'))
                    ->map(fn ($k) => $all[$k])->all();
                if (! empty($newIds)) {
                    $role->permissions()->syncWithoutDetaching($newIds);
                }
            }
        }
    }
}
