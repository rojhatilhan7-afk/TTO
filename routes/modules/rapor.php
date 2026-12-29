<?php

use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::prefix('raporlar')->name('rapor.')->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index')->middleware('can:rapor.view');
    Route::get('/{tur}/disa-aktar/{format}', [ReportController::class, 'export'])->name('export')->middleware('can:rapor.export');
});
