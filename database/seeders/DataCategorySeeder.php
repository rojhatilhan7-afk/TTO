<?php

namespace Database\Seeders;

use App\Models\DataCategory;
use App\Models\DataField;
use Illuminate\Database\Seeder;

class DataCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'slug' => 'proje-verileri',
                'name' => 'Proje Verileri',
                'description' => 'TÜBİTAK, AB, BAP ve diğer destek programları kapsamındaki proje kayıtları.',
                'icon' => 'bi-kanban',
                'fields' => [
                    ['key' => 'proje_kodu', 'label' => 'Proje Kodu', 'type' => 'text', 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'destek_kurumu', 'label' => 'Destek Kurumu', 'type' => 'select', 'options' => ['TÜBİTAK', 'KOSGEB', 'Avrupa Birliği', 'BAP', 'Sanayi Bakanlığı', 'Diğer'], 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'butce', 'label' => 'Bütçe (TL)', 'type' => 'number', 'is_required' => false, 'show_in_list' => true],
                    ['key' => 'baslangic_tarihi', 'label' => 'Başlangıç Tarihi', 'type' => 'date', 'is_required' => false, 'show_in_list' => true],
                    ['key' => 'proje_durumu', 'label' => 'Proje Durumu', 'type' => 'select', 'options' => ['Başvuru', 'Devam Ediyor', 'Tamamlandı', 'İptal'], 'is_required' => true, 'show_in_list' => true],
                ],
            ],
            [
                'slug' => 'akademik-faaliyetler',
                'name' => 'Akademik Faaliyetler',
                'description' => 'Akademik yayınlar, bildiriler, danışmanlıklar ve araştırma çıktıları.',
                'icon' => 'bi-mortarboard',
                'fields' => [
                    ['key' => 'fakulte_bolum', 'label' => 'Fakülte / Bölüm', 'type' => 'text', 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'faaliyet_turu', 'label' => 'Faaliyet Türü', 'type' => 'select', 'options' => ['Makale', 'Bildiri', 'Kitap Bölümü', 'Danışmanlık', 'Seminer'], 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'tarih', 'label' => 'Faaliyet Tarihi', 'type' => 'date', 'is_required' => false, 'show_in_list' => true],
                    ['key' => 'referans_url', 'label' => 'Yayın / Referans Bağlantısı', 'type' => 'url', 'is_required' => false, 'show_in_list' => false],
                ],
            ],
            [
                'slug' => 'universite-sanayi-is-birlikleri',
                'name' => 'Üniversite-Sanayi İş Birlikleri',
                'description' => 'Sanayi kuruluşları ile yürütülen ortak Ar-Ge, danışmanlık ve sözleşmeli çalışmalar.',
                'icon' => 'bi-building-check',
                'fields' => [
                    ['key' => 'firma_adi', 'label' => 'Firma Adı', 'type' => 'text', 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'yetkili_eposta', 'label' => 'Yetkili E-posta', 'type' => 'email', 'is_required' => false, 'show_in_list' => false],
                    ['key' => 'is_birligi_turu', 'label' => 'İş Birliği Türü', 'type' => 'select', 'options' => ['Ar-Ge Projesi', 'Danışmanlık', 'Test / Analiz', 'Lisanslama', 'Protokol'], 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'sozlesme_tarihi', 'label' => 'Sözleşme Tarihi', 'type' => 'date', 'is_required' => false, 'show_in_list' => true],
                    ['key' => 'sozlesme_tutari', 'label' => 'Sözleşme Tutarı (TL)', 'type' => 'number', 'is_required' => false, 'show_in_list' => true],
                ],
            ],
            [
                'slug' => 'patent-ve-fikri-mulkiyet',
                'name' => 'Patent ve Fikri Mülkiyet',
                'description' => 'Buluş bildirimleri, patent, faydalı model ve marka başvuruları.',
                'icon' => 'bi-award',
                'fields' => [
                    ['key' => 'basvuru_no', 'label' => 'Başvuru Numarası', 'type' => 'text', 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'bulus_turu', 'label' => 'Buluş Türü', 'type' => 'select', 'options' => ['Patent', 'Faydalı Model', 'Marka', 'Endüstriyel Tasarım'], 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'basvuru_tarihi', 'label' => 'Başvuru Tarihi', 'type' => 'date', 'is_required' => false, 'show_in_list' => true],
                    ['key' => 'tescil_durumu', 'label' => 'Tescil Durumu', 'type' => 'select', 'options' => ['Buluş Bildirimi', 'Başvuru Yapıldı', 'Araştırma/İnceleme', 'Tescil Edildi', 'Reddedildi'], 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'uluslararasi', 'label' => 'Uluslararası Başvuru (PCT/EP)', 'type' => 'boolean', 'is_required' => false, 'show_in_list' => false],
                ],
            ],
            [
                'slug' => 'etkinlikler',
                'name' => 'Etkinlikler',
                'description' => 'Konferans, çalıştay, bilgi günü ve teknoloji transferi etkinlikleri.',
                'icon' => 'bi-calendar-event',
                'fields' => [
                    ['key' => 'etkinlik_tarihi', 'label' => 'Etkinlik Tarihi', 'type' => 'date', 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'konum', 'label' => 'Konum / Platform', 'type' => 'text', 'is_required' => false, 'show_in_list' => true],
                    ['key' => 'katilimci_sayisi', 'label' => 'Katılımcı Sayısı', 'type' => 'number', 'is_required' => false, 'show_in_list' => true],
                    ['key' => 'etkinlik_turu', 'label' => 'Etkinlik Türü', 'type' => 'select', 'options' => ['Bilgi Günü', 'Çalıştay', 'Konferans', 'Panel', 'Proje Pazarı'], 'is_required' => true, 'show_in_list' => true],
                ],
            ],
            [
                'slug' => 'egitimler',
                'name' => 'Eğitimler',
                'description' => 'Akademisyen, öğrenci ve girişimcilere yönelik eğitim programları.',
                'icon' => 'bi-journal-bookmark',
                'fields' => [
                    ['key' => 'egitmen', 'label' => 'Eğitmen', 'type' => 'text', 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'egitim_tarihi', 'label' => 'Eğitim Tarihi', 'type' => 'date', 'is_required' => false, 'show_in_list' => true],
                    ['key' => 'sure_saat', 'label' => 'Süre (Saat)', 'type' => 'number', 'is_required' => false, 'show_in_list' => true],
                    ['key' => 'katilimci_sayisi', 'label' => 'Katılımcı Sayısı', 'type' => 'number', 'is_required' => false, 'show_in_list' => true],
                ],
            ],
            [
                'slug' => 'girisimcilik',
                'name' => 'Girişimcilik',
                'description' => 'Kuluçka, ön kuluçka, BİGG ve spin-off girişim kayıtları.',
                'icon' => 'bi-rocket-takeoff',
                'fields' => [
                    ['key' => 'girisim_adi', 'label' => 'Girişim / Firma Adı', 'type' => 'text', 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'kurucu_eposta', 'label' => 'Kurucu E-posta', 'type' => 'email', 'is_required' => false, 'show_in_list' => false],
                    ['key' => 'asama', 'label' => 'Aşama', 'type' => 'select', 'options' => ['Fikir', 'Ön Kuluçka', 'Kuluçka', 'Şirketleşti', 'Mezun'], 'is_required' => true, 'show_in_list' => true],
                    ['key' => 'web_sitesi', 'label' => 'Web Sitesi', 'type' => 'url', 'is_required' => false, 'show_in_list' => true],
                ],
            ],
        ];

        foreach ($categories as $def) {
            $fields = $def['fields'];
            unset($def['fields']);

            $category = DataCategory::withoutEvents(fn () => DataCategory::updateOrCreate(
                ['slug' => $def['slug']],
                array_merge($def, ['is_active' => true])
            ));

            foreach ($fields as $index => $fieldDef) {
                DataField::withoutEvents(fn () => DataField::updateOrCreate(
                    ['data_category_id' => $category->id, 'key' => $fieldDef['key']],
                    [
                        'label' => $fieldDef['label'],
                        'type' => $fieldDef['type'],
                        'options' => $fieldDef['options'] ?? null,
                        'is_required' => $fieldDef['is_required'] ?? false,
                        'show_in_list' => $fieldDef['show_in_list'] ?? true,
                        'sort_order' => ($index + 1) * 10,
                    ]
                ));
            }
        }
    }
}
