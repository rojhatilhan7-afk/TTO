<?php

use App\Http\Controllers\AuditCenterController;
use Illuminate\Support\Facades\Route;

// Her oturum açmış kullanıcı kendi online durumunu güncellemek için heartbeat gönderebilir
Route::post('/denetim/heartbeat', [AuditCenterController::class, 'heartbeat'])
    ->name('denetim.heartbeat')
    ->middleware('throttle:60,1');

// Denetim Merkezi: Yalnızca Super Admin ve açıkça yetkilendirilmiş denetim yöneticileri
Route::prefix('denetim')->name('denetim.')->middleware('can:audit.view')->group(function () {
    Route::get('/', [AuditCenterController::class, 'index'])->name('index');
    Route::get('/kullanici/{kullanici}', [AuditCenterController::class, 'userTimeline'])->name('user')->middleware('can:audit.view-all');
    Route::get('/disa-aktar/{format}', [AuditCenterController::class, 'export'])->name('export')->middleware('can:audit.export');
});
