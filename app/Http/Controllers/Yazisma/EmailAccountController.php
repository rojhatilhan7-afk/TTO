<?php

namespace App\Http\Controllers\Yazisma;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CorrespondenceSetting;
use App\Models\EmailAccount;
use App\Services\Correspondence\EmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailAccountController extends Controller
{
    public function index()
    {
        $accounts = EmailAccount::with(['syncLogs' => fn ($q) => $q->limit(3)])->orderBy('name')->get();
        $settings = CorrespondenceSetting::current();

        return view('yazisma.hesaplar.index', compact('accounts', 'settings'));
    }

    public function create()
    {
        return view('yazisma.hesaplar.form', [
            'account' => new EmailAccount(['provider' => 'imap_smtp', 'imap_port' => 993, 'imap_encryption' => 'ssl', 'smtp_port' => 587, 'smtp_encryption' => 'tls', 'is_active' => true, 'sync_interval_minutes' => 15]),
            'providers' => EmailAccount::providers(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        if (filled($request->input('password'))) {
            $data['encrypted_password'] = $request->input('password');
        }
        EmailAccount::create($data);

        return redirect()->route('yazisma.hesaplar.index')->with('success', 'E-posta hesabı kaydedildi. Bağlantı testi yapmadan canlı senkronizasyon aktif sayılmaz.');
    }

    public function edit(EmailAccount $hesap)
    {
        return view('yazisma.hesaplar.form', [
            'account' => $hesap,
            'providers' => EmailAccount::providers(),
        ]);
    }

    public function update(Request $request, EmailAccount $hesap): RedirectResponse
    {
        $data = $this->validated($request, $hesap);
        if (filled($request->input('password'))) {
            $data['encrypted_password'] = $request->input('password');
        }
        $hesap->update($data);

        return redirect()->route('yazisma.hesaplar.index')->with('success', 'E-posta hesabı güncellendi.');
    }

    public function destroy(EmailAccount $hesap): RedirectResponse
    {
        if ($hesap->emails()->exists()) {
            return back()->with('error', 'Bu hesaba bağlı e-posta kayıtları bulunduğu için silinemez. Hesabı pasif duruma alabilirsiniz.');
        }
        $hesap->delete();

        return redirect()->route('yazisma.hesaplar.index')->with('success', 'E-posta hesabı silindi.');
    }

    public function test(EmailAccount $hesap, EmailService $emailService): RedirectResponse
    {
        $result = $emailService->resolveProvider($hesap)->testConnection($hesap);
        $hesap->forceFill(['last_error' => $result['ok'] ? null : $result['message']])->saveQuietly();
        AuditLog::record('yazisma', 'update', "E-posta hesap bağlantı testi ({$hesap->email}): ".($result['ok'] ? 'Başarılı' : 'Başarısız'), $hesap);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function sync(EmailAccount $hesap, EmailService $emailService): RedirectResponse
    {
        if (! $hesap->is_active) {
            return back()->with('error', 'Pasif hesap senkronize edilemez.');
        }

        $log = $emailService->syncAccount($hesap);

        if ($log->status === 'success') {
            return back()->with('success', "Senkronizasyon tamamlandı: {$log->fetched_count} yeni, {$log->skipped_count} mevcut e-posta.");
        }

        return back()->with('error', 'Senkronizasyon başarısız: '.($log->error_message ?: 'Bilinmeyen hata'));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $this->authorize('correspondence.settings');
        $data = $request->validate([
            'incoming_prefix' => ['required', 'string', 'max:30'],
            'outgoing_prefix' => ['required', 'string', 'max:30'],
            'expected_prefix' => ['required', 'string', 'max:30'],
            'official_outgoing_prefix' => ['required', 'string', 'max:30'],
            'include_year' => ['required', 'boolean'],
            'sequence_padding' => ['required', 'integer', 'min:3', 'max:8'],
            'reminder_days_before' => ['required', 'integer', 'min:1', 'max:30'],
            'reminder_interval_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'stale_days' => ['required', 'integer', 'min:1', 'max:90'],
            'e_signature_provider' => ['nullable', 'string', 'max:80'],
            'kep_provider' => ['nullable', 'string', 'max:80'],
            'uets_provider' => ['nullable', 'string', 'max:80'],
            'numbering_note' => ['nullable', 'string', 'max:1000'],
        ]);

        CorrespondenceSetting::current()->update($data);

        return back()->with('success', 'Evrak numaralandırma ve hatırlatma ayarları güncellendi.');
    }

    private function validated(Request $request, ?EmailAccount $account = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:email_accounts,email'.($account ? ",{$account->id}" : '')],
            'provider' => ['required', 'in:imap_smtp,gmail_oauth,microsoft_graph,custom'],
            'imap_host' => ['nullable', 'string', 'max:190'],
            'imap_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'imap_encryption' => ['nullable', 'in:ssl,tls,none'],
            'smtp_host' => ['nullable', 'string', 'max:190'],
            'smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'username' => ['nullable', 'string', 'max:190'],
            'is_active' => ['required', 'boolean'],
            'sync_interval_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
        ]);
    }
}
