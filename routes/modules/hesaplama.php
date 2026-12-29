<?php

use App\Http\Controllers\CalculatorController;
use Illuminate\Support\Facades\Route;

Route::prefix('hesaplama-merkezi')->name('hesaplama.')->group(function () {
    Route::get('/', [CalculatorController::class, 'index'])->name('index')->middleware('can:calculator.view');
    Route::post('/hesapla', [CalculatorController::class, 'compute'])->name('compute')->middleware('can:calculator.use');
    Route::post('/{kayit}/studyoya-aktar', [CalculatorController::class, 'sendToStudio'])->name('studio')->middleware('can:document-studio.create');
    Route::get('/disa-aktar/{format}', [CalculatorController::class, 'export'])->name('export')->middleware('can:calculator.history');
});
