<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\UserSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gerçek zamanlı oturum aktivite güncellemesi ve 403 yetkisiz erişim kaydı.
 */
class TrackUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        if (! $user) {
            return $response;
        }

        $module = $this->resolveModule($request->path());

        // 403 Yetkisiz erişim girişimini güvenlik olaylarına kaydet
        if ($response->getStatusCode() === 403) {
            AuditLog::record(
                $module,
                'access_denied',
                "Yetkisiz erişim girişimi: {$request->method()} /{$request->path()}",
                null,
                null,
                ['path' => '/'.$request->path(), 'method' => $request->method()],
                'reddedildi'
            );
        }

        // Oturum canlı aktivitesini güncelle (user_sessions tablosu varsa)
        if ($request->hasSession() && Schema::hasTable('user_sessions')) {
            $sid = $request->session()->getId();
            $ua = UserSession::parseUserAgent($request->userAgent());
            $session = UserSession::where('session_id', $sid)->where('user_id', $user->id)->first();

            if ($session) {
                $session->update([
                    'last_activity_at' => now(),
                    'current_module' => $request->is('denetim/heartbeat') ? $session->current_module : $module,
                    'current_url' => $request->is('denetim/heartbeat') ? $session->current_url : '/'.ltrim($request->path(), '/'),
                    'status' => 'online',
                ]);
            } elseif (! $request->is('cikis')) {
                UserSession::create([
                    'session_id' => $sid,
                    'user_id' => $user->id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'browser' => $ua['browser'],
                    'os' => $ua['os'],
                    'device_type' => $ua['device_type'],
                    'current_module' => $module,
                    'current_url' => '/'.ltrim($request->path(), '/'),
                    'logged_in_at' => now(),
                    'last_activity_at' => now(),
                    'status' => 'online',
                ]);
            }
        }

        return $response;
    }

    private function resolveModule(string $path): string
    {
        $first = explode('/', trim($path, '/'))[0] ?? 'genel';

        return match ($first) {
            'demirbaslar' => 'demirbas',
            'egitim' => 'egitim',
            'destek' => 'destek',
            'girisimcilik' => 'girisimcilik',
            'usi' => 'usi',
            'fsmh' => 'fsmh',
            'projeler' => 'proje',
            'yazisma' => 'yazisma',
            'personel' => 'personel',
            'stajyerler' => 'stajyer',
            'dosyalar' => 'dosya',
            'veri-aktarimi' => 'aktarim',
            'belge-studyosu' => 'studyo',
            'hesaplama-merkezi' => 'hesaplama',
            'denetim' => 'denetim',
            'raporlar' => 'rapor',
            'kullanicilar', 'yetkilendirme', 'roller' => 'kullanici',
            default => $first ?: 'dashboard',
        };
    }
}
