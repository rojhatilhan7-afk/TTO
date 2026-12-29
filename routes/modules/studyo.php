<?php

use App\Http\Controllers\StudioController;
use Illuminate\Support\Facades\Route;

Route::prefix('belge-studyosu')->name('studyo.')->group(function () {
    Route::get('/', [StudioController::class, 'index'])->name('index')->middleware('can:document-studio.view');
    Route::post('/', [StudioController::class, 'store'])->name('store')->middleware('can:document-studio.create');
    Route::post('/veriden-olustur', [StudioController::class, 'generateFromRecord'])->name('generate')->middleware('can:document-studio.create');
    Route::post('/sablonlar', [StudioController::class, 'storeTemplate'])->name('templates.store')->middleware('can:document-studio.create');

    Route::get('/{belge}/duzenle', [StudioController::class, 'edit'])->name('edit')->middleware('can:document-studio.view');
    Route::put('/{belge}', [StudioController::class, 'update'])->name('update')->middleware('can:document-studio.edit');
    Route::post('/{belge}/otomatik-kaydet', [StudioController::class, 'autosave'])->name('autosave')->middleware('can:document-studio.edit');
    Route::post('/{belge}/surum/{surum}/geri-yukle', [StudioController::class, 'restoreVersion'])->name('restore')->middleware('can:document-studio.edit');
    Route::post('/{belge}/onayla', [StudioController::class, 'approve'])->name('approve')->middleware('can:document-studio.approve');
    Route::post('/{belge}/reddet', [StudioController::class, 'reject'])->name('reject')->middleware('can:document-studio.approve');
    Route::get('/{belge}/disa-aktar/{format}', [StudioController::class, 'export'])->name('export')->middleware('can:document-studio.export');
    Route::post('/{belge}/arsivle', [StudioController::class, 'archive'])->name('archive')->middleware('can:document-studio.export');
    Route::delete('/{belge}', [StudioController::class, 'destroy'])->name('destroy')->middleware('can:document-studio.delete');
});
