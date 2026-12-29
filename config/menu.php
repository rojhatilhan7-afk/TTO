<?php

/*
 * Sidebar menüsü (Shadcn Admin tasarım dili, tutarlı Bootstrap Icons).
 * Stok Yönetimi ve İş Takibi aktif sistemden kaldırılmıştır.
 */
return [
    'GENEL' => [
        ['label' => 'Dashboard', 'icon' => 'bi-grid-1x2', 'route' => 'dashboard', 'permission' => null, 'active' => ['dashboard']],
        ['label' => 'Yönetici Karar Merkezi', 'icon' => 'bi-speedometer2', 'route' => 'karar.index', 'permission' => 'karar.view', 'active' => ['karar.*']],
        ['label' => 'Akıllı Asistan & Hafıza', 'icon' => 'bi-stars', 'route' => 'asistan.index', 'permission' => 'asistan.view', 'active' => ['asistan.*']],
    ],
    'TTO FAALİYETLERİ' => [
        ['label' => 'Eğitim ve Farkındalık', 'icon' => 'bi-mortarboard', 'route' => 'egitim.dashboard', 'permission' => 'egitim.view', 'active' => ['egitim.*'],
            'children' => [
                ['label' => 'Eğitim Dashboard', 'route' => 'egitim.dashboard', 'permission' => 'egitim.dashboard.view', 'active' => ['egitim.dashboard']],
                ['label' => 'Eğitim Listesi', 'route' => 'egitim.index', 'permission' => 'egitim.liste.view', 'active' => ['egitim.index', 'egitim.show', 'egitim.edit']],
                ['label' => 'Eğitim Oluştur', 'route' => 'egitim.create', 'permission' => 'egitim.create', 'active' => ['egitim.create']],
                ['label' => 'Katılımcılar ve Sertifikalar', 'route' => 'egitim.katilimcilar', 'permission' => 'egitim.katilimci.view', 'active' => ['egitim.katilimcilar']],
                ['label' => 'Eğitim Takvimi', 'route' => 'egitim.takvim', 'permission' => 'egitim.liste.view', 'active' => ['egitim.takvim']],
            ]],
        ['label' => 'Destek Hizmetleri', 'icon' => 'bi-headset', 'route' => 'destek.dashboard', 'permission' => 'destek.view', 'active' => ['destek.*'],
            'children' => [
                ['label' => 'Destek Dashboard', 'route' => 'destek.dashboard', 'permission' => 'destek.dashboard.view', 'active' => ['destek.dashboard']],
                ['label' => 'Destek Talepleri', 'route' => 'destek.index', 'permission' => 'destek.talep.view', 'active' => ['destek.index', 'destek.show', 'destek.edit']],
                ['label' => 'Yeni Talep', 'route' => 'destek.create', 'permission' => 'destek.create', 'active' => ['destek.create']],
            ]],
        ['label' => 'Girişimcilik', 'icon' => 'bi-rocket-takeoff', 'route' => 'girisimcilik.dashboard', 'permission' => 'girisimcilik.view', 'active' => ['girisimcilik.*'],
            'children' => [
                ['label' => 'Girişimcilik Dashboard', 'route' => 'girisimcilik.dashboard', 'permission' => 'girisimcilik.dashboard.view', 'active' => ['girisimcilik.dashboard']],
                ['label' => 'Girişimler ve Projeler', 'route' => 'girisimcilik.index', 'permission' => 'girisimcilik.girisim.view', 'active' => ['girisimcilik.index', 'girisimcilik.show', 'girisimcilik.edit']],
                ['label' => 'Yeni Girişim / Başvuru', 'route' => 'girisimcilik.create', 'permission' => 'girisimcilik.create', 'active' => ['girisimcilik.create']],
                ['label' => 'Mentorluk Kayıtları', 'route' => 'girisimcilik.mentorluk', 'permission' => 'girisimcilik.mentorluk.view', 'active' => ['girisimcilik.mentorluk']],
            ]],
        ['label' => 'Üniversite-Sanayi İş Birliği', 'icon' => 'bi-buildings', 'route' => 'usi.dashboard', 'permission' => 'usi.view', 'active' => ['usi.*'],
            'children' => [
                ['label' => 'İş Birliği Dashboard', 'route' => 'usi.dashboard', 'permission' => 'usi.dashboard.view', 'active' => ['usi.dashboard']],
                ['label' => 'İş Birlikleri ve Projeler', 'route' => 'usi.index', 'permission' => 'usi.view', 'active' => ['usi.index', 'usi.show', 'usi.edit']],
                ['label' => 'Yeni İş Birliği', 'route' => 'usi.create', 'permission' => 'usi.create', 'active' => ['usi.create']],
                ['label' => 'Firma Kayıtları', 'route' => 'usi.firmalar.index', 'permission' => 'usi.firma.view', 'active' => ['usi.firmalar.*']],
            ]],
        ['label' => 'Fikrî ve Sınai Mülkiyet', 'icon' => 'bi-lightbulb', 'route' => 'fsmh.dashboard', 'permission' => 'fsmh.view', 'active' => ['fsmh.*'],
            'children' => [
                ['label' => 'FSMH Dashboard', 'route' => 'fsmh.dashboard', 'permission' => 'fsmh.dashboard.view', 'active' => ['fsmh.dashboard']],
                ['label' => 'Buluş ve Başvurular', 'route' => 'fsmh.index', 'permission' => 'fsmh.bulus.view', 'active' => ['fsmh.index', 'fsmh.show', 'fsmh.edit']],
                ['label' => 'Yeni Bildirim / Başvuru', 'route' => 'fsmh.create', 'permission' => 'fsmh.create', 'active' => ['fsmh.create']],
            ]],
        ['label' => 'Proje Yönetimi', 'icon' => 'bi-kanban', 'route' => 'proje.index', 'permission' => 'proje.view', 'active' => ['proje.*']],
    ],
    'YAZIŞMA VE İLETİŞİM' => [
        ['label' => 'Kurumsal Yazışma Merkezi', 'icon' => 'bi-envelope-paper', 'route' => 'yazisma.dashboard', 'permission' => 'correspondence.view', 'active' => ['yazisma.*'],
            'children' => [
                ['label' => 'Yazışma Dashboard', 'route' => 'yazisma.dashboard', 'active' => ['yazisma.dashboard']],
                ['label' => 'Gelen E-Postalar', 'route' => 'yazisma.eposta.gelen', 'active' => ['yazisma.eposta.gelen']],
                ['label' => 'Gönderilen E-Postalar', 'route' => 'yazisma.eposta.giden', 'active' => ['yazisma.eposta.giden', 'yazisma.eposta.create']],
                ['label' => 'Beklenen Resmî Yazılar', 'route' => 'yazisma.beklenen.index', 'active' => ['yazisma.beklenen.*']],
                ['label' => 'Gönderilen Resmî Yazılar', 'route' => 'yazisma.gonderilen.index', 'active' => ['yazisma.gonderilen.*']],
                ['label' => 'Davet Mektupları', 'route' => 'yazisma.davet.index', 'active' => ['yazisma.davet.*']],
                ['label' => 'Gelen Evrak Kayıtları', 'route' => 'yazisma.evrak.gelen', 'active' => ['yazisma.evrak.gelen']],
                ['label' => 'Giden Evrak Kayıtları', 'route' => 'yazisma.evrak.giden', 'active' => ['yazisma.evrak.giden']],
                ['label' => 'Cevap Bekleyen İşlemler', 'route' => 'yazisma.bekleyen', 'active' => ['yazisma.bekleyen']],
                ['label' => 'Geciken Yazışmalar', 'route' => 'yazisma.geciken', 'active' => ['yazisma.geciken']],
                ['label' => 'Yazışma Arşivi', 'route' => 'yazisma.arsiv', 'active' => ['yazisma.arsiv']],
                ['label' => 'E-Posta Hesapları & Ayarlar', 'route' => 'yazisma.hesaplar.index', 'permission' => 'correspondence.email_accounts', 'active' => ['yazisma.hesaplar.*', 'yazisma.ayarlar*']],
            ]],
    ],
    'İDARİ OPERASYON' => [
        ['label' => 'Takvim ve Rezervasyon', 'icon' => 'bi-calendar3', 'route' => 'takvim.index', 'permission' => 'takvim.view', 'active' => ['takvim.*']],
        ['label' => 'İş Akışı ve Onaylar', 'icon' => 'bi-diagram-3', 'route' => 'is_akisi.index', 'permission' => 'is_akisi.view', 'active' => ['is_akisi.*']],
        ['label' => 'Finans ve Bütçe', 'icon' => 'bi-cash-stack', 'route' => 'finans.index', 'permission' => 'finans.view', 'active' => ['finans.*']],
        ['label' => 'Demirbaş Yönetimi', 'icon' => 'bi-laptop', 'route' => 'demirbas.index', 'permission' => 'demirbas.view', 'active' => ['demirbas.*'],
            'children' => [
                ['label' => 'Demirbaşlar', 'route' => 'demirbas.index', 'active' => ['demirbas.index', 'demirbas.create', 'demirbas.edit', 'demirbas.show']],
                ['label' => 'Zimmet Kayıtları', 'route' => 'demirbas.zimmetler', 'active' => ['demirbas.zimmetler']],
                ['label' => 'Bakım / Onarım', 'route' => 'demirbas.bakimlar', 'active' => ['demirbas.bakimlar']],
            ]],
        ['label' => 'Personel ve İzinler', 'icon' => 'bi-people', 'route' => 'personel.index', 'permission' => 'personel.view', 'active' => ['personel.*', 'ik.*'],
            'children' => [
                ['label' => 'Personel Listesi', 'route' => 'personel.index', 'active' => ['personel.*']],
                ['label' => 'İzin ve Görevlendirmeler', 'route' => 'ik.izinler.index', 'permission' => 'ik.view', 'active' => ['ik.*']],
            ]],
        ['label' => 'Stajyer Takibi', 'icon' => 'bi-person-workspace', 'route' => 'stajyer.index', 'permission' => 'stajyer.view', 'active' => ['stajyer.*'],
            'children' => [
                ['label' => 'Stajyerler', 'route' => 'stajyer.index', 'active' => ['stajyer.index', 'stajyer.create', 'stajyer.edit', 'stajyer.show']],
                ['label' => 'Devam Çizelgesi', 'route' => 'stajyer.devam', 'active' => ['stajyer.devam*']],
                ['label' => 'Staj Takvimi', 'route' => 'stajyer.takvim', 'active' => ['stajyer.takvim']],
            ]],
    ],
    'VERİ VE BELGE' => [
        ['label' => 'Belge Stüdyosu', 'icon' => 'bi-file-earmark-richtext', 'route' => 'studyo.index', 'permission' => 'document-studio.view', 'active' => ['studyo.*']],
        ['label' => 'Akıllı Veri Aktarımı', 'icon' => 'bi-file-earmark-spreadsheet', 'route' => 'aktarim.index', 'permission' => 'aktarim.view', 'active' => ['aktarim.*']],
        ['label' => 'Veri Yönetimi', 'icon' => 'bi-database', 'route' => 'veri.index', 'permission' => 'veri.view', 'active' => ['veri.*']],
        ['label' => 'Dosya ve Belge Yönetimi', 'icon' => 'bi-folder2-open', 'route' => 'dosya.index', 'permission' => 'dosya.view', 'active' => ['dosya.index', 'dosya.show']],
        ['label' => 'Dosya Onay Merkezi', 'icon' => 'bi-file-earmark-check', 'route' => 'dosya.onay.index', 'permission' => 'dosya.approve', 'active' => ['dosya.onay.*']],
        ['label' => 'E-İmza & OCR Merkezi', 'icon' => 'bi-vector-pen', 'route' => 'eimza.index', 'permission' => 'eimza.view', 'active' => ['eimza.*']],
    ],
    'ANALİZ' => [
        ['label' => 'Hesaplama Merkezi', 'icon' => 'bi-calculator', 'route' => 'hesaplama.index', 'permission' => 'calculator.view', 'active' => ['hesaplama.*']],
        ['label' => 'Raporlar', 'icon' => 'bi-bar-chart-line', 'route' => 'rapor.index', 'permission' => 'rapor.view', 'active' => ['rapor.*']],
        ['label' => 'İşlem Geçmişi', 'icon' => 'bi-clock-history', 'route' => 'log.index', 'permission' => 'log.view', 'active' => ['log.*']],
    ],
    'SİSTEM' => [
        ['label' => 'Sistem Denetimi ve Aktiviteler', 'icon' => 'bi-activity', 'route' => 'denetim.index', 'permission' => 'audit.view', 'active' => ['denetim.*']],
        ['label' => 'Yedekleme ve Kurtarma', 'icon' => 'bi-hdd-stack', 'route' => 'yedekleme.index', 'permission' => 'yedekleme.view', 'active' => ['yedekleme.*']],
        ['label' => 'Kullanıcı Yönetimi', 'icon' => 'bi-person-gear', 'route' => 'kullanici.index', 'permission' => 'kullanici.view', 'active' => ['kullanici.*']],
        ['label' => 'Yetkilendirme Paneli', 'icon' => 'bi-shield-check', 'route' => 'yetki.index', 'permission' => 'yetki.manage', 'active' => ['yetki.*']],
        ['label' => 'Rol ve Yetkiler', 'icon' => 'bi-shield-lock', 'route' => 'rol.index', 'permission' => 'rol.view', 'active' => ['rol.*']],
        ['label' => 'Bildirimler', 'icon' => 'bi-bell', 'route' => 'bildirim.index', 'permission' => null, 'active' => ['bildirim.*']],
        ['label' => 'Sistem Ayarları', 'icon' => 'bi-gear', 'route' => 'ayar.index', 'permission' => 'ayar.view', 'active' => ['ayar.*']],
    ],
];
