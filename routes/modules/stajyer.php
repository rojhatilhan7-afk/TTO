<?php

use App\Http\Controllers\InternAttendanceController;
use App\Http\Controllers\InternController;
use Illuminate\Support\Facades\Route;

Route::prefix('stajyerler')->name('stajyer.')->group(function () {
    Route::middleware('can:stajyer.view')->group(function () {
        Route::get('/', [InternController::class, 'index'])->name('index');
        Route::get('/devam', [InternAttendanceController::class, 'index'])->name('devam');
        Route::get('/takvim', [InternController::class, 'calendar'])->name('takvim');
    });

    Route::middleware('can:stajyer.update')->group(function () {
        Route::post('/devam', [InternAttendanceController::class, 'store'])->name('devam.store');
    });

    Route::middleware('can:stajyer.create')->group(function () {
        Route::get('/olustur', [InternController::class, 'create'])->name('create');
        Route::post('/', [InternController::class, 'store'])->name('store');
    });

    Route::middleware('can:stajyer.view')->group(function () {
        Route::get('/{stajyer}', [InternController::class, 'show'])->name('show');
        Route::get('/{stajyer}/tamamlama-belgesi', [InternController::class, 'certificate'])->name('tamamlama-belgesi');
    });

    Route::middleware('can:stajyer.update')->group(function () {
        Route::get('/{stajyer}/duzenle', [InternController::class, 'edit'])->name('edit');
        Route::put('/{stajyer}', [InternController::class, 'update'])->name('update');
        Route::post('/{stajyer}/durum', [InternController::class, 'transition'])->name('durum');
        Route::post('/{stajyer}/faaliyet', [InternController::class, 'storeActivity'])->name('faaliyet.store');
        Route::delete('/{stajyer}/faaliyet/{faaliyet}', [InternController::class, 'destroyActivity'])->name('faaliyet.destroy');
    });

    Route::delete('/{stajyer}', [InternController::class, 'destroy'])
        ->name('destroy')
        ->middleware('can:stajyer.delete');
});
