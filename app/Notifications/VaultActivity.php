<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * One in-app notification (bell menu + /notifications page).
 * Saved to the "notifications" table through Laravel's database channel.
 */
class VaultActivity extends Notification
{
    public function __construct(
        public string $icon,
        public string $title,
        public string $body,
        public string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'icon' => $this->icon,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
        ];
    }
}
