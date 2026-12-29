<?php

use App\Http\Controllers\Enterprise\BackupController;
use App\Http\Controllers\Enterprise\EsignOcrController;
use Illuminate\Support\Facades\Route;

Route::prefix('e-imza-ocr')->name('eimza.')->middleware('can:eimza.view')->group(function () {
    Route::get('/', [EsignOcrController::class, 'index'])->name('index');
    Route::post('/imza-talebi', [EsignOcrController::class, 'storeEsign'])->name('store')->middleware('can:eimza.create');
    Route::post('/ocr', [EsignOcrController::class, 'runOcr'])->name('ocr.run')->middleware('can:eimza.create');
    Route::post('/ocr/{ocr}/onayla', [EsignOcrController::class, 'approveOcr'])->name('ocr.approve')->middleware('can:dosya.approve');
});

Route::prefix('yedekleme')->name('yedekleme.')->middleware('can:yedekleme.view')->group(function () {
    Route::get('/', [BackupController::class, 'index'])->name('index');
    Route::post('/al', [BackupController::class, 'runBackup'])->name('run')->middleware('can:yedekleme.manage');
    Route::post('/{yedek}/dogrula', [BackupController::class, 'verify'])->name('verify')->middleware('can:yedekleme.manage');
});
