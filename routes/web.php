<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PermissionManagementController;
use App\Http\Controllers\PreferenceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Yazisma\InvitationController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Güvenli token bazlı public RSVP yanıt ekranı (kişisel diğer kayıtları açmaz)
Route::get('/davet-yanit/{token}', [InvitationController::class, 'rsvpShow'])->name('davet.rsvp.show')->middleware('throttle:30,1');
Route::post('/davet-yanit/{token}', [InvitationController::class, 'rsvpRespond'])->name('davet.rsvp.respond')->middleware('throttle:15,1');

Route::middleware('guest')->group(function () {
    Route::get('/giris', [LoginController::class, 'create'])->name('login');
    Route::post('/giris', [LoginController::class, 'store'])->name('login.store')->middleware('throttle:20,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/cikis', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/arama', SearchController::class)->name('arama')->middleware('throttle:60,1');
    Route::post('/tercih', [PreferenceController::class, 'update'])->name('tercih.guncelle');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');

    // Bildirimler (her kullanıcı yalnızca kendi bildirimlerini görür)
    Route::get('/bildirimler', [NotificationController::class, 'index'])->name('bildirim.index');
    Route::get('/bildirimler/durum', [NotificationController::class, 'poll'])->name('bildirim.durum')->middleware('throttle:60,1');
    Route::get('/bildirimler/{id}/ac', [NotificationController::class, 'open'])->name('bildirim.ac');
    Route::post('/bildirimler/tumunu-oku', [NotificationController::class, 'readAll'])->name('bildirim.tumunu-oku');
    Route::post('/bildirimler/tercihler', [NotificationController::class, 'savePreferences'])->name('bildirim.tercihler');
    Route::put('/bildirimler/kurallar/{kural}', [NotificationController::class, 'saveRule'])->name('bildirim.kurallar.update');
    Route::post('/bildirimler/simdi-calistir', [NotificationController::class, 'runNow'])->name('bildirim.run');

    // İşlem geçmişi (salt okunur)
    Route::get('/islem-gecmisi', [LogController::class, 'index'])->name('log.index')->middleware('can:log.view');

    // Sistem
    Route::get('/sistem-ayarlari', [SettingsController::class, 'index'])->name('ayar.index')->middleware('can:ayar.view');

    Route::middleware('can:kullanici.view')->group(function () {
        Route::get('/kullanicilar', [UserController::class, 'index'])->name('kullanici.index');
    });
    Route::middleware('can:kullanici.create')->group(function () {
        Route::get('/kullanicilar/olustur', [UserController::class, 'create'])->name('kullanici.create');
        Route::post('/kullanicilar', [UserController::class, 'store'])->name('kullanici.store');
    });
    Route::middleware('can:kullanici.update')->group(function () {
        Route::get('/kullanicilar/{kullanici}/duzenle', [UserController::class, 'edit'])->name('kullanici.edit');
        Route::put('/kullanicilar/{kullanici}', [UserController::class, 'update'])->name('kullanici.update');
    });
    Route::delete('/kullanicilar/{kullanici}', [UserController::class, 'destroy'])->name('kullanici.destroy')->middleware('can:kullanici.delete');

    Route::middleware('can:yetki.manage')->group(function () {
        Route::get('/yetkilendirme', [PermissionManagementController::class, 'index'])->name('yetki.index');
        Route::put('/yetkilendirme/{kullanici}', [PermissionManagementController::class, 'update'])->name('yetki.update');
    });

    Route::get('/roller', [RoleController::class, 'index'])->name('rol.index')->middleware('can:rol.view');
    Route::middleware('can:rol.manage')->group(function () {
        Route::get('/roller/olustur', [RoleController::class, 'create'])->name('rol.create');
        Route::post('/roller', [RoleController::class, 'store'])->name('rol.store');
        Route::get('/roller/{rol}/duzenle', [RoleController::class, 'edit'])->name('rol.edit');
        Route::put('/roller/{rol}', [RoleController::class, 'update'])->name('rol.update');
        Route::delete('/roller/{rol}', [RoleController::class, 'destroy'])->name('rol.destroy');
    });

    // Modül rotaları: routes/modules/*.php (her biri kendi dosyasında, auth+active grubu içinde yüklenir)
    foreach (glob(base_path('routes/modules/*.php')) as $moduleRoutes) {
        require $moduleRoutes;
    }
});
