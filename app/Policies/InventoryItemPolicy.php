<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class InventoryItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('inventory.view');
    }

    public function create(User $user): bool
    {
        return $user->can('inventory.manage');
    }

    public function update(User $user): bool
    {
        return $user->can('inventory.manage');
    }

    public function recordMovement(User $user): bool
    {
        return $user->can('inventory.move');
    }
}
