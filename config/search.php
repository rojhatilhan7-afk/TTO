<?php

use App\Models\Asset;
use App\Models\DataRecord;
use App\Models\Document;
use App\Models\DocumentRegister;
use App\Models\Email;
use App\Models\Intern;
use App\Models\InvitationLetter;
use App\Models\OfficialCorrespondence;
use App\Models\Personnel;
use App\Models\TtoCollaboration;
use App\Models\TtoIpRecord;
use App\Models\TtoProject;
use App\Models\TtoSupportRequest;
use App\Models\TtoTraining;
use App\Models\TtoVenture;

/*
 * Global arama (Ctrl+K) kaynakları. Stok Yönetimi aktif aramadan çıkarılmıştır.
 */
return [
    'sources' => [
        ['label' => 'Eğitim ve Farkındalık', 'icon' => 'bi-mortarboard', 'permission' => 'egitim.view', 'model' => TtoTraining::class],
        ['label' => 'Destek Hizmetleri', 'icon' => 'bi-headset', 'permission' => 'destek.view', 'model' => TtoSupportRequest::class],
        ['label' => 'Girişimcilik', 'icon' => 'bi-rocket-takeoff', 'permission' => 'girisimcilik.view', 'model' => TtoVenture::class],
        ['label' => 'Üniversite-Sanayi İş Birliği', 'icon' => 'bi-buildings', 'permission' => 'usi.view', 'model' => TtoCollaboration::class],
        ['label' => 'Fikrî ve Sınai Mülkiyet', 'icon' => 'bi-lightbulb', 'permission' => 'fsmh.view', 'model' => TtoIpRecord::class],
        ['label' => 'Proje Yönetimi', 'icon' => 'bi-kanban', 'permission' => 'proje.view', 'model' => TtoProject::class],
        ['label' => 'Demirbaş', 'icon' => 'bi-laptop', 'permission' => 'demirbas.view', 'model' => Asset::class],
        ['label' => 'Personel', 'icon' => 'bi-people', 'permission' => 'personel.view', 'model' => Personnel::class],
        ['label' => 'Stajyer', 'icon' => 'bi-person-workspace', 'permission' => 'stajyer.view', 'model' => Intern::class],
        ['label' => 'Dosya', 'icon' => 'bi-file-earmark-text', 'permission' => 'dosya.view', 'model' => Document::class],
        ['label' => 'Kurumsal Veri', 'icon' => 'bi-database', 'permission' => 'veri.view', 'model' => DataRecord::class],
        ['label' => 'E-Postalar', 'icon' => 'bi-envelope', 'permission' => 'correspondence.view', 'model' => Email::class],
        ['label' => 'Resmî Yazılar', 'icon' => 'bi-envelope-paper', 'permission' => 'correspondence.view', 'model' => OfficialCorrespondence::class],
        ['label' => 'Evrak Kayıtları', 'icon' => 'bi-journal-text', 'permission' => 'correspondence.view', 'model' => DocumentRegister::class],
        ['label' => 'Davet Mektupları', 'icon' => 'bi-calendar-event', 'permission' => 'correspondence.view', 'model' => InvitationLetter::class],
    ],
];
