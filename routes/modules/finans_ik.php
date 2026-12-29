<?php

use App\Http\Controllers\Enterprise\FinanceController;
use App\Http\Controllers\Enterprise\HrLeaveController;
use Illuminate\Support\Facades\Route;

Route::prefix('finans')->name('finans.')->middleware('can:finans.view')->group(function () {
    Route::get('/', [FinanceController::class, 'index'])->name('index');
    Route::post('/butceler', [FinanceController::class, 'storeBudget'])->name('budget.store')->middleware('can:finans.create');
    Route::post('/islemler', [FinanceController::class, 'storeTransaction'])->name('tx.store')->middleware('can:finans.create');
    Route::post('/islemler/{islem}/onayla', [FinanceController::class, 'approveTransaction'])->name('tx.approve')->middleware('can:finans.approve');
    Route::post('/islemler/{islem}/ters-kayit', [FinanceController::class, 'reverseTransaction'])->name('tx.reverse')->middleware('can:finans.approve');
});

Route::prefix('ik/izinler')->name('ik.izinler.')->middleware('can:ik.view')->group(function () {
    Route::get('/', [HrLeaveController::class, 'index'])->name('index');
    Route::post('/', [HrLeaveController::class, 'store'])->name('store')->middleware('can:ik.create');
    Route::post('/{izin}/karar', [HrLeaveController::class, 'decide'])->name('decide')->middleware('can:ik.approve');
});
