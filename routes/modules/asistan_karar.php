<?php

use App\Http\Controllers\Enterprise\AssistantController;
use App\Http\Controllers\Enterprise\DecisionCenterController;
use Illuminate\Support\Facades\Route;

Route::prefix('akilli-asistan')->name('asistan.')->middleware('can:asistan.view')->group(function () {
    Route::get('/', [AssistantController::class, 'index'])->name('index');
    Route::post('/sor', [AssistantController::class, 'ask'])->name('ask')->middleware('throttle:30,1');
    Route::post('/{konusma}/onayla', [AssistantController::class, 'confirmAction'])->name('confirm')->middleware('can:asistan.execute');
    Route::post('/iliski', [AssistantController::class, 'storeLink'])->name('link.store')->middleware('can:asistan.execute');
});

Route::prefix('karar-merkezi')->name('karar.')->middleware('can:karar.view')->group(function () {
    Route::get('/', [DecisionCenterController::class, 'index'])->name('index');
    Route::post('/{uyari}/guncelle', [DecisionCenterController::class, 'close'])->name('close')->middleware('can:karar.manage');
});
