<?php

namespace App\Services\Studio;

use App\Models\StudioTemplate;

class StudioTemplateSeederService
{
    /** Kurumsal hazır şablonları idempotent olarak oluşturur. */
    public static function ensureDefaults(): void
    {
        $defaults = [
            [
                'slug' => 'tto-resmi-yazi',
                'name' => 'TTO Resmî Yazı Şablonu',
                'doc_type' => 'resmi_yazi',
                'description' => 'Standart kurumsal antet, sayı, tarih, konu ve imza alanı içeren resmî yazı şablonu.',
                'placeholders_json' => ['kurum_adi', 'belge_no', 'tarih', 'yetkili_kisi', 'imza_alani'],
                'body_html' => '<div style="text-align:center;"><h2>T.C.<br>{{kurum_adi}}</h2><p><strong>Teknoloji Transfer Ofisi</strong></p></div><p><strong>Sayı:</strong> {{belge_no}}<br><strong>Tarih:</strong> {{tarih}}<br><strong>Konu:</strong> Resmî Yazışma</p><p>Sayın {{yetkili_kisi}},</p><p>Teknoloji Transfer Ofisimiz bünyesinde yürütülen çalışmalar kapsamında işbu resmî yazı tarafınıza sunulmaktadır.</p><p>Gereğini bilgilerinize arz/rica ederim.</p><div style="margin-top:40px;text-align:right;"><strong>{{imza_alani}}</strong><br>TTO Yöneticisi</div>',
            ],
            [
                'slug' => 'tto-kurumsal-rapor',
                'name' => 'Kurumsal Rapor Şablonu',
                'doc_type' => 'rapor',
                'description' => 'Özet, bulgular, veri tablosu ve sonuç bölümleri içeren kurumsal rapor şablonu.',
                'placeholders_json' => ['kurum_adi', 'belge_no', 'tarih', 'personel_adi'],
                'body_html' => '<h1>Kurumsal Değerlendirme Raporu</h1><p><strong>Kurum:</strong> {{kurum_adi}} · <strong>Belge No:</strong> {{belge_no}} · <strong>Tarih:</strong> {{tarih}}</p><h2>1. Yönetici Özeti</h2><p>Rapor özeti bu alanda yer alır.</p><h2>2. Bulgular ve Veriler</h2><table border="1" cellpadding="6" cellspacing="0" style="width:100%;border-collapse:collapse;"><thead><tr><th>Başlık</th><th>Açıklama</th><th>Durum</th></tr></thead><tbody><tr><td>Örnek Kalem</td><td>Detay açıklaması</td><td>Tamamlandı</td></tr></tbody></table><h2>3. Sonuç ve Öneriler</h2><p>Hazırlayan: {{personel_adi}}</p>',
            ],
            [
                'slug' => 'tto-toplanti-tutanagi',
                'name' => 'Toplantı Tutanağı Şablonu',
                'doc_type' => 'toplanti_tutanagi',
                'description' => 'Gündem, katılımcılar, alınan kararlar ve imza tablosu içeren toplantı tutanağı.',
                'placeholders_json' => ['kurum_adi', 'tarih', 'belge_no', 'yetkili_kisi'],
                'body_html' => '<h1>Toplantı Tutanağı</h1><p><strong>Kurum:</strong> {{kurum_adi}} · <strong>Tarih:</strong> {{tarih}} · <strong>Tutanak No:</strong> {{belge_no}}</p><h2>Gündem Maddeleri</h2><ol><li>Açılış ve değerlendirme</li><li>Faaliyet planlaması</li><li>Kapanış ve kararlar</li></ol><h2>Alınan Kararlar</h2><p>Toplantı kararları bu bölüme yazılır.</p><p><strong>Toplantı Başkanı:</strong> {{yetkili_kisi}}</p>',
            ],
            [
                'slug' => 'tto-proje-basvuru',
                'name' => 'Proje Başvuru ve Değerlendirme Şablonu',
                'doc_type' => 'proje_raporu',
                'description' => 'Proje adı, yürütücü, amaç, bütçe ve iş paketi özet tablosu.',
                'placeholders_json' => ['proje_adi', 'kurum_adi', 'tarih', 'belge_no', 'yetkili_kisi'],
                'body_html' => '<h1>Proje Raporu: {{proje_adi}}</h1><p><strong>Belge No:</strong> {{belge_no}} · <strong>Tarih:</strong> {{tarih}} · <strong>Kurum:</strong> {{kurum_adi}}</p><h2>Proje Özeti ve Amacı</h2><p>Projenin kapsamı ve hedefleri burada yer alır.</p><h2>Yürütücü ve Yetkili</h2><p>{{yetkili_kisi}}</p>',
            ],
            [
                'slug' => 'tto-egitim-katilim-belgesi',
                'name' => 'Eğitim Katılım Belgesi',
                'doc_type' => 'katilim_belgesi',
                'description' => 'Eğitim adı, katılımcı adı, tarih ve imza alanı içeren katılım belgesi.',
                'placeholders_json' => ['kurum_adi', 'egitim_adi', 'katilimci_adi', 'tarih', 'belge_no', 'imza_alani'],
                'body_html' => '<div style="text-align:center;border:2px solid #1e293b;padding:32px;"><h3>{{kurum_adi}} · Teknoloji Transfer Ofisi</h3><h1>KATILIM BELGESİ</h1><p>Sayın <strong>{{katilimci_adi}}</strong>,</p><p><strong>{{egitim_adi}}</strong> eğitim programına katılım gösterdiğiniz için bu belge düzenlenmiştir.</p><p><strong>Tarih:</strong> {{tarih}} · <strong>Belge No:</strong> {{belge_no}}</p><div style="margin-top:40px;"><strong>{{imza_alani}}</strong><br>TTO Direktörü</div></div>',
            ],
            [
                'slug' => 'tto-sertifika',
                'name' => 'Kurumsal Sertifika Şablonu',
                'doc_type' => 'sertifika',
                'description' => 'Başarı ve tamamlama sertifikası şablonu.',
                'placeholders_json' => ['kurum_adi', 'egitim_adi', 'katilimci_adi', 'tarih', 'belge_no', 'imza_alani'],
                'body_html' => '<div style="text-align:center;border:3px double #2563eb;padding:36px;"><h3>{{kurum_adi}}</h3><h1>BAŞARI SERTİFİKASI</h1><p>Sayın <strong>{{katilimci_adi}}</strong>, <strong>{{egitim_adi}}</strong> programını başarıyla tamamlamıştır.</p><p>Belge No: {{belge_no}} · Tarih: {{tarih}}</p><div style="margin-top:40px;"><strong>{{imza_alani}}</strong></div></div>',
            ],
            [
                'slug' => 'tto-faaliyet-raporu',
                'name' => 'TTO Faaliyet Raporu Şablonu',
                'doc_type' => 'faaliyet_raporu',
                'description' => 'Dönemsel TTO performans ve faaliyet özet raporu.',
                'placeholders_json' => ['kurum_adi', 'tarih', 'belge_no', 'personel_adi'],
                'body_html' => '<h1>TTO Dönemsel Faaliyet Raporu</h1><p><strong>Kurum:</strong> {{kurum_adi}} · <strong>Tarih:</strong> {{tarih}} · <strong>Belge No:</strong> {{belge_no}}</p><h2>Eğitim, Destek, Girişimcilik, ÜSİ ve FSMH Özeti</h2><p>Dönem faaliyetleri bu alanda özetlenir.</p><p><strong>Hazırlayan:</strong> {{personel_adi}}</p>',
            ],
        ];

        foreach ($defaults as $tpl) {
            StudioTemplate::firstOrCreate(
                ['slug' => $tpl['slug']],
                array_merge($tpl, [
                    'is_system' => true,
                    'is_active' => true,
                    'page_settings_json' => ['size' => 'a4', 'orientation' => 'portrait', 'margin_mm' => 20, 'show_page_numbers' => true, 'font_family' => 'DejaVu Sans'],
                ])
            );
        }
    }

    /** Dinamik alan yer tutucularını değiştirir. */
    public static function applyPlaceholders(string $html, array $values): string
    {
        foreach ($values as $k => $v) {
            $html = str_replace('{{'.$k.'}}', e((string) $v), $html);
        }

        return $html;
    }
}
