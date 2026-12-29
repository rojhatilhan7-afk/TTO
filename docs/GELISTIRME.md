# TTO Management — Geliştirme Kuralları (modül yazarları için)

Laravel 13 / PHP 8.3 / MySQL 8 / Bootstrap 5 / Vite. Dil: **Türkçe** (arayüz, doğrulama mesajları, flash mesajları).
Her şey Docker içinde çalışır. Host'ta php/composer YOK.

## Komutlar (PowerShell, proje kökünden)
- Artisan: `docker exec tto_app php artisan <komut>`
- Composer: `docker exec tto_app composer <komut>`
- Testler: `docker exec tto_app php artisan test --filter=<Ad>` (sqlite :memory: kullanır, MySQL'e dokunmaz)
- Frontend build gerekmez (yalnızca yeni JS/CSS gerekirse `npm run build` host'ta).
- **Migrate:** başkaları aynı anda çalışıyor. YALNIZCA kendi migration dosyalarını çalıştırın:
  `docker exec tto_app php artisan migrate --path=database/migrations/<dosya>.php`
  Asla `migrate:fresh`, `migrate:reset`, `db:wipe` çalıştırmayın. Mevcut migration dosyalarını düzenlemeyin (yeni migration ekleyin).
- Uygulama: http://localhost:8000 — giriş: admin@tto.local / Tto12345! (Super Admin)

## Mimari (hazır olanlar — KULLANIN, yeniden yazmayın)
- Layout: `@extends('layouts.app')`, `@section('title','…')`, isteğe bağlı `@section('breadcrumb')` (`<li class="breadcrumb-item">` öğeleri), `@section('content')`. Örnek sayfalar: `resources/views/kullanici/index.blade.php`, `form.blade.php`, `log/index.blade.php`.
- Blade bileşenleri: `<x-page-header title subtitle><x-slot:actions>…</x-slot:actions></x-page-header>`, `<x-stat-card icon label value tone hint href>`, `<x-badge tone="success|warning|danger|info|primary|secondary">`, `<x-empty icon title text>`, `<x-delete-form :action message>`, `<x-field name label type=text|email|number|date|textarea|select|checkbox|password :value :options required col help prefix suffix step>` (old()/hata gösterimi dahil).
- CSS sınıfları: `.card`, `.table table-modern table-hover` (`.table-responsive` içinde), `.filter-bar`, `.badge-soft tone-*`, `.meta-list` (dl), `.section-title`, `.timeline`, `.stat-icon tone-*`, `.chart-box`. **Renk sabitlemeyin**; yalnızca `var(--tto-*)` değişkenleri (Light/Dark uyumu için). Bootstrap `bg-white`, `text-dark`, `bg-light` KULLANMAYIN (dark mod bozulur) — `style="background:var(--tto-surface-2)"` kullanın.
- Grafik: `<canvas data-chart='{{ json_encode([...]) }}'>` (Chart.js config: `type`, `data`), bir `.chart-box` içinde. Tema değişince otomatik yeniden çizilir.
- Onay: form'a `data-confirm="mesaj"` (modal açılır). Flash: `->with('success'|'error'|'warning', 'mesaj')`.
- Tablo + filtre + sayfalama deseni: `filter-bar` form (GET) + `table-modern` + `{{ $items->links() }}` (Bootstrap5 pager).

## Yetki (backend zorunlu)
- Anahtarlar `app/Support/PermissionCatalog.php` içinde (stok.view/create/update/delete/move, demirbas.view/create/update/delete/assign, personel.view/create/update/delete/sensitive, stajyer.*, veri.view/create/update/delete/import/export/manage, dosya.view/upload/download/update/delete, rapor.view/export …). Eksik yetki gerekirse katalogu genişletin ve `docker exec tto_app php artisan db:seed --class=RolePermissionSeeder` çalıştırın (idempotent).
- Rotalarda `->middleware('can:stok.create')`, controller içinde kayıt bazlı kontrol gerekirse `$this->authorize('stok.update')`, Blade'de `@can('stok.update')`.
- **Her state-değiştiren route için** uygun `can:` middleware'i ŞART. Bunu yetki testiyle doğrulayın (yetkisiz rol 403 almalı).

## Rotalar
- Kendi dosyanız: `routes/modules/<modul>.php` (web.php bunları `auth` + `active` grubu içinde otomatik `require` eder; dosyada `Route::middleware('can:…')` / `Route::prefix(...)->name(...)` kullanın, `use` satırlarını dosya başında yazın; dosya `<?php` ile başlar).
- Route isimleri `config/menu.php` ile **birebir** uyumlu olmalı (sidebar bu isimleri kullanır): `stok.index|create|store|show|edit|update|destroy`, `stok.hareketler`, `stok.depolar.index`; `demirbas.index`, `demirbas.zimmetler`, `demirbas.bakimlar`; `personel.index`; `stajyer.index`, `stajyer.devam`, `stajyer.takvim`; `veri.index`; `dosya.index`; `rapor.index`. Menüde olmayan ek rotalar serbest. Route-model-binding parametre adlarını kendiniz seçin.
- URL'ler Türkçe, kebab-case: `/stok`, `/demirbaslar`, `/personel`, `/stajyerler`, `/veri`, `/dosyalar`, `/raporlar`.

## Veri / model
- Her modelde `use App\Models\Concerns\Auditable;` (otomatik işlem geçmişi: create/update/delete). `public static string $auditModule = 'stok';`. Hassas alanları `protected array $auditExclude` ile dışlayın.
- Özel işlemler için `AuditLog::record($module, $action, $description, $model, $old, $new)` (action: create|update|delete|stock_in|stock_out|transfer|count|adjust|assign|return|upload|download|archive|import|export|restore).
- Para/miktar: `decimal`. Sorgularda `like` için kullanıcı girdisi parametre bağlama ile gider (Eloquent); ham SQL'e girdi koymayın.
- Çok adımlı/eşzamanlı işlemler: `DB::transaction` + `lockForUpdate()`.
- Migration adları: kendi öneklerinizi kullanın (aşağıda). Mevcut kullanıcı verilerini bozmayın.
- Silme: bağlı kayıt varsa engelleyin ve anlamlı hata mesajı verin (FK ihlali 500 olmasın).

## Global arama & bildirim kancaları (config/search.php, config/alerts.php zaten hazır)
- Modelinizde: `public static function globalSearch(string $q): array` → `[['title'=>…,'subtitle'=>…,'url'=>route(...)], …]` (en çok 5, gerçek sorgu).
- Bildirim üreten modellerde: `public static function notificationAlerts(): array` → `[['key'=>'stok-kritik-12-2026W52','title'=>…,'body'=>…,'tone'=>'danger','icon'=>'bi-exclamation-triangle','url'=>route(...),'permission'=>'stok.view'], …]` (key tekrar bildirimi önler; periyodik uyarılar için key'e tarih/hafta ekleyin).

## Dosya depolama
- Yalnızca `Storage::disk('local')` (storage/app/private). `public` disk ve `storage:link` KULLANMAYIN. Dosyalar controller üzerinden yetki kontrolüyle akıtılır (`Storage::disk('local')->download/response`).
- Yüklemede MIME + uzantı beyaz listesi, boyut limiti (varsayılan 20MB), orijinal adı sanitize edin, depolama adı rastgele (hash).

## Paketler (kurulu / kurulacak)
`barryvdh/laravel-dompdf` (PDF: `Pdf::loadView`), `bacon/bacon-qr-code` (QR SVG: `BaconQrCode\Writer` + `ImageRenderer(new RendererStyle(240), new SvgImageBackEnd())`), `openspout/openspout` (xlsx/csv okuma-yazma, v4 API). Başka paket eklemeniz gerekirse `docker exec tto_app composer require …`.
DomPDF'te Türkçe karakterler için `DejaVu Sans` font-family kullanın.

## Test
- `tests/Feature/<Modul>/…Test.php`, `use Illuminate\Foundation\Testing\RefreshDatabase;`. Setup'ta `$this->seed(RolePermissionSeeder::class)`. Yardımcı: `tests/Concerns/CreatesUsers.php` (`$this->userWithRole('yonetici')`, `$this->actingAsRole('goruntuleme')`).
- Zorunlu: CRUD, form doğrulama, yetki (yetkisiz 403 / yetkili 200), iş kuralları (ör. yetersiz stok), bütünlük.
- Mevcut testleri silmeyin/gizlemeyin. Bitirmeden ilgili testler + modül sayfalarının gerçekten açıldığı (HTTP 200) doğrulanmalı.
- Sayfaları tarayıcı yerine `docker exec tto_app php artisan test` ve gerekirse `Invoke-WebRequest` ile kontrol edin (oturum gerektirir; testlerde `actingAs` kullanın).

## Migration önek aralıkları
- Çekirdek (hazır): `2026_12_28_10xxxx`, `2026_12_28_110000_create_personnel_table` (personnel + personnel_position_histories — HAZIR, Personnel modeli de hazır; Personel agent'ı genişletir).
- Stok + Demirbaş: `2026_12_28_12xxxx`
- Personel + Stajyer ek tabloları: `2026_12_28_13xxxx`
- Veri + Dosya: `2026_12_28_14xxxx`
- Rapor/diğer: `2026_12_28_15xxxx`

## Modeller arası sözleşmeler
- `App\Models\Personnel` (tablo `personnel`), `App\Models\Asset` (tablo `assets`, `personnel_id` nullable FK = mevcut zimmetli personel), `App\Models\StockItem`, `App\Models\Intern` (tablo `interns`, `supervisor_id` → personnel), `App\Models\Document` (tablo `documents`, nullable morph `attachable_type/attachable_id`; morph alias'ları: `personel`→Personnel, `stajyer`→Intern, `demirbas`→Asset), `App\Models\DataRecord`.
- Personel profili zimmetli demirbaşları `Asset::where('personnel_id', …)` ile, ilişkili belgeleri `Document` ile (sınıf yoksa/boşsa boş durum gösterin) listeler; Document modülü `dosya.index?attachable_type=personel&attachable_id=5` filtresini desteklemeli.

## Dürüstlük kuralı
Tamamlanmayan şeyi tamamlanmış gibi raporlamayın; sahte/demo rakam göstermeyin (boşsa boş durum bileşeni).
