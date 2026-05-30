<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SystemNotification extends Notification
{
    use Queueable;

    protected $title;
    protected $message;
    protected $action_url;
    protected $type;
    protected $tenant_id;

    /**
     * Create a new notification instance.
     */
    public function __construct($title, $message, $action_url = null, $type = 'info', $tenant_id = null)
    {
        $this->title = $title;
        $this->message = $message;
        $this->action_url = $action_url;
        $this->type = $type;
        $this->tenant_id = $tenant_id;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [\App\Notifications\Channels\TenantDatabaseChannel::class];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'action_url' => $this->action_url,
            'type' => $this->type,
            'tenant_id' => $this->tenant_id ?? ($notifiable->tenant_id ?? null),
        ];
    }
}
