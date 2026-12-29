<?php

namespace App\Services\Import;

use App\Models\Asset;
use App\Models\DataRecord;
use App\Models\DocumentRegister;
use App\Models\Intern;
use App\Models\OfficialCorrespondence;
use App\Models\Personnel;
use App\Models\TtoCollaboration;
use App\Models\TtoIpRecord;
use App\Models\TtoProject;
use App\Models\TtoSupportRequest;
use App\Models\TtoTraining;
use App\Models\TtoVenture;

/**
 * 12 TTO modülü için merkezi alan şemaları, Türkçe/İngilizce anlamsal sözlükler,
 * modül sınıflandırma ve güven seviyeli otomatik sütun eşleştirme motoru.
 */
class ModuleImportRegistry
{
    /** @return array<string, array<string, mixed>> */
    public static function modules(): array
    {
        return [
            'demirbas' => [
                'label' => 'Demirbaş Yönetimi',
                'model' => Asset::class,
                'create_permission' => 'demirbas.create',
                'update_permission' => 'demirbas.update',
                'unique_keys' => ['asset_no', 'serial_number'],
                'fields' => [
                    'name' => ['label' => 'Demirbaş / Ürün Adı', 'required' => true, 'type' => 'text', 'synonyms' => ['demirbas adi', 'urun adi', 'asset name', 'malzeme adi', 'cihaz adi', 'ekipman', 'ad', 'name']],
                    'asset_no' => ['label' => 'Demirbaş Kodu', 'required' => false, 'type' => 'text', 'synonyms' => ['demirbas kodu', 'demirbas no', 'asset code', 'asset no', 'envanter no', 'kod', 'code']],
                    'category' => ['label' => 'Kategori', 'required' => false, 'type' => 'text', 'synonyms' => ['kategori', 'category', 'tur', 'grup', 'sinif']],
                    'brand' => ['label' => 'Marka', 'required' => false, 'type' => 'text', 'synonyms' => ['marka', 'brand', 'uretici']],
                    'model' => ['label' => 'Model', 'required' => false, 'type' => 'text', 'synonyms' => ['model']],
                    'serial_number' => ['label' => 'Seri Numarası', 'required' => false, 'type' => 'text', 'synonyms' => ['seri no', 'seri numarasi', 'serial number', 'serial no', 'sn']],
                    'supplier' => ['label' => 'Satıcı / Tedarikçi', 'required' => false, 'type' => 'text', 'synonyms' => ['satici tedarikci', 'satici', 'tedarikci', 'supplier', 'vendor']],
                    'unit' => ['label' => 'Birim / Departman', 'required' => false, 'type' => 'text', 'synonyms' => ['bulundugu birim', 'sorumlu birim', 'birim', 'departman', 'unit', 'department']],
                    'location' => ['label' => 'Konum / Oda', 'required' => false, 'type' => 'text', 'synonyms' => ['konum', 'lokasyon', 'location', 'oda', 'ofis', 'yer']],
                    'responsible_person' => ['label' => 'Sorumlu Personel', 'required' => false, 'type' => 'text', 'synonyms' => ['sorumlu personel', 'sorumlu', 'zimmetli', 'responsible person', 'personel']],
                    'purchase_date' => ['label' => 'Edinim / Alım Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['edinim tarihi', 'satin alma tarihi', 'alim tarihi', 'acquisition date', 'purchase date']],
                    'quantity' => ['label' => 'Adet', 'required' => false, 'type' => 'number', 'synonyms' => ['adet', 'miktar', 'quantity', 'sayi']],
                    'unit_price' => ['label' => 'Birim Fiyat', 'required' => false, 'type' => 'money', 'synonyms' => ['birim deger tl', 'birim deger', 'birim fiyat', 'unit price']],
                    'price' => ['label' => 'Toplam Değer / Tutar', 'required' => false, 'type' => 'money', 'synonyms' => ['toplam deger tl', 'toplam deger', 'tutar', 'fiyat', 'satin alma degeri', 'purchase value', 'price', 'deger', 'bedel']],
                    'has_warranty' => ['label' => 'Garanti Var mı?', 'required' => false, 'type' => 'boolean', 'synonyms' => ['garanti var mi', 'garantili mi', 'has warranty']],
                    'warranty_start_date' => ['label' => 'Garanti Başlangıç Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['garanti baslangic', 'garanti baslangic tarihi', 'warranty start']],
                    'warranty_end_date' => ['label' => 'Garanti Bitiş Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['garanti bitis', 'garanti bitis tarihi', 'warranty end', 'garanti tarihi']],
                    'warranty_months' => ['label' => 'Garanti Süresi (Ay)', 'required' => false, 'type' => 'number', 'synonyms' => ['garanti suresi', 'garanti ay', 'warranty months']],
                    'warranty_status' => ['label' => 'Garanti Durumu', 'required' => false, 'type' => 'text', 'synonyms' => ['garanti durumu', 'warranty status']],
                    'invoice_no' => ['label' => 'Fatura No', 'required' => false, 'type' => 'text', 'synonyms' => ['fatura no', 'fatura', 'invoice no']],
                    'status' => ['label' => 'Demirbaş Durumu', 'required' => false, 'type' => 'enum', 'allowed' => ['aktif', 'zimmetli', 'bakimda', 'ariza', 'hurda'], 'synonyms' => ['durum', 'demirbas durumu', 'status']],
                    'notes' => ['label' => 'Açıklama / Not', 'required' => false, 'type' => 'text', 'synonyms' => ['aciklama', 'not', 'notes', 'description']],
                ],
            ],
            'egitim' => [
                'label' => 'Eğitim ve Farkındalık',
                'model' => TtoTraining::class,
                'create_permission' => 'egitim.create',
                'update_permission' => 'egitim.update',
                'unique_keys' => ['code'],
                'supports_participants' => true,
                'fields' => [
                    'title' => ['label' => 'Eğitim Adı / Başlığı', 'required' => true, 'type' => 'text', 'synonyms' => ['egitim adi', 'egitim basligi', 'baslik', 'title', 'program adi', 'seminer']],
                    'code' => ['label' => 'Eğitim Kodu', 'required' => false, 'type' => 'text', 'synonyms' => ['egitim kodu', 'kod', 'code']],
                    'category_label' => ['label' => 'Eğitim Kategorisi', 'required' => false, 'type' => 'text', 'synonyms' => ['egitim kategorisi', 'kategori', 'category']],
                    'type' => ['label' => 'Eğitim Türü', 'required' => false, 'type' => 'enum', 'allowed' => ['egitim_programi', 'seminer', 'konferans', 'workshop'], 'synonyms' => ['egitim turu', 'tur', 'type']],
                    'trainer_name' => ['label' => 'Eğitmen / Konuşmacı', 'required' => false, 'type' => 'text', 'synonyms' => ['egitmen', 'konusmaci', 'trainer', 'speaker']],
                    'start_date' => ['label' => 'Başlangıç Tarihi', 'required' => true, 'type' => 'date', 'synonyms' => ['egitim baslangic tarihi', 'baslangic tarihi', 'egitim tarihi', 'tarih', 'start date']],
                    'start_time' => ['label' => 'Başlangıç Saati', 'required' => false, 'type' => 'text', 'synonyms' => ['baslangic saati', 'start time', 'saat']],
                    'end_date' => ['label' => 'Bitiş Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['bitis tarihi', 'end date']],
                    'end_time' => ['label' => 'Bitiş Saati', 'required' => false, 'type' => 'text', 'synonyms' => ['bitis saati', 'end time']],
                    'location' => ['label' => 'Eğitim Yeri / Salon', 'required' => false, 'type' => 'text', 'synonyms' => ['egitim yeri', 'yer', 'salon', 'konum', 'location']],
                    'capacity' => ['label' => 'Kontenjan', 'required' => false, 'type' => 'number', 'synonyms' => ['kontenjan', 'kapasite', 'capacity']],
                    'participant_name' => ['label' => 'Katılımcı Adı Soyadı', 'required' => false, 'type' => 'text', 'synonyms' => ['katilimci adi soyadi', 'katilimci', 'ad soyad', 'participant name']],
                    'participant_email' => ['label' => 'Katılımcı E-Posta', 'required' => false, 'type' => 'email', 'synonyms' => ['e posta', 'eposta', 'email', 'katilimci eposta', 'mail']],
                    'participant_phone' => ['label' => 'Katılımcı Telefon', 'required' => false, 'type' => 'text', 'synonyms' => ['telefon', 'phone', 'gsm']],
                    'participant_unit' => ['label' => 'Katılımcı Birim / Kurum', 'required' => false, 'type' => 'text', 'synonyms' => ['birim', 'kurum', 'bolum', 'unit', 'institution']],
                    'registration_status' => ['label' => 'Kayıt / Katılım Durumu', 'required' => false, 'type' => 'text', 'synonyms' => ['katilim durumu', 'kayit durumu', 'registration status']],
                    'description' => ['label' => 'Açıklama', 'required' => false, 'type' => 'text', 'synonyms' => ['aciklama', 'egitim aciklamasi', 'description']],
                ],
            ],
            'proje' => [
                'label' => 'Proje Yönetimi ve Başvurular',
                'model' => TtoProject::class,
                'create_permission' => 'proje.create',
                'update_permission' => 'proje.update',
                'unique_keys' => ['project_no'],
                'fields' => [
                    'title' => ['label' => 'Proje Adı', 'required' => true, 'type' => 'text', 'synonyms' => ['proje adi', 'proje basligi', 'project title', 'project name', 'baslik', 'title']],
                    'project_no' => ['label' => 'Proje Numarası', 'required' => false, 'type' => 'text', 'synonyms' => ['proje numarasi', 'proje no', 'proje kodu', 'project no', 'code']],
                    'project_type' => ['label' => 'Proje Türü', 'required' => false, 'type' => 'text', 'synonyms' => ['proje turu', 'project type', 'tur']],
                    'program_name' => ['label' => 'Proje Programı', 'required' => false, 'type' => 'text', 'synonyms' => ['proje programi', 'program', 'fon programi', 'destek programi']],
                    'applicant_name' => ['label' => 'Başvuru Sahibi', 'required' => false, 'type' => 'text', 'synonyms' => ['basvuru sahibi', 'applicant']],
                    'coordinator_name' => ['label' => 'Proje Yürütücüsü', 'required' => false, 'type' => 'text', 'synonyms' => ['proje yurutucusu', 'yurutucu', 'coordinator', 'pi']],
                    'institution' => ['label' => 'İlgili Kurum', 'required' => false, 'type' => 'text', 'synonyms' => ['ilgili kurum', 'kurum', 'universite', 'institution']],
                    'partners' => ['label' => 'Ortak Kuruluşlar', 'required' => false, 'type' => 'text', 'synonyms' => ['ortak kuruluslar', 'ortaklar', 'partners']],
                    'objective' => ['label' => 'Proje Amacı', 'required' => false, 'type' => 'text', 'synonyms' => ['proje amaci', 'amac', 'objective']],
                    'summary' => ['label' => 'Proje Özeti', 'required' => false, 'type' => 'text', 'synonyms' => ['proje ozeti', 'ozet', 'belge ozeti', 'summary', 'abstract']],
                    'start_date' => ['label' => 'Başlangıç Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['baslangic tarihi', 'start date']],
                    'end_date' => ['label' => 'Bitiş Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['bitis tarihi', 'end date']],
                    'duration_months' => ['label' => 'Proje Süresi (Ay)', 'required' => false, 'type' => 'number', 'synonyms' => ['proje suresi', 'sure', 'duration']],
                    'total_budget' => ['label' => 'Toplam Bütçe', 'required' => false, 'type' => 'money', 'synonyms' => ['toplam butce', 'butce', 'budget', 'total budget']],
                    'grant_amount' => ['label' => 'Destek Miktarı', 'required' => false, 'type' => 'money', 'synonyms' => ['destek miktari', 'hibe', 'grant']],
                    'co_financing' => ['label' => 'Eş Finansman', 'required' => false, 'type' => 'money', 'synonyms' => ['es finansman', 'co financing']],
                    'expected_outputs' => ['label' => 'Çıktılar', 'required' => false, 'type' => 'text', 'synonyms' => ['ciktilar', 'outputs', 'is paketleri']],
                    'expected_results' => ['label' => 'Beklenen Sonuçlar', 'required' => false, 'type' => 'text', 'synonyms' => ['beklenen sonuclar', 'sonuclar', 'results']],
                    'status' => ['label' => 'Proje Durumu', 'required' => false, 'type' => 'enum', 'allowed' => ['taslak', 'basvuru', 'degerlendirmede', 'desteklendi', 'devam_ediyor', 'tamamlandi', 'reddedildi', 'iptal'], 'synonyms' => ['proje durumu', 'durum', 'status']],
                ],
            ],
            'destek' => [
                'label' => 'Destek Hizmetleri',
                'model' => TtoSupportRequest::class,
                'create_permission' => 'destek.create',
                'update_permission' => 'destek.update',
                'unique_keys' => ['request_no'],
                'fields' => [
                    'title' => ['label' => 'Talep Başlığı', 'required' => true, 'type' => 'text', 'synonyms' => ['talep basligi', 'baslik', 'konu', 'title', 'destek konusu']],
                    'request_no' => ['label' => 'Talep No', 'required' => false, 'type' => 'text', 'synonyms' => ['talep no', 'basvuru no', 'request no', 'kod']],
                    'requester_name' => ['label' => 'Başvuran Adı', 'required' => true, 'type' => 'text', 'synonyms' => ['basvuran', 'talep eden', 'requester', 'akademisyen', 'ad soyad']],
                    'requester_email' => ['label' => 'Başvuran E-Posta', 'required' => false, 'type' => 'email', 'synonyms' => ['eposta', 'e posta', 'email', 'mail']],
                    'requester_type' => ['label' => 'Başvuran Türü', 'required' => false, 'type' => 'enum', 'allowed' => ['akademisyen', 'firma', 'girisimci'], 'synonyms' => ['basvuran turu', 'requester type']],
                    'category' => ['label' => 'Destek Kategorisi', 'required' => false, 'type' => 'enum', 'allowed' => ['proje_hazirlama', 'fon_hibe', 'akademik_danismanlik', 'teknik_destek'], 'synonyms' => ['destek turu', 'kategori', 'category']],
                    'priority' => ['label' => 'Öncelik', 'required' => false, 'type' => 'enum', 'allowed' => ['dusuk', 'normal', 'yuksek', 'acil'], 'synonyms' => ['oncelik', 'priority']],
                    'status' => ['label' => 'Durum', 'required' => false, 'type' => 'enum', 'allowed' => ['basvuru_alindi', 'inceleniyor', 'atandi', 'islemde', 'degerlendirildi', 'tamamlandi', 'reddedildi'], 'synonyms' => ['durum', 'status']],
                    'due_date' => ['label' => 'Hedef Tarih', 'required' => false, 'type' => 'date', 'synonyms' => ['hedef tarih', 'son tarih', 'due date', 'tarih']],
                    'description' => ['label' => 'Açıklama', 'required' => false, 'type' => 'text', 'synonyms' => ['aciklama', 'description', 'detay']],
                ],
            ],
            'girisimcilik' => [
                'label' => 'Girişimcilik',
                'model' => TtoVenture::class,
                'create_permission' => 'girisimcilik.create',
                'update_permission' => 'girisimcilik.update',
                'unique_keys' => ['code'],
                'fields' => [
                    'name' => ['label' => 'Girişim / Proje Adı', 'required' => true, 'type' => 'text', 'synonyms' => ['girisim adi', 'startup', 'venture', 'girisim']],
                    'code' => ['label' => 'Girişim Kodu', 'required' => false, 'type' => 'text', 'synonyms' => ['girisim kodu', 'kod', 'code']],
                    'founder_name' => ['label' => 'Kurucu / Girişimci', 'required' => true, 'type' => 'text', 'synonyms' => ['kurucu', 'girisimci', 'founder', 'ekip lideri']],
                    'founder_email' => ['label' => 'Kurucu E-Posta', 'required' => false, 'type' => 'email', 'synonyms' => ['eposta', 'email', 'mail']],
                    'founder_phone' => ['label' => 'Telefon', 'required' => false, 'type' => 'text', 'synonyms' => ['telefon', 'phone', 'gsm']],
                    'sector' => ['label' => 'Sektör', 'required' => false, 'type' => 'text', 'synonyms' => ['sektor', 'sector', 'alan']],
                    'stage' => ['label' => 'Aşama', 'required' => false, 'type' => 'enum', 'allowed' => ['basvuru', 'is_fikri', 'is_plani', 'on_kulucka', 'kulucka', 'yatirim_sureci', 'mezun', 'reddedildi'], 'synonyms' => ['asama', 'stage', 'kulucka', 'durum']],
                    'applied_at' => ['label' => 'Başvuru Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['basvuru tarihi', 'tarih', 'applied at']],
                    'evaluation_score' => ['label' => 'Değerlendirme Puanı', 'required' => false, 'type' => 'number', 'synonyms' => ['puan', 'skor', 'score']],
                    'business_idea' => ['label' => 'İş Fikri', 'required' => false, 'type' => 'text', 'synonyms' => ['is fikri', 'business idea', 'aciklama']],
                ],
            ],
            'usi' => [
                'label' => 'Üniversite-Sanayi İş Birliği',
                'model' => TtoCollaboration::class,
                'create_permission' => 'usi.create',
                'update_permission' => 'usi.update',
                'unique_keys' => ['code'],
                'fields' => [
                    'title' => ['label' => 'İş Birliği Başlığı', 'required' => true, 'type' => 'text', 'synonyms' => ['is birligi', 'is birligi basligi', 'ortak proje']],
                    'code' => ['label' => 'Kod', 'required' => false, 'type' => 'text', 'synonyms' => ['kod', 'code', 'protokol no']],
                    'organization_name' => ['label' => 'Firma Adı', 'required' => true, 'type' => 'text', 'synonyms' => ['firma', 'firma adi', 'sirket', 'company', 'organization']],
                    'type' => ['label' => 'İş Birliği Türü', 'required' => false, 'type' => 'enum', 'allowed' => ['is_birligi_talebi', 'eslestirme', 'sanayi_problemi', 'ortak_proje', 'danismanlik_arge', 'protokol'], 'synonyms' => ['is birligi turu', 'tur', 'type']],
                    'academic_name' => ['label' => 'Akademisyen', 'required' => false, 'type' => 'text', 'synonyms' => ['akademisyen', 'ogretim uyesi', 'academic']],
                    'academic_department' => ['label' => 'Bölüm / Fakülte', 'required' => false, 'type' => 'text', 'synonyms' => ['bolum', 'fakulte', 'department']],
                    'start_date' => ['label' => 'Başlangıç Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['baslangic tarihi', 'start date']],
                    'end_date' => ['label' => 'Bitiş Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['bitis tarihi', 'end date']],
                    'budget' => ['label' => 'Bütçe', 'required' => false, 'type' => 'money', 'synonyms' => ['butce', 'budget']],
                    'status' => ['label' => 'Durum', 'required' => false, 'type' => 'enum', 'allowed' => ['talep', 'eslestirme', 'gorusme', 'protokol', 'aktif_proje', 'tamamlandi', 'iptal'], 'synonyms' => ['durum', 'status']],
                    'description' => ['label' => 'Açıklama', 'required' => false, 'type' => 'text', 'synonyms' => ['aciklama', 'sanayi problemi', 'description']],
                ],
            ],
            'fsmh' => [
                'label' => 'Fikrî ve Sınai Mülkiyet',
                'model' => TtoIpRecord::class,
                'create_permission' => 'fsmh.create',
                'update_permission' => 'fsmh.update',
                'unique_keys' => ['record_no', 'application_no'],
                'fields' => [
                    'title' => ['label' => 'Buluş / Başvuru Başlığı', 'required' => true, 'type' => 'text', 'synonyms' => ['bulus adi', 'patent adi', 'bulus', 'patent']],
                    'record_no' => ['label' => 'Kayıt No', 'required' => false, 'type' => 'text', 'synonyms' => ['kayit no', 'fsmh no', 'kod']],
                    'ip_type' => ['label' => 'FSMH Türü', 'required' => false, 'type' => 'enum', 'allowed' => ['bulus_bildirimi', 'patent', 'faydali_model', 'marka', 'tasarim'], 'synonyms' => ['fsmh turu', 'patent turu', 'ip type']],
                    'inventors' => ['label' => 'Buluşçular', 'required' => true, 'type' => 'text', 'synonyms' => ['buluscu', 'buluscular', 'inventors']],
                    'application_no' => ['label' => 'Resmî Başvuru No', 'required' => false, 'type' => 'text', 'synonyms' => ['basvuru no', 'patent no', 'application no', 'tescil no']],
                    'application_date' => ['label' => 'Başvuru Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['basvuru tarihi', 'application date']],
                    'deadline_date' => ['label' => 'Son Tarih', 'required' => false, 'type' => 'date', 'synonyms' => ['son tarih', 'ruchan tarihi', 'deadline']],
                    'attorney_name' => ['label' => 'Vekil', 'required' => false, 'type' => 'text', 'synonyms' => ['vekil', 'patent vekili', 'attorney']],
                    'registry_office' => ['label' => 'Kurum (TÜRKPATENT/EPO)', 'required' => false, 'type' => 'text', 'synonyms' => ['turkpatent', 'registry', 'ofis']],
                    'status' => ['label' => 'Durum', 'required' => false, 'type' => 'enum', 'allowed' => ['bildirim_alindi', 'degerlendiriliyor', 'basvuru_yapildi', 'incelemede', 'tescil_edildi', 'lisanslandi', 'ticarilestirildi', 'reddedildi', 'iptal'], 'synonyms' => ['durum', 'status']],
                ],
            ],
            'personel' => [
                'label' => 'Personel Yönetimi',
                'model' => Personnel::class,
                'create_permission' => 'personel.create',
                'update_permission' => 'personel.update',
                'unique_keys' => ['email'],
                'fields' => [
                    'first_name' => ['label' => 'Ad', 'required' => true, 'type' => 'text', 'synonyms' => ['ad', 'adi', 'first name', 'isim']],
                    'last_name' => ['label' => 'Soyad', 'required' => true, 'type' => 'text', 'synonyms' => ['soyad', 'soyadi', 'last name']],
                    'email' => ['label' => 'E-Posta', 'required' => false, 'type' => 'email', 'synonyms' => ['eposta', 'e posta', 'email']],
                    'phone' => ['label' => 'Telefon', 'required' => false, 'type' => 'text', 'synonyms' => ['telefon', 'phone', 'gsm']],
                    'department' => ['label' => 'Departman / Birim', 'required' => false, 'type' => 'text', 'synonyms' => ['departman', 'birim', 'department']],
                    'title' => ['label' => 'Unvan', 'required' => false, 'type' => 'text', 'synonyms' => ['unvan', 'title']],
                    'duty' => ['label' => 'Görev', 'required' => false, 'type' => 'text', 'synonyms' => ['gorev', 'duty']],
                    'start_date' => ['label' => 'İşe Başlama Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['ise baslama', 'baslangic tarihi']],
                    'status' => ['label' => 'Durum', 'required' => false, 'type' => 'enum', 'allowed' => ['aktif', 'izinli', 'pasif', 'ayrildi'], 'synonyms' => ['durum', 'status']],
                ],
            ],
            'stajyer' => [
                'label' => 'Stajyer Takibi',
                'model' => Intern::class,
                'create_permission' => 'stajyer.create',
                'update_permission' => 'stajyer.update',
                'unique_keys' => ['email'],
                'fields' => [
                    'full_name' => ['label' => 'Stajyer Adı Soyadı', 'required' => true, 'type' => 'text', 'synonyms' => ['stajyer adi', 'ad soyad', 'full name']],
                    'university' => ['label' => 'Üniversite', 'required' => true, 'type' => 'text', 'synonyms' => ['universite', 'university']],
                    'department' => ['label' => 'Bölüm', 'required' => true, 'type' => 'text', 'synonyms' => ['bolum', 'department']],
                    'email' => ['label' => 'E-Posta', 'required' => false, 'type' => 'email', 'synonyms' => ['eposta', 'email']],
                    'phone' => ['label' => 'Telefon', 'required' => false, 'type' => 'text', 'synonyms' => ['telefon', 'phone']],
                    'start_date' => ['label' => 'Staj Başlangıç', 'required' => true, 'type' => 'date', 'synonyms' => ['staj baslangic', 'baslangic tarihi']],
                    'end_date' => ['label' => 'Staj Bitiş', 'required' => true, 'type' => 'date', 'synonyms' => ['staj bitis', 'bitis tarihi']],
                    'status' => ['label' => 'Durum', 'required' => false, 'type' => 'enum', 'allowed' => ['basvuru_alindi', 'degerlendiriliyor', 'kabul_edildi', 'reddedildi', 'staj_basladi', 'devam_ediyor', 'tamamlandi', 'ayrildi'], 'synonyms' => ['durum', 'status']],
                ],
            ],
            'yazisma' => [
                'label' => 'Kurumsal Yazışma Merkezi',
                'model' => OfficialCorrespondence::class,
                'create_permission' => 'correspondence.create',
                'update_permission' => 'correspondence.update',
                'unique_keys' => ['tracking_no'],
                'fields' => [
                    'tracking_no' => ['label' => 'Takip No', 'required' => false, 'type' => 'text', 'synonyms' => ['takip no', 'yazi no', 'tracking no']],
                    'institution' => ['label' => 'Kurum', 'required' => true, 'type' => 'text', 'synonyms' => ['kurum', 'institution', 'muhatap']],
                    'subject' => ['label' => 'Konu', 'required' => true, 'type' => 'text', 'synonyms' => ['konu', 'subject']],
                    'letter_date' => ['label' => 'Yazı Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['yazi tarihi', 'tarih']],
                    'due_date' => ['label' => 'Son Cevap Tarihi', 'required' => false, 'type' => 'date', 'synonyms' => ['son tarih', 'son cevap tarihi']],
                    'direction' => ['label' => 'Yön (expected/outgoing)', 'required' => false, 'type' => 'enum', 'allowed' => ['expected', 'outgoing'], 'synonyms' => ['yon', 'direction']],
                ],
            ],
            'evrak' => [
                'label' => 'Evrak Kayıt Defteri',
                'model' => DocumentRegister::class,
                'create_permission' => 'correspondence.create',
                'update_permission' => 'correspondence.update',
                'unique_keys' => ['register_no'],
                'fields' => [
                    'register_no' => ['label' => 'Evrak No', 'required' => false, 'type' => 'text', 'synonyms' => ['evrak no', 'kayit no', 'register no']],
                    'document_date' => ['label' => 'Evrak Tarihi', 'required' => true, 'type' => 'date', 'synonyms' => ['evrak tarihi', 'tarih']],
                    'institution' => ['label' => 'Kurum', 'required' => true, 'type' => 'text', 'synonyms' => ['kurum', 'gonderen kurum', 'alici kurum']],
                    'subject' => ['label' => 'Konu', 'required' => true, 'type' => 'text', 'synonyms' => ['konu', 'subject']],
                    'direction' => ['label' => 'Yön (incoming/outgoing)', 'required' => false, 'type' => 'enum', 'allowed' => ['incoming', 'outgoing'], 'synonyms' => ['yon', 'direction']],
                ],
            ],
            'veri' => [
                'label' => 'Kurumsal Veri Yönetimi',
                'model' => DataRecord::class,
                'create_permission' => 'veri.create',
                'update_permission' => 'veri.update',
                'unique_keys' => [],
                'fields' => [
                    'title' => ['label' => 'Kayıt Başlığı', 'required' => true, 'type' => 'text', 'synonyms' => ['baslik', 'title', 'kayit adi']],
                    'category_name' => ['label' => 'Veri Kategorisi', 'required' => false, 'type' => 'text', 'synonyms' => ['kategori', 'veri kategorisi']],
                ],
            ],
        ];
    }

    public static function normalize(string $text): string
    {
        $map = ['ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'İ' => 'i', 'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u', 'â' => 'a', 'Â' => 'a', 'î' => 'i', 'Î' => 'i', 'û' => 'u', 'Û' => 'u'];
        $s = strtr($text, $map);
        $s = mb_strtolower($s);
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s) ?? '';

        return trim($s);
    }

    /** @return array<string, bool> */
    public static function allNormalizedSynonyms(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $set = [];
        foreach (self::modules() as $def) {
            foreach ($def['fields'] as $fk => $fDef) {
                $set[self::normalize($fk)] = true;
                $set[self::normalize($fDef['label'])] = true;
                foreach ($fDef['synonyms'] ?? [] as $syn) {
                    $set[self::normalize($syn)] = true;
                }
            }
        }

        return $cache = $set;
    }

    /**
     * Başlıklara ve içerik ipuçlarına göre birincil hedef modülü ve ilişkili ikincil modülleri tespit eder.
     *
     * @return array{module: ?string, confidence: int, scores: array<string, int>, related_modules: array<int, string>}
     */
    public static function detectModule(array $headers, ?string $previewText = null): array
    {
        if (empty($headers) && empty($previewText)) {
            return ['module' => null, 'confidence' => 0, 'scores' => [], 'related_modules' => []];
        }

        $scores = [];
        foreach (self::modules() as $modKey => $def) {
            $mapped = self::autoMapHeaders($modKey, $headers);
            $matchedCount = 0;
            $strongScore = 0;
            foreach ($mapped['confidence'] as $field => $conf) {
                if ($conf >= 65) {
                    $matchedCount++;
                    $strongScore += $conf;
                    if (! empty($def['fields'][$field]['required'])) {
                        $strongScore += 40;
                    }
                }
            }
            $scores[$modKey] = $matchedCount > 0 ? (int) min(100, round($strongScore / max(1, count($headers) * 0.8))) : 0;
        }

        // Metin belgesi ise (DOCX/PDF/PPTX) içerik anahtar kelimeleriyle güçlendir
        if ($previewText) {
            $normText = self::normalize($previewText);
            if (str_contains($normText, 'proje') && (str_contains($normText, 'butce') || str_contains($normText, 'yurutucu') || str_contains($normText, 'is paketi'))) {
                $scores['proje'] = max($scores['proje'] ?? 0, 82);
            }
            if (str_contains($normText, 'garanti') && str_contains($normText, 'demirbas')) {
                $scores['demirbas'] = max($scores['demirbas'] ?? 0, 85);
            }
            if (str_contains($normText, 'katilimci') && str_contains($normText, 'egitim')) {
                $scores['egitim'] = max($scores['egitim'] ?? 0, 85);
            }
        }

        arsort($scores);
        $topKey = array_key_first($scores);
        $topScore = $topKey ? $scores[$topKey] : 0;

        $related = [];
        foreach ($scores as $mk => $sc) {
            if ($mk !== $topKey && $sc >= 45) {
                $related[] = $mk;
            }
        }

        return [
            'module' => $topScore >= 35 ? $topKey : null,
            'confidence' => $topScore,
            'scores' => $scores,
            'related_modules' => array_slice($related, 0, 3),
        ];
    }

    /**
     * @return array{mapping: array<string, ?string>, confidence: array<string, int>}
     */
    public static function autoMapHeaders(string $moduleKey, array $headers): array
    {
        $def = self::modules()[$moduleKey] ?? null;
        if (! $def) {
            return ['mapping' => [], 'confidence' => []];
        }

        $mapping = [];
        $confidence = [];
        $usedHeaders = [];

        foreach ($def['fields'] as $fieldKey => $fieldDef) {
            $bestHeader = null;
            $bestScore = 0;
            $synonyms = array_map([self::class, 'normalize'], array_merge([$fieldKey, $fieldDef['label']], $fieldDef['synonyms'] ?? []));

            foreach ($headers as $header) {
                if (isset($usedHeaders[$header])) {
                    continue;
                }
                $normH = self::normalize($header);
                if ($normH === '') {
                    continue;
                }
                $score = 0;
                if (in_array($normH, $synonyms, true)) {
                    $score = 98;
                } else {
                    foreach ($synonyms as $syn) {
                        if (strlen($syn) >= 4 && (str_contains($normH, $syn) || str_contains($syn, $normH))) {
                            $score = max($score, 76);
                        }
                    }
                }
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestHeader = $header;
                }
            }

            if ($bestHeader !== null && $bestScore >= 65) {
                $mapping[$fieldKey] = $bestHeader;
                $confidence[$fieldKey] = $bestScore;
                $usedHeaders[$bestHeader] = true;
            } else {
                $mapping[$fieldKey] = null;
                $confidence[$fieldKey] = 0;
            }
        }

        return ['mapping' => $mapping, 'confidence' => $confidence];
    }
}
