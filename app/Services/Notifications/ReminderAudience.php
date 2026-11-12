<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Models\User;

final class ReminderAudience
{
    public function member(User $user): bool
    {
        return $user->is_active && $user->can('member.view') && $user->can('member.renew');
    }

    public function reservation(User $user): bool
    {
        return $user->is_active && $user->can('reservation.view') && $user->can('reservation.update');
    }
}
