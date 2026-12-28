<?php

declare(strict_types=1);

namespace App\Services\Members;

use App\Models\Member;
use App\Models\MembershipPeriod;

final class MemberMetricsService
{
    public function __construct(private readonly MemberPackageService $packages) {}

    /** @return array{total: int, active: int, sales_this_month: int, remaining_hours: int} */
    public function summary(): array
    {
        $active = MembershipPeriod::query()->where('hours', '>', 0)
            ->whereDate('period_start', '<=', today()->toDateString())
            ->whereDate('period_end', '>=', today()->toDateString())->get(['id', 'hours']);
        $used = $this->packages->usedFor($active->pluck('id'));

        return [
            'total' => Member::query()->count(),
            'active' => Member::query()->active()->count(),
            'sales_this_month' => (int) MembershipPeriod::query()->where('is_paid', true)
                ->whereBetween('created_at', [today()->startOfMonth(), today()->endOfMonth()->endOfDay()])->sum('amount'),
            'remaining_hours' => (int) $active->sum(fn (MembershipPeriod $p): int => max(0, $p->hours - ($used[$p->id] ?? 0))),
        ];
    }
}
