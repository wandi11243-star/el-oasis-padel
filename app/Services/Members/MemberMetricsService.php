<?php

declare(strict_types=1);

namespace App\Services\Members;

use App\Models\Member;

final class MemberMetricsService
{
    /** @return array{total: int, active: int, potential: int} */
    public function summary(): array
    {
        return ['total' => Member::query()->count(), 'active' => Member::query()->active()->count(),
            'potential' => (int) Member::query()->active()->sum('monthly_fee')];
    }
}
