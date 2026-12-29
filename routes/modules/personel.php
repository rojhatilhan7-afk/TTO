<?php

use App\Http\Controllers\PersonnelController;
use Illuminate\Support\Facades\Route;

Route::prefix('personel')->name('personel.')->group(function () {
    Route::middleware('can:personel.view')->group(function () {
        Route::get('/', [PersonnelController::class, 'index'])->name('index');
    });

    Route::middleware('can:personel.create')->group(function () {
        Route::get('/olustur', [PersonnelController::class, 'create'])->name('create');
        Route::post('/', [PersonnelController::class, 'store'])->name('store');
    });

    Route::middleware('can:personel.view')->group(function () {
        Route::get('/{personel}', [PersonnelController::class, 'show'])->name('show');
        Route::get('/{personel}/foto', [PersonnelController::class, 'photo'])->name('foto');
    });

    Route::middleware('can:personel.update')->group(function () {
        Route::get('/{personel}/duzenle', [PersonnelController::class, 'edit'])->name('edit');
        Route::put('/{personel}', [PersonnelController::class, 'update'])->name('update');
    });

    Route::delete('/{personel}', [PersonnelController::class, 'destroy'])
        ->name('destroy')
        ->middleware('can:personel.delete');
});
