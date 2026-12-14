<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Channels\DatabaseChannel as LaravelDatabaseChannel;
use Illuminate\Support\Str;

class TenantDatabaseChannel extends LaravelDatabaseChannel
{
    /**
     * Send the given notification.
     *
     * @param  mixed  $notifiable
     * @param  \Illuminate\Notifications\Notification  $notification
     * @return \Illuminate\Database\Eloquent\Model
     */
    public function send($notifiable, Notification $notification)
    {
        $data = $this->getData($notifiable, $notification);

        return $notifiable->notifications()->create([
            'id' => $notification->id ?: (string) Str::uuid(),
            'type' => get_class($notification),
            'data' => $data,
            'read_at' => null,
            'tenant_id' => $data['tenant_id'] ?? $notifiable->tenant_id,
        ]);
    }
}
