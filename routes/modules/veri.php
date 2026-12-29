<?php

use App\Http\Controllers\Veri\DataCategoryController;
use App\Http\Controllers\Veri\DataRecordController;
use App\Http\Controllers\Veri\DataTransferController;
use Illuminate\Support\Facades\Route;

Route::prefix('veri')->name('veri.')->group(function () {
    // Ana görünüm ve kayıt görüntüleme
    Route::middleware('can:veri.view')->group(function () {
        Route::get('/', [DataCategoryController::class, 'index'])->name('index');
        Route::get('/kayitlar', [DataRecordController::class, 'index'])->name('kayit.index');
    });

    // Kategori ve dinamik alan yönetimi
    Route::middleware('can:veri.manage')->group(function () {
        Route::get('/kategoriler', [DataCategoryController::class, 'manage'])->name('kategoriler.index');
        Route::get('/kategoriler/olustur', [DataCategoryController::class, 'create'])->name('kategoriler.create');
        Route::post('/kategoriler', [DataCategoryController::class, 'store'])->name('kategoriler.store');
        Route::get('/kategoriler/{kategori}/duzenle', [DataCategoryController::class, 'edit'])->name('kategoriler.edit');
        Route::put('/kategoriler/{kategori}', [DataCategoryController::class, 'update'])->name('kategoriler.update');
        Route::delete('/kategoriler/{kategori}', [DataCategoryController::class, 'destroy'])->name('kategoriler.destroy');

        Route::post('/kategoriler/{kategori}/alanlar', [DataCategoryController::class, 'storeField'])->name('alanlar.store');
        Route::put('/kategoriler/{kategori}/alanlar/{alan}', [DataCategoryController::class, 'updateField'])->name('alanlar.update');
        Route::delete('/kategoriler/{kategori}/alanlar/{alan}', [DataCategoryController::class, 'destroyField'])->name('alanlar.destroy');
        Route::post('/kategoriler/{kategori}/alanlar/sirala', [DataCategoryController::class, 'reorderFields'])->name('alanlar.sirala');
    });

    // İçe / dışa aktarma ve şablon
    Route::middleware('can:veri.import')->group(function () {
        Route::get('/sablon/{kategori}', [DataTransferController::class, 'template'])->name('sablon');
        Route::get('/ice-aktar', [DataTransferController::class, 'importForm'])->name('ice-aktar.form');
        Route::post('/ice-aktar', [DataTransferController::class, 'import'])->name('ice-aktar');
    });

    Route::get('/disa-aktar', [DataTransferController::class, 'export'])
        ->name('disa-aktar')
        ->middleware('can:veri.export');

    // Kayıt CRUD
    Route::middleware('can:veri.create')->group(function () {
        Route::get('/kayitlar/olustur', [DataRecordController::class, 'create'])->name('kayit.create');
        Route::post('/kayitlar', [DataRecordController::class, 'store'])->name('kayit.store');
    });

    Route::middleware('can:veri.update')->group(function () {
        Route::get('/kayitlar/{kayit}/duzenle', [DataRecordController::class, 'edit'])->name('kayit.edit');
        Route::put('/kayitlar/{kayit}', [DataRecordController::class, 'update'])->name('kayit.update');
        Route::post('/kayitlar/{kayit}/arsivle', [DataRecordController::class, 'archive'])->name('kayit.arsivle');
    });

    Route::delete('/kayitlar/{kayit}', [DataRecordController::class, 'destroy'])
        ->name('kayit.destroy')
        ->middleware('can:veri.delete');

    Route::get('/kayitlar/{kayit}', [DataRecordController::class, 'show'])
        ->name('kayit.show')
        ->middleware('can:veri.view');
});
