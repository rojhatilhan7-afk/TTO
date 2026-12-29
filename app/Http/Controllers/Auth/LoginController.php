<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\UserSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Çok fazla başarısız deneme. Lütfen {$seconds} saniye sonra tekrar deneyin.",
            ]);
        }

        if (! Auth::attempt(array_merge($credentials, ['is_active' => true]), $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            AuditLog::record(
                'kullanici',
                'login_failed',
                "Başarısız giriş denemesi: {$credentials['email']}",
                null,
                null,
                ['email' => $credentials['email']],
                'basarisiz'
            );
            throw ValidationException::withMessages(['email' => 'E-posta veya parola hatalı ya da hesap pasif.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        if (Schema::hasTable('user_sessions')) {
            $ua = UserSession::parseUserAgent($request->userAgent());
            UserSession::create([
                'session_id' => $request->session()->getId(),
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'browser' => $ua['browser'],
                'os' => $ua['os'],
                'device_type' => $ua['device_type'],
                'current_module' => 'dashboard',
                'current_url' => '/dashboard',
                'logged_in_at' => now(),
                'last_activity_at' => now(),
                'status' => 'online',
            ]);
        }
        AuditLog::record('kullanici', 'login', $user->name.' oturum açtı', $user);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($user = Auth::user()) {
            if (Schema::hasTable('user_sessions') && $request->hasSession()) {
                UserSession::where('session_id', $request->session()->getId())
                    ->where('user_id', $user->id)
                    ->update(['logged_out_at' => now(), 'status' => 'cikis_yapmis']);
            }
            AuditLog::record('kullanici', 'logout', $user->name.' oturumu kapattı', $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
