<?php

use App\Http\Controllers\Yazisma\CorrespondenceDashboardController;
use App\Http\Controllers\Yazisma\DocumentRegisterController;
use App\Http\Controllers\Yazisma\EmailAccountController;
use App\Http\Controllers\Yazisma\EmailController;
use App\Http\Controllers\Yazisma\InvitationController;
use App\Http\Controllers\Yazisma\OfficialCorrespondenceController;
use Illuminate\Support\Facades\Route;

Route::prefix('yazisma')->name('yazisma.')->group(function () {
    // Dashboard ve takip listeleri
    Route::middleware('can:correspondence.view')->group(function () {
        Route::get('/', [CorrespondenceDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/cevap-bekleyen', [CorrespondenceDashboardController::class, 'pending'])->name('bekleyen');
        Route::get('/geciken', [CorrespondenceDashboardController::class, 'overdue'])->name('geciken');
        Route::get('/arsiv', [CorrespondenceDashboardController::class, 'archive'])->name('arsiv');

        // E-postalar
        Route::get('/epostalar/gelen', [EmailController::class, 'incoming'])->name('eposta.gelen');
        Route::get('/epostalar/giden', [EmailController::class, 'outgoing'])->name('eposta.giden');
        Route::get('/epostalar/yeni', [EmailController::class, 'create'])->name('eposta.create')->middleware('can:correspondence.create');
        Route::get('/epostalar/{eposta}', [EmailController::class, 'show'])->name('eposta.show');

        // Beklenen & Gönderilen Resmî Yazılar
        Route::get('/beklenen-yazilar', [OfficialCorrespondenceController::class, 'expectedIndex'])->name('beklenen.index');
        Route::get('/beklenen-yazilar/olustur', [OfficialCorrespondenceController::class, 'createExpected'])->name('beklenen.create')->middleware('can:correspondence.create');
        Route::get('/beklenen-yazilar/{yazi}', [OfficialCorrespondenceController::class, 'show'])->name('beklenen.show');
        Route::get('/beklenen-yazilar/{yazi}/duzenle', [OfficialCorrespondenceController::class, 'edit'])->name('beklenen.edit')->middleware('can:correspondence.update');

        Route::get('/gonderilen-yazilar', [OfficialCorrespondenceController::class, 'outgoingIndex'])->name('gonderilen.index');
        Route::get('/gonderilen-yazilar/olustur', [OfficialCorrespondenceController::class, 'createOutgoing'])->name('gonderilen.create')->middleware('can:correspondence.create');
        Route::get('/gonderilen-yazilar/{yazi}', [OfficialCorrespondenceController::class, 'show'])->name('gonderilen.show');
        Route::get('/gonderilen-yazilar/{yazi}/duzenle', [OfficialCorrespondenceController::class, 'edit'])->name('gonderilen.edit')->middleware('can:correspondence.update');

        // Gelen & Giden Evrak Kayıt Defteri
        Route::get('/evrak/gelen', [DocumentRegisterController::class, 'incomingIndex'])->name('evrak.gelen');
        Route::get('/evrak/giden', [DocumentRegisterController::class, 'outgoingIndex'])->name('evrak.giden');
        Route::get('/evrak/olustur', [DocumentRegisterController::class, 'create'])->name('evrak.create')->middleware('can:correspondence.create');
        Route::get('/evrak/{evrak}', [DocumentRegisterController::class, 'show'])->name('evrak.show');

        // Davet Mektupları
        Route::get('/davetler', [InvitationController::class, 'index'])->name('davet.index');
        Route::get('/davetler/olustur', [InvitationController::class, 'create'])->name('davet.create')->middleware('can:correspondence.create');
        Route::get('/davetler/{davet}', [InvitationController::class, 'show'])->name('davet.show');
        Route::get('/davetler/{davet}/davetli/{davetli}/pdf', [InvitationController::class, 'recipientPdf'])->name('davet.pdf');
    });

    // E-posta yazma / atama / gönderim / silme
    Route::post('/epostalar', [EmailController::class, 'store'])->name('eposta.store')->middleware('can:correspondence.create');
    Route::post('/epostalar/gelen-kaydet', [EmailController::class, 'storeIncoming'])->name('eposta.gelen-kaydet')->middleware('can:correspondence.create');
    Route::post('/epostalar/{eposta}/durum', [EmailController::class, 'updateStatus'])->name('eposta.durum')->middleware('can:correspondence.update');
    Route::post('/epostalar/{eposta}/ata', [EmailController::class, 'assign'])->name('eposta.ata')->middleware('can:correspondence.assign');
    Route::post('/epostalar/{eposta}/gonder', [EmailController::class, 'send'])->name('eposta.gonder')->middleware('can:correspondence.send');
    Route::delete('/epostalar/{eposta}', [EmailController::class, 'destroy'])->name('eposta.destroy')->middleware('can:correspondence.delete');

    // Resmî yazı yazma / geçiş / belge / silme
    Route::post('/resmi-yazilar', [OfficialCorrespondenceController::class, 'store'])->name('resmi.store')->middleware('can:correspondence.create');
    Route::put('/resmi-yazilar/{yazi}', [OfficialCorrespondenceController::class, 'update'])->name('resmi.update')->middleware('can:correspondence.update');
    Route::post('/resmi-yazilar/{yazi}/gecis', [OfficialCorrespondenceController::class, 'transition'])->name('resmi.gecis')->middleware('can:correspondence.update');
    Route::post('/resmi-yazilar/{yazi}/belge', [OfficialCorrespondenceController::class, 'attachDocument'])->name('resmi.belge')->middleware('can:correspondence.update');
    Route::delete('/resmi-yazilar/{yazi}', [OfficialCorrespondenceController::class, 'destroy'])->name('resmi.destroy')->middleware('can:correspondence.delete');

    // Evrak defteri yazma / durum / silme
    Route::post('/evrak', [DocumentRegisterController::class, 'store'])->name('evrak.store')->middleware('can:correspondence.create');
    Route::post('/evrak/{evrak}/durum', [DocumentRegisterController::class, 'updateStatus'])->name('evrak.durum')->middleware('can:correspondence.update');
    Route::delete('/evrak/{evrak}', [DocumentRegisterController::class, 'destroy'])->name('evrak.destroy')->middleware('can:correspondence.delete');

    // Davet mektupları yazma / gönderim onayı / silme
    Route::post('/davetler', [InvitationController::class, 'store'])->name('davet.store')->middleware('can:correspondence.create');
    Route::post('/davetler/{davet}/davetli', [InvitationController::class, 'addRecipient'])->name('davet.davetli.ekle')->middleware('can:correspondence.update');
    Route::delete('/davetler/{davet}/davetli/{davetli}', [InvitationController::class, 'removeRecipient'])->name('davet.davetli.sil')->middleware('can:correspondence.update');
    Route::get('/davetler/{davet}/gonder-onay', [InvitationController::class, 'confirmSend'])->name('davet.onay')->middleware('can:correspondence.send');
    Route::post('/davetler/{davet}/gonder', [InvitationController::class, 'sendBatch'])->name('davet.gonder')->middleware('can:correspondence.send');
    Route::delete('/davetler/{davet}', [InvitationController::class, 'destroy'])->name('davet.destroy')->middleware('can:correspondence.delete');

    // E-posta hesapları ve entegrasyon ayarları
    Route::middleware('can:correspondence.email_accounts')->group(function () {
        Route::get('/hesaplar', [EmailAccountController::class, 'index'])->name('hesaplar.index');
        Route::get('/hesaplar/olustur', [EmailAccountController::class, 'create'])->name('hesaplar.create');
        Route::post('/hesaplar', [EmailAccountController::class, 'store'])->name('hesaplar.store');
        Route::get('/hesaplar/{hesap}/duzenle', [EmailAccountController::class, 'edit'])->name('hesaplar.edit');
        Route::put('/hesaplar/{hesap}', [EmailAccountController::class, 'update'])->name('hesaplar.update');
        Route::delete('/hesaplar/{hesap}', [EmailAccountController::class, 'destroy'])->name('hesaplar.destroy');
        Route::post('/hesaplar/{hesap}/test', [EmailAccountController::class, 'test'])->name('hesaplar.test');
        Route::post('/hesaplar/{hesap}/senkronize', [EmailAccountController::class, 'sync'])->name('hesaplar.sync');
    });

    Route::put('/ayarlar', [EmailAccountController::class, 'updateSettings'])->name('ayarlar.update')->middleware('can:correspondence.settings');
});
