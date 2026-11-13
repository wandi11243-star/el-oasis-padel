<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AcademyClass;
use App\Models\User;

class AcademyClassPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('academy.access');
    }

    public function teach(User $user, AcademyClass $class): bool
    {
        return $user->can('academy.manage') || ($user->can('academy.teach') && $class->coach_user_id === $user->id);
    }
}
