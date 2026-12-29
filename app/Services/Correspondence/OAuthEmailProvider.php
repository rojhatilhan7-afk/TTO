<?php

namespace App\Services\Correspondence;

use App\Models\Email;
use App\Models\EmailAccount;

/**
 * Gmail API / Microsoft Graph OAuth 2.0 sağlayıcı adaptörü.
 * Kurumun gerçek OAuth istemci kimlikleri ve kullanıcı onayı olmadan bağlantı başarılıymış gibi davranmaz.
 */
class OAuthEmailProvider implements EmailProviderInterface
{
    public function testConnection(EmailAccount $account): array
    {
        $providerName = $account->provider === 'gmail_oauth' ? 'Gmail API (Google OAuth)' : 'Microsoft 365 (Graph OAuth)';

        if ($account->oauth_status !== 'connected' || empty($account->encrypted_oauth_tokens)) {
            return [
                'ok' => false,
                'message' => "{$providerName} yetkilendirmesi tamamlanmamış. OAuth istemci anahtarları ve yetkili token olmadan bağlantı kurulamaz.",
            ];
        }

        return [
            'ok' => false,
            'message' => "{$providerName} için canlı API erişim doğrulaması harici OAuth istemci yapılandırması gerektirir.",
        ];
    }

    public function fetchMessages(EmailAccount $account): array
    {
        throw new \RuntimeException('OAuth hesabı bağlı değil veya harici istemci yapılandırması eksik.');
    }

    public function sendMessage(EmailAccount $account, Email $email): array
    {
        return [
            'ok' => false,
            'delivery_status' => 'basarisiz',
            'error' => 'OAuth hesabı bağlı değil veya harici API istemci anahtarları tanımlanmamış.',
        ];
    }
}
