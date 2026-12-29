<?php

use App\Http\Controllers\SmartImportController;
use Illuminate\Support\Facades\Route;

Route::prefix('veri-aktarimi')->name('aktarim.')->group(function () {
    Route::get('/', [SmartImportController::class, 'index'])->name('index')->middleware('can:aktarim.view');
    Route::post('/yukle', [SmartImportController::class, 'upload'])->name('upload')->middleware('can:aktarim.upload');
    Route::get('/{aktarim}', [SmartImportController::class, 'show'])->name('show')->middleware('can:aktarim.view');
    Route::post('/{aktarim}/analiz', [SmartImportController::class, 'analyze'])->name('analyze')->middleware('can:aktarim.upload');
    Route::post('/{aktarim}/aktar', [SmartImportController::class, 'execute'])->name('execute')->middleware('can:aktarim.execute');
    Route::post('/{aktarim}/geri-al', [SmartImportController::class, 'rollback'])->name('rollback')->middleware('can:aktarim.rollback');
    Route::get('/{aktarim}/hata-raporu', [SmartImportController::class, 'errorReport'])->name('errors')->middleware('can:aktarim.view');
});
