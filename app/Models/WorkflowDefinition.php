<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkflowDefinition extends Model
{
    use Auditable;

    public static string $auditModule = 'is_akisi';

    protected $fillable = [
        'code', 'name', 'description', 'module', 'version', 'status',
        'steps_json', 'graph_json', 'versions_json', 'is_active', 'published_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'steps_json' => 'array',
            'graph_json' => 'array',
            'versions_json' => 'array',
            'is_active' => 'boolean',
            'version' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function instances(): HasMany
    {
        return $this->hasMany(WorkflowInstance::class);
    }

    /** Örnek dallanmalı kurumsal TTO akış grafiği (Başlangıç → Koşul → Modül Dalları → Onay → Bitiş). */
    public static function sampleGraph(string $module = 'genel'): array
    {
        return [
            'nodes' => [
                ['id' => 'n_start', 'type' => 'start', 'category' => 'temel', 'label' => 'Başlangıç', 'x' => 360, 'y' => 30, 'config' => ['locked' => true, 'module' => $module]],
                ['id' => 'n_create', 'type' => 'record_create', 'category' => 'temel', 'label' => 'Belge / Talep Oluşturuldu', 'x' => 320, 'y' => 130, 'config' => ['module' => $module, 'role_slug' => 'personel', 'due_days' => 1]],
                ['id' => 'n_cond_type', 'type' => 'cond_doc_type', 'category' => 'kosul', 'label' => 'Belge / Modül Türü?', 'x' => 325, 'y' => 240, 'config' => ['condition_field' => 'module', 'branches' => ['Eğitim', 'Demirbaş', 'Finans', 'Proje']]],
                ['id' => 'n_mod_egitim', 'type' => 'mod_egitim', 'category' => 'modul', 'label' => 'Eğitim Sorumlusu', 'x' => 40, 'y' => 365, 'config' => ['module' => 'egitim', 'role_slug' => 'yonetici', 'due_days' => 2]],
                ['id' => 'n_mod_demirbas', 'type' => 'mod_demirbas', 'category' => 'modul', 'label' => 'Demirbaş Sorumlusu', 'x' => 240, 'y' => 365, 'config' => ['module' => 'demirbas', 'role_slug' => 'yonetici', 'due_days' => 2]],
                ['id' => 'n_mod_finans', 'type' => 'mod_finans', 'category' => 'modul', 'label' => 'Finans Sorumlusu', 'x' => 440, 'y' => 365, 'config' => ['module' => 'finans', 'role_slug' => 'yonetici', 'due_days' => 2]],
                ['id' => 'n_mod_proje', 'type' => 'mod_proje', 'category' => 'modul', 'label' => 'Proje Yöneticisi', 'x' => 640, 'y' => 365, 'config' => ['module' => 'proje', 'role_slug' => 'yonetici', 'due_days' => 3]],
                ['id' => 'n_approve', 'type' => 'approve_manager', 'category' => 'onay', 'label' => 'Yetkili Onay Kararı', 'x' => 330, 'y' => 490, 'config' => ['role_slug' => 'super-admin', 'approval_required' => true, 'due_days' => 3, 'reminder_days' => 1]],
                ['id' => 'n_notify_reject', 'type' => 'notify', 'category' => 'temel', 'label' => 'Talep Sahibine Bildir (Ret)', 'x' => 60, 'y' => 610, 'config' => ['recipients' => 'requester']],
                ['id' => 'n_revision', 'type' => 'revision_request', 'category' => 'onay', 'label' => 'Revizyon / Düzeltme Talebi', 'x' => 600, 'y' => 610, 'config' => ['recipients' => 'requester']],
                ['id' => 'n_end', 'type' => 'end', 'category' => 'temel', 'label' => 'Bitiş (Kayıt Tamamlandı)', 'x' => 340, 'y' => 640, 'config' => ['locked' => true]],
            ],
            'edges' => [
                ['id' => 'e1', 'from' => 'n_start', 'to' => 'n_create', 'label' => ''],
                ['id' => 'e2', 'from' => 'n_create', 'to' => 'n_cond_type', 'label' => ''],
                ['id' => 'e3', 'from' => 'n_cond_type', 'to' => 'n_mod_egitim', 'label' => 'Eğitim'],
                ['id' => 'e4', 'from' => 'n_cond_type', 'to' => 'n_mod_demirbas', 'label' => 'Demirbaş'],
                ['id' => 'e5', 'from' => 'n_cond_type', 'to' => 'n_mod_finans', 'label' => 'Finans'],
                ['id' => 'e6', 'from' => 'n_cond_type', 'to' => 'n_mod_proje', 'label' => 'Proje'],
                ['id' => 'e7', 'from' => 'n_mod_egitim', 'to' => 'n_approve', 'label' => ''],
                ['id' => 'e8', 'from' => 'n_mod_demirbas', 'to' => 'n_approve', 'label' => ''],
                ['id' => 'e9', 'from' => 'n_mod_finans', 'to' => 'n_approve', 'label' => ''],
                ['id' => 'e10', 'from' => 'n_mod_proje', 'to' => 'n_approve', 'label' => ''],
                ['id' => 'e11', 'from' => 'n_approve', 'to' => 'n_end', 'label' => 'Onaylandı'],
                ['id' => 'e12', 'from' => 'n_approve', 'to' => 'n_notify_reject', 'label' => 'Reddedildi'],
                ['id' => 'e13', 'from' => 'n_approve', 'to' => 'n_revision', 'label' => 'Revizyon'],
            ],
            'viewport' => ['zoom' => 1, 'x' => 0, 'y' => 0],
        ];
    }

    public static function ensureDefaults(): void
    {
        $defs = [
            ['code' => 'WF-KURUMSAL', 'name' => 'Kurumsal Belge & Talep Onay Akışı (Dallanmalı)', 'description' => 'Belge/modül türüne göre ilgili sorumluya yönlendiren ve yönetici onayı/ret/revizyon dallanması yapan ana akış.', 'module' => 'genel', 'steps_json' => [['order' => 1, 'title' => 'Sorumlu Kontrolü', 'role_slug' => 'yonetici', 'due_days' => 2], ['order' => 2, 'title' => 'Yetkili Onay Kararı', 'role_slug' => 'super-admin', 'due_days' => 3]], 'graph_json' => self::sampleGraph('genel')],
            ['code' => 'WF-EGITIM', 'name' => 'Eğitim Oluşturma ve Onay Süreci', 'description' => 'Eğitim içeriği, bütçe kontrolü ve direktör onayı.', 'module' => 'egitim', 'steps_json' => [['order' => 1, 'title' => 'İçerik ve Bütçe İnceleme', 'role_slug' => 'yonetici', 'due_days' => 2], ['order' => 2, 'title' => 'TTO Direktör Onayı', 'role_slug' => 'super-admin', 'due_days' => 3]], 'graph_json' => self::sampleGraph('egitim')],
            ['code' => 'WF-PROJE', 'name' => 'Proje Başvuru ve Değerlendirme Süreci', 'description' => 'Proje başvurusu teknik değerlendirme ve yönetim onayı.', 'module' => 'proje', 'steps_json' => [['order' => 1, 'title' => 'Teknik Değerlendirme', 'role_slug' => 'yonetici', 'due_days' => 3], ['order' => 2, 'title' => 'Yönetim Onayı', 'role_slug' => 'super-admin', 'due_days' => 5]], 'graph_json' => self::sampleGraph('proje')],
            ['code' => 'WF-HARCAMA', 'name' => 'Bütçe ve Harcama Onay Süreci', 'description' => 'Finansal harcama kontrolü ve onay limitleri.', 'module' => 'finans', 'steps_json' => [['order' => 1, 'title' => 'Birim Yöneticisi Kontrolü', 'role_slug' => 'yonetici', 'due_days' => 2], ['order' => 2, 'title' => 'Üst Yönetim Onayı', 'role_slug' => 'super-admin', 'due_days' => 2]], 'graph_json' => self::sampleGraph('finans')],
        ];
        foreach ($defs as $d) {
            $rec = static::firstOrCreate(['code' => $d['code']], array_merge($d, ['version' => 1, 'status' => 'yayinda', 'is_active' => true, 'published_at' => now()]));
            if (empty($rec->graph_json)) {
                $rec->update(['graph_json' => $d['graph_json'], 'status' => $rec->status ?: 'yayinda']);
            }
        }
    }
}
