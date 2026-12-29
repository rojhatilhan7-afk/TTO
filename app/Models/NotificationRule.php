<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationRule extends Model
{
    protected $fillable = [
        'category', 'label', 'days_before_json', 'notify_overdue',
        'overdue_repeat_days', 'is_active', 'is_mandatory', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'days_before_json' => 'array',
            'notify_overdue' => 'boolean',
            'is_active' => 'boolean',
            'is_mandatory' => 'boolean',
            'overdue_repeat_days' => 'integer',
        ];
    }

    public static function ensureDefaults(): void
    {
        $defaults = [
            ['category' => 'egitim', 'label' => 'Eğitim ve Etkinlik Hatırlatmaları', 'days_before_json' => [30, 15, 7, 3, 1, 0], 'notify_overdue' => false, 'overdue_repeat_days' => 1, 'is_mandatory' => false],
            ['category' => 'garanti', 'label' => 'Demirbaş Garanti Süresi Uyarıları', 'days_before_json' => [90, 60, 30, 15, 7, 3, 1, 0], 'notify_overdue' => true, 'overdue_repeat_days' => 7, 'is_mandatory' => false],
            ['category' => 'yazisma', 'label' => 'Resmî Yazışma ve Evrak Son Tarihleri', 'days_before_json' => [7, 3, 1, 0], 'notify_overdue' => true, 'overdue_repeat_days' => 1, 'is_mandatory' => false],
            ['category' => 'proje', 'label' => 'Proje, İş Birliği ve Destek Tarihleri', 'days_before_json' => [30, 15, 7, 3, 1, 0], 'notify_overdue' => true, 'overdue_repeat_days' => 3, 'is_mandatory' => false],
            ['category' => 'fsmh', 'label' => 'Fikrî ve Sınai Mülkiyet Son Tarihleri', 'days_before_json' => [60, 30, 15, 7, 3, 1, 0], 'notify_overdue' => true, 'overdue_repeat_days' => 3, 'is_mandatory' => false],
            ['category' => 'stajyer', 'label' => 'Stajyer Başlangıç / Bitiş Tarihleri', 'days_before_json' => [7, 3, 1, 0], 'notify_overdue' => false, 'overdue_repeat_days' => 1, 'is_mandatory' => false],
            ['category' => 'belge_onay', 'label' => 'Onay Bekleyen Belgeler', 'days_before_json' => [0], 'notify_overdue' => true, 'overdue_repeat_days' => 1, 'is_mandatory' => false],
            ['category' => 'guvenlik', 'label' => 'Kritik Sistem ve Güvenlik Bildirimleri', 'days_before_json' => [0], 'notify_overdue' => true, 'overdue_repeat_days' => 1, 'is_mandatory' => true],
        ];

        foreach ($defaults as $d) {
            static::firstOrCreate(['category' => $d['category']], array_merge($d, ['is_active' => true]));
        }
    }
}
