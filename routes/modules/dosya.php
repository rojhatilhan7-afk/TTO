<?php

use App\Http\Controllers\Dosya\DocumentApprovalController;
use App\Http\Controllers\Dosya\DocumentController;
use App\Http\Controllers\Dosya\FolderController;
use Illuminate\Support\Facades\Route;

Route::prefix('dosyalar')->name('dosya.')->group(function () {
    // Yönetici Dosya Onay Merkezi ({belge} wildcard'ından önce!)
    Route::middleware('can:dosya.approve')->prefix('onay')->name('onay.')->group(function () {
        Route::get('/', [DocumentApprovalController::class, 'index'])->name('index');
        Route::post('/{belge}/onayla', [DocumentApprovalController::class, 'approve'])->name('approve');
        Route::post('/{belge}/reddet', [DocumentApprovalController::class, 'reject'])->name('reject');
    });
    // Görüntüleme ve önizleme
    Route::middleware('can:dosya.view')->group(function () {
        Route::get('/', [DocumentController::class, 'index'])->name('index');
    });

    // Klasör işlemleri
    Route::post('/klasorler', [FolderController::class, 'store'])
        ->name('klasor.store')
        ->middleware('can:dosya.upload');
    Route::put('/klasorler/{klasor}', [FolderController::class, 'update'])
        ->name('klasor.update')
        ->middleware('can:dosya.update');
    Route::delete('/klasorler/{klasor}', [FolderController::class, 'destroy'])
        ->name('klasor.destroy')
        ->middleware('can:dosya.delete');

    // Dosya yükleme ve yeni sürüm
    Route::middleware('can:dosya.upload')->group(function () {
        Route::post('/', [DocumentController::class, 'store'])->name('store');
        Route::post('/{belge}/surumler', [DocumentController::class, 'uploadVersion'])->name('surum.store');
    });

    // İndirme
    Route::middleware('can:dosya.download')->group(function () {
        Route::get('/{belge}/indir', [DocumentController::class, 'download'])->name('indir');
        Route::get('/{belge}/surumler/{surum}/indir', [DocumentController::class, 'downloadVersion'])->name('surum.indir');
    });

    // Önizleme ve detay
    Route::middleware('can:dosya.view')->group(function () {
        Route::get('/{belge}/onizle', [DocumentController::class, 'preview'])->name('onizle');
        Route::get('/{belge}', [DocumentController::class, 'show'])->name('show');
    });

    // Güncelleme, taşıma, arşivleme
    Route::middleware('can:dosya.update')->group(function () {
        Route::put('/{belge}', [DocumentController::class, 'update'])->name('update');
        Route::post('/{belge}/arsivle', [DocumentController::class, 'archive'])->name('arsivle');
    });

    // Silme
    Route::delete('/{belge}', [DocumentController::class, 'destroy'])
        ->name('destroy')
        ->middleware('can:dosya.delete');
});
