<?php

use Illuminate\Support\Facades\Route;

/*
 * Stok Yönetimi modülü Aşama 2.1 kapsamında aktif sistemden kaldırılmıştır.
 * Veritabanı tabloları, geçmiş kayıtlar ve audit loglar korunur; web erişimi engellenir.
 */
Route::any('/stok/{any?}', fn () => abort(403, 'Stok Yönetimi modülü aktif sistemden kaldırılmıştır.'))
    ->where('any', '.*')
    ->name('stok.deactivated');

Route::any('/stok-hareketleri/{any?}', fn () => abort(403, 'Stok Yönetimi modülü aktif sistemden kaldırılmıştır.'))
    ->where('any', '.*');
