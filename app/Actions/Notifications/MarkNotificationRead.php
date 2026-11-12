<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Models\User;
use App\Services\Notifications\NotificationInbox;

final class MarkNotificationRead
{
    public function __construct(private readonly NotificationInbox $inbox) {}

    public function handle(User $user, ?string $id): void
    {
        $query = $this->inbox->relevant($user);
        if ($id !== null) {
            $notification = $query->whereKey($id)->firstOrFail();
            $notification->markAsRead();

            return;
        }
        $query->whereNull('read_at')->update(['read_at' => now()]);
    }
}
