<?php

use App\Http\Controllers\Enterprise\CalendarReservationController;
use App\Http\Controllers\Enterprise\WorkflowController;
use Illuminate\Support\Facades\Route;

Route::prefix('is-akislari')->name('is_akisi.')->middleware('can:is_akisi.view')->group(function () {
    Route::get('/', [WorkflowController::class, 'index'])->name('index');
    Route::post('/tanimlar', [WorkflowController::class, 'storeDefinition'])->name('definitions.store')->middleware('can:is_akisi.manage');
    Route::put('/tanimlar/{tanim}/grafik', [WorkflowController::class, 'saveGraph'])->name('definitions.graph')->middleware('can:is_akisi.manage');
    Route::post('/tanimlar/{tanim}/kopyala', [WorkflowController::class, 'cloneDefinition'])->name('definitions.clone')->middleware('can:is_akisi.manage');
    Route::post('/tanimlar/{tanim}/surum-geri-yukle', [WorkflowController::class, 'restoreVersion'])->name('definitions.restore')->middleware('can:is_akisi.manage');
    Route::post('/tanimlar/{tanim}/test-calistir', [WorkflowController::class, 'testRun'])->name('definitions.test')->middleware('can:is_akisi.manage');
    Route::post('/baslat', [WorkflowController::class, 'startInstance'])->name('start')->middleware('can:is_akisi.manage');
    Route::post('/{surec}/karar', [WorkflowController::class, 'decide'])->name('decide')->middleware('can:is_akisi.approve');
});

Route::prefix('takvim')->name('takvim.')->middleware('can:takvim.view')->group(function () {
    Route::get('/', [CalendarReservationController::class, 'index'])->name('index');
    Route::get('/disa-aktar/{format}', [CalendarReservationController::class, 'export'])->name('export')->middleware('can:rapor.export');
    Route::post('/etkinlik', [CalendarReservationController::class, 'storeEvent'])->name('event.store')->middleware('can:takvim.create');
    Route::put('/etkinlik/{etkinlik}', [CalendarReservationController::class, 'updateEvent'])->name('event.update')->middleware('can:takvim.create');
    Route::patch('/etkinlik/{etkinlik}/tasi', [CalendarReservationController::class, 'moveEvent'])->name('event.move')->middleware('can:takvim.create');
    Route::delete('/etkinlik/{etkinlik}', [CalendarReservationController::class, 'destroyEvent'])->name('event.destroy')->middleware('can:takvim.create');
    Route::post('/rezervasyon', [CalendarReservationController::class, 'storeReservation'])->name('reservation.store')->middleware('can:takvim.create');
    Route::post('/rezervasyon/{rezervasyon}/karar', [CalendarReservationController::class, 'decideReservation'])->name('reservation.decide')->middleware('can:takvim.approve');
    Route::post('/rezervasyon/{rezervasyon}/iptal', [CalendarReservationController::class, 'cancelReservation'])->name('reservation.cancel')->middleware('can:takvim.create');
});
