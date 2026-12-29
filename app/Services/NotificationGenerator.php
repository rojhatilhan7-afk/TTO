<?php

namespace App\Services;

use App\Services\Notifications\CentralNotificationEngine;

/**
 * Geriye dönük uyumluluk köprüsü (Aşama 2.5.2):
 * Eski çağrı noktaları kırılmadan tek merkezi bildirim motoruna yönlendirilir.
 * Böylece aynı olay için çift bildirim üretilmesi kalıcı olarak engellenir.
 */
class NotificationGenerator
{
    public function __construct(private CentralNotificationEngine $engine) {}

    public function run(): int
    {
        $stats = $this->engine->run();

        return (int) ($stats['created'] ?? 0);
    }

    /** @return array<int, array<string, mixed>> */
    public function collect(): array
    {
        return [];
    }
}
