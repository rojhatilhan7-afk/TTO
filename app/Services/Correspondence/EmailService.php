<?php

namespace App\Services\Correspondence;

use App\Jobs\SendCorrespondenceEmailJob;
use App\Models\AuditLog;
use App\Models\CorrespondenceStatusHistory;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Email;
use App\Models\EmailAccount;
use App\Models\EmailSyncLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmailService
{
    public function resolveProvider(EmailAccount $account): EmailProviderInterface
    {
        if (app()->bound(EmailProviderInterface::class)) {
            return app(EmailProviderInterface::class);
        }

        return match ($account->provider) {
            'gmail_oauth', 'microsoft_graph' => new OAuthEmailProvider(),
            default => new ImapSmtpProvider(),
        };
    }

    /**
     * Gelen e-postayı mükerrer kontrolü (email_account_id + message_id) ile kaydeder.
     */
    public function ingestIncoming(array $payload, ?EmailAccount $account = null): array
    {
        $messageId = trim((string) ($payload['message_id'] ?? ''));
        if ($messageId !== '') {
            $existing = Email::where('email_account_id', $account?->id)
                ->where('message_id', $messageId)
                ->first();
            if ($existing) {
                return ['email' => $existing, 'created' => false];
            }
        }

        $email = DB::transaction(function () use ($payload, $account, $messageId) {
            $email = Email::create([
                'email_account_id' => $account?->id,
                'direction' => 'incoming',
                'message_id' => $messageId ?: '<local-in-'.Str::uuid().'@tto.local>',
                'provider_uid' => $payload['provider_uid'] ?? null,
                'from_address' => $payload['from_address'],
                'from_name' => $payload['from_name'] ?? null,
                'to_addresses' => array_values((array) ($payload['to'] ?? [$account?->email ?? 'tto@local'])),
                'cc_addresses' => array_values((array) ($payload['cc'] ?? [])),
                'bcc_addresses' => [],
                'subject' => $payload['subject'],
                'body_text' => $payload['body_text'] ?? null,
                'body_html' => null, // Güvenilmeyen ham HTML varsayılan olarak saklanmaz; metin güvenli render edilir
                'received_at' => $payload['received_at'] ?? now(),
                'is_read' => false,
                'is_private' => (bool) ($payload['is_private'] ?? false),
                'status' => 'okunmadi',
                'delivery_status' => 'teslim_edildi',
                'assigned_personnel_id' => $payload['assigned_personnel_id'] ?? null,
                'official_correspondence_id' => $payload['official_correspondence_id'] ?? null,
                'project_ref' => $payload['project_ref'] ?? null,
                'event_ref' => $payload['event_ref'] ?? null,
                'created_by' => Auth::id(),
            ]);

            CorrespondenceStatusHistory::log($email, null, 'okunmadi', 'Gelen e-posta kaydedildi');

            return $email;
        });

        return ['email' => $email, 'created' => true];
    }

    /**
     * E-posta hesabını senkronize eder ve email_sync_logs kaydı tutar.
     */
    public function syncAccount(EmailAccount $account): EmailSyncLog
    {
        $log = EmailSyncLog::create([
            'email_account_id' => $account->id,
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $provider = $this->resolveProvider($account);
            $messages = $provider->fetchMessages($account);
            $fetched = 0;
            $skipped = 0;

            foreach ($messages as $msg) {
                $res = $this->ingestIncoming($msg, $account);
                $res['created'] ? $fetched++ : $skipped++;
            }

            $log->update([
                'status' => 'success',
                'fetched_count' => $fetched,
                'skipped_count' => $skipped,
                'finished_at' => now(),
            ]);
            $account->forceFill(['last_synced_at' => now(), 'last_error' => null])->saveQuietly();
        } catch (\Throwable $e) {
            $safeMsg = Str::limit($e->getMessage(), 500);
            $log->update([
                'status' => 'failed',
                'error_message' => $safeMsg,
                'finished_at' => now(),
            ]);
            $account->forceFill(['last_error' => $safeMsg])->saveQuietly();
        }

        return $log;
    }

    /**
     * Giden e-postayı idempotent şekilde kuyruğa alır.
     */
    public function queueSend(Email $email): void
    {
        if ($email->status === 'gonderildi') {
            return; // İdempotent: zaten gönderilmiş e-posta tekrar gönderilmez
        }

        DB::transaction(function () use ($email) {
            $locked = Email::whereKey($email->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'gonderildi') {
                return;
            }
            $prev = $locked->status;
            $locked->update([
                'status' => 'kuyrukta',
                'delivery_status' => 'bekliyor',
                'idempotency_key' => $locked->idempotency_key ?: (string) Str::uuid(),
                'last_error' => null,
            ]);
            CorrespondenceStatusHistory::log($locked, $prev, 'kuyrukta', 'Gönderim kuyruğuna alındı');
        });

        SendCorrespondenceEmailJob::dispatch($email->id);
    }

    /**
     * Kuyruktan çağrılır; gerçek gönderimi yapar, başarısızlıkta kaydı korur.
     */
    public function processSend(Email $email): bool
    {
        $locked = Email::with(['account', 'attachments'])->find($email->id);
        if (! $locked || $locked->status === 'gonderildi') {
            return true; // İdempotent koruma
        }

        $locked->increment('send_attempts');

        if (! $locked->account || ! $locked->account->is_active) {
            $locked->update([
                'status' => 'basarisiz',
                'delivery_status' => 'basarisiz',
                'last_error' => 'Aktif bir e-posta gönderim hesabı seçilmemiş.',
            ]);
            CorrespondenceStatusHistory::log($locked, 'kuyrukta', 'basarisiz', 'Aktif e-posta hesabı yok');

            return false;
        }

        try {
            $provider = $this->resolveProvider($locked->account);
            $result = $provider->sendMessage($locked->account, $locked);

            if ($result['ok']) {
                $locked->update([
                    'status' => 'gonderildi',
                    'delivery_status' => $result['delivery_status'] ?? 'gonderildi',
                    'message_id' => $result['message_id'] ?? $locked->message_id,
                    'sent_at' => now(),
                    'last_error' => null,
                ]);
                CorrespondenceStatusHistory::log($locked, 'kuyrukta', 'gonderildi', 'E-posta gönderildi (teslim/tebligat onayı ayrıdır)');
                AuditLog::record('yazisma', 'update', "E-posta gönderildi: {$locked->subject}", $locked);

                return true;
            }

            $error = $result['error'] ?? 'Gönderim sağlayıcı tarafından reddedildi.';
            $locked->update([
                'status' => 'basarisiz',
                'delivery_status' => 'basarisiz',
                'last_error' => Str::limit($error, 500),
            ]);
            CorrespondenceStatusHistory::log($locked, 'kuyrukta', 'basarisiz', $error);

            return false;
        } catch (\Throwable $e) {
            $error = Str::limit($e->getMessage(), 500);
            $locked->update([
                'status' => 'basarisiz',
                'delivery_status' => 'basarisiz',
                'last_error' => $error,
            ]);
            CorrespondenceStatusHistory::log($locked, 'kuyrukta', 'basarisiz', $error);

            throw $e;
        }
    }

    /**
     * Yüklenen dosyaları mevcut private Document arşivine kaydeder ve e-postaya referansla bağlar (mükerrer kopya yok).
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function attachUploadedFiles(Email $email, array $files, ?int $userId = null): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, Document::ALLOWED_EXTENSIONS, true)) {
                throw new \InvalidArgumentException("İzin verilmeyen dosya uzantısı: .{$ext}");
            }

            $storedPath = $file->storeAs('documents/correspondence/'.now()->format('Y/m'), Str::random(40).'.'.$ext, 'local');
            $originalName = Str::limit(basename($file->getClientOriginalName()), 180, '');

            $doc = Document::create([
                'name' => pathinfo($originalName, PATHINFO_FILENAME) ?: 'Ek Belge',
                'original_name' => $originalName,
                'path' => $storedPath,
                'mime' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
                'extension' => $ext,
                'current_version' => 1,
                'status' => 'aktif',
                'attachable_type' => 'email',
                'attachable_id' => $email->id,
                'uploaded_by' => $userId ?? Auth::id(),
            ]);

            DocumentVersion::create([
                'document_id' => $doc->id,
                'version' => 1,
                'path' => $storedPath,
                'original_name' => $originalName,
                'mime' => $doc->mime,
                'size' => $doc->size,
                'uploaded_by' => $userId ?? Auth::id(),
                'note' => 'E-posta eki olarak yüklendi',
            ]);

            $email->attachments()->syncWithoutDetaching([$doc->id]);
            AuditLog::record('dosya', 'upload', "E-posta eki yüklendi: {$originalName}", $doc);
        }
    }
}
