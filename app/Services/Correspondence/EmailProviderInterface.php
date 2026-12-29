<?php

namespace App\Services\Correspondence;

use App\Models\Email;
use App\Models\EmailAccount;

/**
 * Sağlayıcıdan bağımsız kurumsal e-posta arayüzü.
 * IMAP/SMTP, Gmail OAuth, Microsoft Graph veya özel sağlayıcılar bu sözleşmeyi uygular.
 */
interface EmailProviderInterface
{
    /** @return array{ok: bool, message: string} */
    public function testConnection(EmailAccount $account): array;

    /**
     * Sağlayıcıdan yeni gelen mesajları çeker.
     *
     * @return array<int, array{message_id: string, provider_uid?: string, from_address: string, from_name?: string, to: array, cc?: array, subject: string, body_text?: string, body_html?: string, received_at?: string}>
     */
    public function fetchMessages(EmailAccount $account): array;

    /**
     * Gerçek gönderim yapar. Teslim/tebligat onayı üretmez; yalnızca gönderim sonucu döner.
     *
     * @return array{ok: bool, delivery_status: string, message_id?: string, error?: string}
     */
    public function sendMessage(EmailAccount $account, Email $email): array;
}
