<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AlertNotification extends Notification
{
    public function __construct(public array $payload) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** payload: key, title, body?, tone, icon, url, permission */
    public function toArray(object $notifiable): array
    {
        return $this->payload;
    }
}
