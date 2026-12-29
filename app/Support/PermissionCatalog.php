<?php

namespace App\Support;

/**
 * Merkezi ve dinamik yetki kataloğu (modül + sekme + işlem bazlı).
 * Stok Yönetimi aktif yetki kataloğundan çıkarılmıştır; geçmiş veriler korunur.
 */
class PermissionCatalog
{
    /** @return array<string, array{label: string, permissions: array<string, string>, tabs?: array<string, array{label: string, actions: array<string, string>}>}> */
    public static function modules(): array
    {
        return [
            'egitim' => [
                'label' => 'Eğitim ve Farkındalık',
                'permissions' => [
                    'view' => 'Genel Görüntüleme',
                    'create' => 'Eğitim Oluşturma',
                    'update' => 'Eğitim Düzenleme',
                    'delete' => 'Eğitim Silme',
                    'assign' => 'Eğitmen / Sorumlu Atama',
                    'approve' => 'Belge / Sertifika Onaylama',
                    'archive' => 'Arşivleme',
                    'export' => 'Rapor Dışa Aktarma',
                    'dashboard.view' => 'Sekme: Eğitim Dashboard',
                    'liste.view' => 'Sekme: Eğitim Listesi',
                    'katilimci.view' => 'Sekme: Katılımcılar (Görüntüle)',
                    'katilimci.create' => 'Sekme: Katılımcı Ekleme / Devam',
                    'belge.view' => 'Sekme: Eğitim Belgeleri (Görüntüle)',
                    'belge.upload' => 'Sekme: Eğitim Belgesi Yükleme',
                    'belge.download' => 'Sekme: Eğitim Belgesi İndirme',
                    'rapor.view' => 'Sekme: Eğitim Raporları',
                ],
            ],
            'destek' => [
                'label' => 'Destek Hizmetleri',
                'permissions' => [
                    'view' => 'Genel Görüntüleme',
                    'create' => 'Talep Oluşturma',
                    'update' => 'Talep Düzenleme',
                    'delete' => 'Talep Silme',
                    'assign' => 'Personel Atama',
                    'approve' => 'Değerlendirme / Onaylama',
                    'archive' => 'Arşivleme',
                    'export' => 'Rapor Dışa Aktarma',
                    'dashboard.view' => 'Sekme: Destek Dashboard',
                    'talep.view' => 'Sekme: Destek Talepleri',
                    'degerlendirme.update' => 'Sekme: Değerlendirme ve Sonuç',
                    'belge.view' => 'Sekme: Destek Belgeleri',
                    'belge.upload' => 'Sekme: Destek Belgesi Yükleme',
                    'belge.download' => 'Sekme: Destek Belgesi İndirme',
                    'rapor.view' => 'Sekme: Destek Raporları',
                ],
            ],
            'girisimcilik' => [
                'label' => 'Girişimcilik',
                'permissions' => [
                    'view' => 'Genel Görüntüleme',
                    'create' => 'Girişim / Başvuru Oluşturma',
                    'update' => 'Girişim Düzenleme',
                    'delete' => 'Girişim Silme',
                    'assign' => 'Mentor Atama',
                    'approve' => 'Girişim Değerlendirme / Onay',
                    'archive' => 'Arşivleme',
                    'export' => 'Rapor Dışa Aktarma',
                    'dashboard.view' => 'Sekme: Girişimcilik Dashboard',
                    'girisim.view' => 'Sekme: Girişimciler ve Projeler',
                    'mentorluk.view' => 'Sekme: Mentorluk (Görüntüle)',
                    'mentorluk.create' => 'Sekme: Mentorluk Kaydı Ekleme',
                    'belge.view' => 'Sekme: Girişim Belgeleri',
                    'belge.upload' => 'Sekme: Girişim Belgesi Yükleme',
                    'belge.download' => 'Sekme: Girişim Belgesi İndirme',
                    'rapor.view' => 'Sekme: Girişimcilik Raporları',
                ],
            ],
            'usi' => [
                'label' => 'Üniversite-Sanayi İş Birliği',
                'permissions' => [
                    'view' => 'Genel Görüntüleme',
                    'create' => 'İş Birliği / Firma Oluşturma',
                    'update' => 'İş Birliği Düzenleme',
                    'delete' => 'İş Birliği Silme',
                    'assign' => 'Akademisyen / Personel Eşleştirme',
                    'approve' => 'Protokol Onaylama',
                    'archive' => 'Arşivleme',
                    'export' => 'Rapor Dışa Aktarma',
                    'dashboard.view' => 'Sekme: ÜSİ Dashboard',
                    'firma.view' => 'Sekme: Firma Kayıtları',
                    'firma.create' => 'Sekme: Firma Ekleme / Düzenleme',
                    'toplanti.create' => 'Sekme: Görüşme / Toplantı Kaydı',
                    'belge.view' => 'Sekme: ÜSİ Belgeleri',
                    'belge.upload' => 'Sekme: ÜSİ Belgesi Yükleme',
                    'belge.download' => 'Sekme: ÜSİ Belgesi İndirme',
                    'rapor.view' => 'Sekme: ÜSİ Raporları',
                ],
            ],
            'fsmh' => [
                'label' => 'Fikrî ve Sınai Mülkiyet',
                'permissions' => [
                    'view' => 'Genel Görüntüleme',
                    'create' => 'Buluş / Başvuru Oluşturma',
                    'update' => 'Başvuru Düzenleme',
                    'delete' => 'Kayıt Silme',
                    'assign' => 'Sorumlu / Vekil Atama',
                    'approve' => 'Değerlendirme / Tescil Onayı',
                    'archive' => 'Arşivleme',
                    'export' => 'Rapor Dışa Aktarma',
                    'dashboard.view' => 'Sekme: FSMH Dashboard',
                    'bulus.view' => 'Sekme: Buluş ve Başvurular',
                    'lisans.update' => 'Sekme: Lisanslama ve Ticarileştirme',
                    'belge.view' => 'Sekme: FSMH Belgeleri',
                    'belge.upload' => 'Sekme: FSMH Belgesi Yükleme',
                    'belge.download' => 'Sekme: FSMH Belgesi İndirme',
                    'rapor.view' => 'Sekme: FSMH Raporları',
                ],
            ],
            'proje' => [
                'label' => 'Proje Yönetimi ve Başvurular',
                'permissions' => [
                    'view' => 'Görüntüleme',
                    'create' => 'Proje Oluşturma',
                    'update' => 'Proje Düzenleme',
                    'delete' => 'Proje Silme',
                    'belge.upload' => 'Proje Belgesi Yükleme',
                    'belge.download' => 'Proje Belgesi İndirme',
                    'rapor.view' => 'Proje Raporları',
                ],
            ],
            'correspondence' => [
                'label' => 'Kurumsal Yazışma Merkezi',
                'permissions' => [
                    'view' => 'Görüntüleme',
                    'create' => 'Oluşturma',
                    'update' => 'Düzenleme',
                    'delete' => 'Silme',
                    'assign' => 'Personele Atama',
                    'approve' => 'Onaylama / İmza Süreci',
                    'send' => 'E-posta ve Yazı Gönderme',
                    'archive' => 'Arşivleme',
                    'settings' => 'Yazışma ve Numaralandırma Ayarları',
                    'email_accounts' => 'E-posta Hesapları ve Entegrasyon',
                    'private.view' => 'Özel / Gizli Yazışmaları Görüntüleme',
                    'reports' => 'Yazışma Raporları',
                ],
            ],
            'demirbas' => ['label' => 'Demirbaş Yönetimi', 'permissions' => [
                'view' => 'Görüntüleme', 'create' => 'Oluşturma', 'update' => 'Düzenleme',
                'delete' => 'Silme', 'assign' => 'Zimmet / İade / Bakım',
            ]],
            'personel' => ['label' => 'Personel Yönetimi', 'permissions' => [
                'view' => 'Görüntüleme', 'create' => 'Oluşturma', 'update' => 'Düzenleme',
                'delete' => 'Silme', 'sensitive' => 'Hassas kişisel verilere erişim',
            ]],
            'stajyer' => ['label' => 'Stajyer Takibi', 'permissions' => [
                'view' => 'Görüntüleme', 'create' => 'Oluşturma', 'update' => 'Düzenleme',
                'delete' => 'Silme',
            ]],
            'veri' => ['label' => 'Veri Yönetimi', 'permissions' => [
                'view' => 'Görüntüleme', 'create' => 'Oluşturma', 'update' => 'Düzenleme',
                'delete' => 'Silme', 'import' => 'İçe aktarma', 'export' => 'Dışa aktarma',
                'manage' => 'Kategori ve alan tanımlama',
            ]],
            'dosya' => ['label' => 'Dosya ve Belge Yönetimi', 'permissions' => [
                'view' => 'Görüntüleme', 'upload' => 'Yükleme', 'download' => 'İndirme',
                'update' => 'Düzenleme / Arşivleme', 'delete' => 'Silme',
                'approve' => 'Dosya Onaylama / Reddetme',
                'self_approve' => 'Kendi Yüklediği Dosyayı Onaylama (Özel İstisna)',
            ]],
            'aktarim' => ['label' => 'Akıllı Excel ve Veri Aktarımı', 'permissions' => [
                'view' => 'Aktarım Geçmişi ve Önizleme',
                'upload' => 'Excel / Belge Yükleme ve Analiz',
                'execute' => 'Onaylama ve Veritabanına Aktarma',
                'rollback' => 'Kontrollü Geri Alma',
                'templates' => 'Eşleştirme Şablonu Yönetimi',
            ]],
            'document-studio' => ['label' => 'Belge Stüdyosu', 'permissions' => [
                'view' => 'Belgeleri ve Şablonları Görüntüleme',
                'create' => 'Yeni Belge ve Şablon Oluşturma',
                'edit' => 'Belge ve Şablon Düzenleme',
                'delete' => 'Belge Silme',
                'approve' => 'Belge Onaylama / Reddetme',
                'export' => 'PDF / DOCX / XLSX / HTML Dışa Aktarma',
            ]],
            'calculator' => ['label' => 'Hesaplama Merkezi', 'permissions' => [
                'view' => 'Hesaplama Merkezini Görüntüleme',
                'use' => 'Hesaplama Yapma ve Kaydetme',
                'history' => 'Geçmişi Görüntüleme ve Dışa Aktarma',
            ]],
            'audit' => ['label' => 'Sistem Denetimi ve Kullanıcı Aktiviteleri', 'permissions' => [
                'view' => 'Denetim Merkezi ve Oturumları Görüntüleme',
                'view-all' => 'Tüm Kullanıcıların Detaylı Aktivitelerini İzleme',
                'export' => 'Denetim Kayıtlarını Excel / PDF Dışa Aktarma',
                'security-events' => 'Güvenlik Olaylarını ve Bütünlüğü Denetleme',
            ]],
            'dashboard' => ['label' => 'Dashboard ve Analitik', 'permissions' => [
                'view' => 'Dashboard Görüntüleme',
                'details' => 'Kart ve Grafik Detaylarına Erişim',
                'analytics' => 'Analitik Özetleri Görüntüleme',
            ]],
            'asistan' => ['label' => 'Akıllı Yönetici Asistanı & Kurumsal Hafıza', 'permissions' => [
                'view' => 'Asistan ve Kurumsal Hafıza Kullanımı',
                'execute' => 'Onaylı İşlem Taslağı Yürütme',
            ]],
            'karar' => ['label' => 'Yönetici Karar Merkezi', 'permissions' => [
                'view' => 'Karar Merkezi ve Risk Uyarılarını Görüntüleme',
                'manage' => 'Erken Uyarıları Yönetme ve Kapatma',
            ]],
            'is_akisi' => ['label' => 'İş Akışı ve Onay Otomasyonu', 'permissions' => [
                'view' => 'İş Akışlarını Görüntüleme',
                'manage' => 'İş Akışı Tasarlama ve Yönetme',
                'approve' => 'İş Akışı Adımlarını Onaylama / Reddetme',
            ]],
            'takvim' => ['label' => 'Kurumsal Takvim ve Rezervasyon', 'permissions' => [
                'view' => 'Takvim ve Rezervasyonları Görüntüleme',
                'create' => 'Etkinlik ve Rezervasyon Talebi Oluşturma',
                'approve' => 'Rezervasyon Onaylama / Reddetme',
            ]],
            'finans' => ['label' => 'Finans ve Bütçe Yönetimi', 'permissions' => [
                'view' => 'Bütçe ve Gelir/Gider Görüntüleme',
                'create' => 'Bütçe ve İşlem Kaydı Oluşturma',
                'approve' => 'Bütçe ve Harcama Onaylama / Ters Kayıt',
            ]],
            'ik' => ['label' => 'İnsan Kaynakları (İzin ve Görevlendirme)', 'permissions' => [
                'view' => 'İzin ve Görevlendirmeleri Görüntüleme',
                'create' => 'İzin / Görevlendirme Talebi Oluşturma',
                'approve' => 'İzin / Görevlendirme Onaylama',
            ]],
            'eimza' => ['label' => 'E-İmza ve Resmî Entegrasyonlar', 'permissions' => [
                'view' => 'İmza Taleplerini ve Entegrasyon Durumunu Görüntüleme',
                'create' => 'İmza Talebi Oluşturma',
            ]],
            'yedekleme' => ['label' => 'Yedekleme ve Felaket Kurtarma', 'permissions' => [
                'view' => 'Yedek Geçmişini Görüntüleme',
                'manage' => 'Yedek Alma ve Doğrulama',
            ]],
            'rapor' => ['label' => 'Raporlar', 'permissions' => [
                'view' => 'Görüntüleme', 'export' => 'Dışa aktarma (PDF/Excel/CSV)',
            ]],
            'log' => ['label' => 'İşlem Geçmişi', 'permissions' => [
                'view' => 'Görüntüleme',
            ]],
            'kullanici' => ['label' => 'Kullanıcı Yönetimi', 'permissions' => [
                'view' => 'Görüntüleme', 'create' => 'Oluşturma', 'update' => 'Düzenleme', 'delete' => 'Silme',
            ]],
            'rol' => ['label' => 'Rol ve Yetkiler', 'permissions' => [
                'view' => 'Görüntüleme', 'manage' => 'Rol Yönetme',
            ]],
            'yetki' => ['label' => 'Gelişmiş Yetkilendirme Paneli', 'permissions' => [
                'manage' => 'Kullanıcı ve Sekme Bazlı Yetki Verme',
            ]],
            'ayar' => ['label' => 'Sistem Ayarları', 'permissions' => [
                'view' => 'Görüntüleme', 'manage' => 'Yönetme',
            ]],
        ];
    }

    /** @return array<int, string> */
    public static function keys(): array
    {
        $keys = [];
        foreach (self::modules() as $module => $def) {
            foreach (array_keys($def['permissions']) as $action) {
                $keys[] = "$module.$action";
            }
        }

        return $keys;
    }

    /** @return array<int, string> */
    public static function viewOnlyKeys(): array
    {
        return collect(self::keys())
            ->filter(fn (string $k) => str_ends_with($k, '.view'))
            ->values()
            ->all();
    }
}
