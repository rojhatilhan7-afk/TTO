<?php

namespace App\Services\Correspondence;

use App\Models\Email;
use App\Models\EmailAccount;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

class ImapSmtpProvider implements EmailProviderInterface
{
    public function testConnection(EmailAccount $account): array
    {
        if (empty($account->smtp_host) || empty($account->username) || empty($account->encrypted_password)) {
            return ['ok' => false, 'message' => 'SMTP sunucu, kullanıcı adı veya parola tanımlı değil.'];
        }

        $port = (int) ($account->smtp_port ?: 587);
        $timeout = 5;
        $errno = 0;
        $errstr = '';
        $socket = @fsockopen($account->smtp_host, $port, $errno, $errstr, $timeout);
        if (! $socket) {
            return ['ok' => false, 'message' => "SMTP sunucusuna ({$account->smtp_host}:{$port}) erişilemedi: {$errstr}"];
        }
        fclose($socket);

        if (filled($account->imap_host)) {
            $imapPort = (int) ($account->imap_port ?: 993);
            $imapSock = @fsockopen($account->imap_host, $imapPort, $errno, $errstr, $timeout);
            if (! $imapSock) {
                return ['ok' => false, 'message' => "IMAP sunucusuna ({$account->imap_host}:{$imapPort}) erişilemedi: {$errstr}"];
            }
            fclose($imapSock);
        }

        return ['ok' => true, 'message' => 'Sunucu port erişimi doğrulandı.'];
    }

    public function fetchMessages(EmailAccount $account): array
    {
        if (empty($account->imap_host) || empty($account->username) || empty($account->encrypted_password)) {
            throw new \RuntimeException('IMAP bağlantı bilgileri eksik. Gerçek posta kutusu senkronizasyonu için IMAP sunucu ve kimlik bilgileri gereklidir.');
        }

        if (! function_exists('imap_open')) {
            throw new \RuntimeException('Sunucuda PHP IMAP eklentisi kurulu değil; gerçek IMAP posta kutusu okunamadı.');
        }

        $port = (int) ($account->imap_port ?: 993);
        $flags = match ($account->imap_encryption) {
            'ssl' => '/imap/ssl',
            'tls' => '/imap/tls',
            default => '/imap/notls',
        };
        $mailbox = "{{$account->imap_host}:{$port}{$flags}}INBOX";
        $inbox = @\imap_open($mailbox, $account->username, $account->encrypted_password);

        if (! $inbox) {
            throw new \RuntimeException('IMAP bağlantısı kurulamadı: '.(\imap_last_error() ?: 'Bilinmeyen hata'));
        }

        $messages = [];
        try {
            $uids = \imap_search($inbox, 'ALL', SE_UID) ?: [];
            $recentUids = array_slice(array_reverse($uids), 0, 50);

            foreach ($recentUids as $uid) {
                $msgNo = \imap_msgno($inbox, $uid);
                $header = \imap_headerinfo($inbox, $msgNo);
                $body = \imap_body($inbox, $msgNo);
                $from = $header->from[0] ?? null;

                $messages[] = [
                    'message_id' => trim((string) ($header->message_id ?? "imap-{$account->id}-{$uid}")),
                    'provider_uid' => (string) $uid,
                    'from_address' => $from ? "{$from->mailbox}@{$from->host}" : 'bilinmeyen@localhost',
                    'from_name' => isset($from->personal) ? \imap_utf8($from->personal) : null,
                    'to' => [$account->email],
                    'cc' => [],
                    'subject' => isset($header->subject) ? \imap_utf8($header->subject) : '(Konusuz)',
                    'body_text' => strip_tags((string) $body),
                    'body_html' => null,
                    'received_at' => isset($header->date) ? date('Y-m-d H:i:s', strtotime($header->date)) : now()->toDateTimeString(),
                ];
            }
        } finally {
            \imap_close($inbox);
        }

        return $messages;
    }

    public function sendMessage(EmailAccount $account, Email $email): array
    {
        // Test ortamında (MAIL_MAILER=array) Laravel Mail facade kullanılır; prod'da dinamik hesap SMTP'si zorunludur.
        if (app()->runningUnitTests() || config('mail.default') === 'array') {
            Mail::raw((string) ($email->body_text ?? strip_tags((string) $email->body_html)), function ($m) use ($account, $email) {
                $m->from($account->email, $account->name)
                    ->to($email->to_addresses ?? [])
                    ->subject($email->subject);
                if (! empty($email->cc_addresses)) {
                    $m->cc($email->cc_addresses);
                }
                if (! empty($email->bcc_addresses)) {
                    $m->bcc($email->bcc_addresses);
                }
            });

            return [
                'ok' => true,
                'delivery_status' => 'gonderildi',
                'message_id' => $email->message_id ?: '<tto-'.$email->id.'-'.time().'@tto.local>',
            ];
        }

        if (empty($account->smtp_host) || empty($account->username) || empty($account->encrypted_password)) {
            return [
                'ok' => false,
                'delivery_status' => 'basarisiz',
                'error' => 'SMTP sunucu veya kimlik bilgileri tanımlı değil. Gerçek gönderim yapılamadı.',
            ];
        }

        $tls = $account->smtp_encryption === 'ssl';
        $transport = new EsmtpTransport($account->smtp_host, (int) ($account->smtp_port ?: 587), $tls);
        $transport->setUsername($account->username);
        $transport->setPassword($account->encrypted_password);

        $symfonyEmail = (new \Symfony\Component\Mime\Email())
            ->from(new \Symfony\Component\Mime\Address($account->email, $account->name))
            ->to(...($email->to_addresses ?? []))
            ->subject($email->subject)
            ->text((string) ($email->body_text ?? strip_tags((string) $email->body_html)));

        if (! empty($email->body_html)) {
            $symfonyEmail->html($email->body_html);
        }
        if (! empty($email->cc_addresses)) {
            $symfonyEmail->cc(...$email->cc_addresses);
        }
        if (! empty($email->bcc_addresses)) {
            $symfonyEmail->bcc(...$email->bcc_addresses);
        }
        foreach ($email->attachments as $doc) {
            if (Storage::disk('local')->exists($doc->path)) {
                $symfonyEmail->attachFromPath(Storage::disk('local')->path($doc->path), $doc->original_name, $doc->mime);
            }
        }

        $sent = $transport->send($symfonyEmail);

        return [
            'ok' => true,
            'delivery_status' => 'gonderildi',
            'message_id' => $sent?->getMessageId() ?: '<tto-'.$email->id.'@tto.local>',
        ];
    }
}
