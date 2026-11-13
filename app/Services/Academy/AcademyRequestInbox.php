<?php

declare(strict_types=1);

namespace App\Services\Academy;

use App\Models\AcademyPackage;
use App\Models\AcademyRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class AcademyRequestInbox
{
    /** @param array<string,mixed> $filters
     * @return LengthAwarePaginator<int, array<string,mixed>>
     */
    public function page(User $by, array $filters): LengthAwarePaginator
    {
        $query = AcademyRequest::query()->when(! $by->canAny(['academy.view', 'academy.manage']), fn ($q) => $q->where('created_by', $by->id));
        $query->when(($filters['request_status'] ?? 'all') !== 'all', fn ($q) => $q->where('status', $filters['request_status']));
        if ($search = trim((string) ($filters['request_q'] ?? ''))) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%'));
        }
        $page = $query->latest('id')->paginate(20)->withQueryString();
        $packages = AcademyPackage::query()->whereIn('id', $page->getCollection()->pluck('package_id')->filter())->get()->keyBy('id');

        return $page->through(fn (AcademyRequest $request): array => $this->row($by, $request, $packages->get($request->package_id)));
    }

    /** @return array<string,mixed> */
    private function row(User $by, AcademyRequest $request, ?AcademyPackage $package): array
    {
        return $request->toArray() + ['whatsapp_contact' => app(AcademyProspectContact::class)->for($by, $request, $package)];
    }
}
