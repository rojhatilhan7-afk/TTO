<?php

use App\Http\Controllers\Tto\CollaborationController;
use App\Http\Controllers\Tto\IpRecordController;
use App\Http\Controllers\Tto\ProjectController;
use App\Http\Controllers\Tto\SupportRequestController;
use App\Http\Controllers\Tto\TrainingController;
use App\Http\Controllers\Tto\VentureController;
use Illuminate\Support\Facades\Route;

// 1. Eğitim ve Farkındalık
Route::prefix('egitim')->name('egitim.')->group(function () {
    Route::get('/dashboard', [TrainingController::class, 'dashboard'])->name('dashboard')->middleware('can:egitim.dashboard.view');
    Route::get('/katilimcilar', [TrainingController::class, 'participantsIndex'])->name('katilimcilar')->middleware('can:egitim.katilimci.view');
    Route::get('/takvim', [TrainingController::class, 'calendar'])->name('takvim')->middleware('can:egitim.liste.view');
    Route::get('/olustur', [TrainingController::class, 'create'])->name('create')->middleware('can:egitim.create');
    Route::post('/', [TrainingController::class, 'store'])->name('store')->middleware('can:egitim.create');
    Route::get('/', [TrainingController::class, 'index'])->name('index')->middleware('can:egitim.liste.view');
    Route::get('/{egitim}', [TrainingController::class, 'show'])->name('show')->middleware('can:egitim.liste.view');
    Route::get('/{egitim}/duzenle', [TrainingController::class, 'edit'])->name('edit')->middleware('can:egitim.update');
    Route::put('/{egitim}', [TrainingController::class, 'update'])->name('update')->middleware('can:egitim.update');
    Route::delete('/{egitim}', [TrainingController::class, 'destroy'])->name('destroy')->middleware('can:egitim.delete');
    Route::post('/{egitim}/katilimci', [TrainingController::class, 'addParticipant'])->name('katilimci.store')->middleware('can:egitim.katilimci.create');
    Route::post('/{egitim}/belge', [TrainingController::class, 'uploadDocument'])->name('belge.store')->middleware('can:egitim.belge.upload');
});

// 2. Destek Hizmetleri
Route::prefix('destek')->name('destek.')->group(function () {
    Route::get('/dashboard', [SupportRequestController::class, 'dashboard'])->name('dashboard')->middleware('can:destek.dashboard.view');
    Route::get('/olustur', [SupportRequestController::class, 'create'])->name('create')->middleware('can:destek.create');
    Route::post('/', [SupportRequestController::class, 'store'])->name('store')->middleware('can:destek.create');
    Route::get('/', [SupportRequestController::class, 'index'])->name('index')->middleware('can:destek.talep.view');
    Route::get('/{destek}', [SupportRequestController::class, 'show'])->name('show')->middleware('can:destek.talep.view');
    Route::get('/{destek}/duzenle', [SupportRequestController::class, 'edit'])->name('edit')->middleware('can:destek.update');
    Route::put('/{destek}', [SupportRequestController::class, 'update'])->name('update')->middleware('can:destek.update');
    Route::delete('/{destek}', [SupportRequestController::class, 'destroy'])->name('destroy')->middleware('can:destek.delete');
    Route::post('/{destek}/belge', [SupportRequestController::class, 'uploadDocument'])->name('belge.store')->middleware('can:destek.belge.upload');
});

// 3. Girişimcilik
Route::prefix('girisimcilik')->name('girisimcilik.')->group(function () {
    Route::get('/dashboard', [VentureController::class, 'dashboard'])->name('dashboard')->middleware('can:girisimcilik.dashboard.view');
    Route::get('/mentorluk', [VentureController::class, 'mentoringIndex'])->name('mentorluk')->middleware('can:girisimcilik.mentorluk.view');
    Route::get('/olustur', [VentureController::class, 'create'])->name('create')->middleware('can:girisimcilik.create');
    Route::post('/', [VentureController::class, 'store'])->name('store')->middleware('can:girisimcilik.create');
    Route::get('/', [VentureController::class, 'index'])->name('index')->middleware('can:girisimcilik.girisim.view');
    Route::get('/{girisim}', [VentureController::class, 'show'])->name('show')->middleware('can:girisimcilik.girisim.view');
    Route::get('/{girisim}/duzenle', [VentureController::class, 'edit'])->name('edit')->middleware('can:girisimcilik.update');
    Route::put('/{girisim}', [VentureController::class, 'update'])->name('update')->middleware('can:girisimcilik.update');
    Route::delete('/{girisim}', [VentureController::class, 'destroy'])->name('destroy')->middleware('can:girisimcilik.delete');
    Route::post('/{girisim}/mentorluk', [VentureController::class, 'addMentoring'])->name('mentorluk.store')->middleware('can:girisimcilik.mentorluk.create');
    Route::post('/{girisim}/belge', [VentureController::class, 'uploadDocument'])->name('belge.store')->middleware('can:girisimcilik.belge.upload');
});

// 4. Üniversite-Sanayi İş Birliği
Route::prefix('usi')->name('usi.')->group(function () {
    Route::get('/dashboard', [CollaborationController::class, 'dashboard'])->name('dashboard')->middleware('can:usi.dashboard.view');
    Route::get('/firmalar', [CollaborationController::class, 'organizationsIndex'])->name('firmalar.index')->middleware('can:usi.firma.view');
    Route::post('/firmalar', [CollaborationController::class, 'storeOrganization'])->name('firmalar.store')->middleware('can:usi.firma.create');
    Route::get('/olustur', [CollaborationController::class, 'create'])->name('create')->middleware('can:usi.create');
    Route::post('/', [CollaborationController::class, 'store'])->name('store')->middleware('can:usi.create');
    Route::get('/', [CollaborationController::class, 'index'])->name('index')->middleware('can:usi.view');
    Route::get('/{usi}', [CollaborationController::class, 'show'])->name('show')->middleware('can:usi.view');
    Route::get('/{usi}/duzenle', [CollaborationController::class, 'edit'])->name('edit')->middleware('can:usi.update');
    Route::put('/{usi}', [CollaborationController::class, 'update'])->name('update')->middleware('can:usi.update');
    Route::delete('/{usi}', [CollaborationController::class, 'destroy'])->name('destroy')->middleware('can:usi.delete');
    Route::post('/{usi}/toplanti', [CollaborationController::class, 'addMeeting'])->name('toplanti.store')->middleware('can:usi.toplanti.create');
    Route::post('/{usi}/belge', [CollaborationController::class, 'uploadDocument'])->name('belge.store')->middleware('can:usi.belge.upload');
});

// 5. Fikrî ve Sınai Mülkiyet
Route::prefix('fsmh')->name('fsmh.')->group(function () {
    Route::get('/dashboard', [IpRecordController::class, 'dashboard'])->name('dashboard')->middleware('can:fsmh.dashboard.view');
    Route::get('/olustur', [IpRecordController::class, 'create'])->name('create')->middleware('can:fsmh.create');
    Route::post('/', [IpRecordController::class, 'store'])->name('store')->middleware('can:fsmh.create');
    Route::get('/', [IpRecordController::class, 'index'])->name('index')->middleware('can:fsmh.bulus.view');
    Route::get('/{fsmh}', [IpRecordController::class, 'show'])->name('show')->middleware('can:fsmh.bulus.view');
    Route::get('/{fsmh}/duzenle', [IpRecordController::class, 'edit'])->name('edit')->middleware('can:fsmh.update');
    Route::put('/{fsmh}', [IpRecordController::class, 'update'])->name('update')->middleware('can:fsmh.update');
    Route::delete('/{fsmh}', [IpRecordController::class, 'destroy'])->name('destroy')->middleware('can:fsmh.delete');
    Route::post('/{fsmh}/belge', [IpRecordController::class, 'uploadDocument'])->name('belge.store')->middleware('can:fsmh.belge.upload');
});

// 6. Proje Yönetimi ve Başvurular
Route::prefix('projeler')->name('proje.')->group(function () {
    Route::get('/olustur', [ProjectController::class, 'create'])->name('create')->middleware('can:proje.create');
    Route::post('/', [ProjectController::class, 'store'])->name('store')->middleware('can:proje.create');
    Route::get('/', [ProjectController::class, 'index'])->name('index')->middleware('can:proje.view');
    Route::get('/{proje}', [ProjectController::class, 'show'])->name('show')->middleware('can:proje.view');
    Route::get('/{proje}/duzenle', [ProjectController::class, 'edit'])->name('edit')->middleware('can:proje.update');
    Route::put('/{proje}', [ProjectController::class, 'update'])->name('update')->middleware('can:proje.update');
    Route::delete('/{proje}', [ProjectController::class, 'destroy'])->name('destroy')->middleware('can:proje.delete');
    Route::post('/{proje}/is-paketi', [ProjectController::class, 'addWorkPackage'])->name('ispaketi.store')->middleware('can:proje.update');
    Route::post('/{proje}/belge', [ProjectController::class, 'uploadDocument'])->name('belge.store')->middleware('can:proje.belge.upload');
});
