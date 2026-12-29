<?php

use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetOperationController;
use Illuminate\Support\Facades\Route;

// Statik alt rotalar ({demirbas} wildcard'ından ÖNCE tanımlanmalı)
Route::get('/demirbaslar/zimmetler', [AssetOperationController::class, 'assignments'])
    ->name('demirbas.zimmetler')
    ->middleware('can:demirbas.view');

Route::get('/demirbaslar/bakimlar', [AssetOperationController::class, 'maintenances'])
    ->name('demirbas.bakimlar')
    ->middleware('can:demirbas.view');

Route::post('/demirbaslar/bakimlar/{bakim}/tamamla', [AssetOperationController::class, 'completeMaintenance'])
    ->name('demirbas.bakim.tamamla')
    ->middleware('can:demirbas.assign');

Route::middleware('can:demirbas.create')->group(function () {
    Route::get('/demirbaslar/olustur', [AssetController::class, 'create'])->name('demirbas.create');
    Route::post('/demirbaslar', [AssetController::class, 'store'])->name('demirbas.store');
});

// Liste
Route::get('/demirbaslar', [AssetController::class, 'index'])
    ->name('demirbas.index')
    ->middleware('can:demirbas.view');

// Düzenleme / Silme
Route::middleware('can:demirbas.update')->group(function () {
    Route::get('/demirbaslar/{demirbas}/duzenle', [AssetController::class, 'edit'])->name('demirbas.edit');
    Route::put('/demirbaslar/{demirbas}', [AssetController::class, 'update'])->name('demirbas.update');
});

Route::delete('/demirbaslar/{demirbas}', [AssetController::class, 'destroy'])
    ->name('demirbas.destroy')
    ->middleware('can:demirbas.delete');

// Zimmet / İade / Devir / Konum / Bakım aksiyonları
Route::middleware('can:demirbas.assign')->group(function () {
    Route::post('/demirbaslar/{demirbas}/zimmetle', [AssetOperationController::class, 'assign'])->name('demirbas.zimmetle');
    Route::post('/demirbaslar/{demirbas}/iade', [AssetOperationController::class, 'returnAsset'])->name('demirbas.iade');
    Route::post('/demirbaslar/{demirbas}/devir', [AssetOperationController::class, 'transfer'])->name('demirbas.devir');
    Route::post('/demirbaslar/{demirbas}/konum', [AssetOperationController::class, 'location'])->name('demirbas.konum');
    Route::post('/demirbaslar/{demirbas}/bakim', [AssetOperationController::class, 'storeMaintenance'])->name('demirbas.bakim.store');
});

// QR, Etiket, Tutanak PDF, Fatura İndirme, Detay
Route::middleware('can:demirbas.view')->group(function () {
    Route::get('/demirbaslar/{demirbas}/qr', [AssetController::class, 'qr'])->name('demirbas.qr');
    Route::get('/demirbaslar/{demirbas}/etiket', [AssetController::class, 'label'])->name('demirbas.etiket');
    Route::get('/demirbaslar/{demirbas}/tutanak/{zimmet?}', [AssetController::class, 'receipt'])->name('demirbas.tutanak');
    Route::get('/demirbaslar/{demirbas}/fatura', [AssetController::class, 'invoice'])->name('demirbas.fatura');
    Route::get('/demirbaslar/{demirbas}', [AssetController::class, 'show'])->name('demirbas.show');
});
