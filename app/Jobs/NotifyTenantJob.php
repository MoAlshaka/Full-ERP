<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyTenantJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $tenantId,
        public string $title,
        public string $message,
        public ?string $actionUrl = null,
        public string $type = 'info'
    ) {}

    public function handle(): void
    {
        User::where('tenant_id', $this->tenantId)
            ->each(function (User $user) {
                $user->notify(new SystemNotification(
                    $this->title,
                    $this->message,
                    $this->actionUrl,
                    $this->type,
                    $this->tenantId
                ));
            });
    }
}
