<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Actions\Members\DeleteMember;
use App\Actions\Members\RegisterMember;
use App\Actions\Members\RenewMember;
use App\Actions\Members\UpdateMember;
use App\Exports\Sheets\MembersSheet;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Member;
use App\Models\MembershipPeriod;
use App\Models\User;
use App\Services\Customers\CustomerActivityService;
use App\Services\Members\MemberMetricsService;
use App\Services\Members\MemberPackageService;
use App\Settings\ClubSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MemberController extends Controller
{
    public function index(Request $request, ClubSettings $settings, MemberMetricsService $metrics, CustomerActivityService $activity, MemberPackageService $packages): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['newest', 'visits', 'play_minutes', 'last_visit'])],
        ]);
        $term = $filters['q'] ?? null;
        $sort = $filters['sort'] ?? 'newest';
        $phone = $term ? Customer::normalizePhone($term) : null;

        // Hanya satu halaman yang diambil; urutan & pencarian dikerjakan database.
        $members = Member::query()->select('members.*')
            ->join('customers', 'customers.id', '=', 'members.customer_id')
            ->leftJoinSub($activity->aggregate(), 'activity', 'activity.customer_id', '=', 'members.customer_id')
            ->addSelect(['activity.visits', 'activity.play_minutes', 'activity.first_visit', 'activity.last_visit'])
            ->with(['customer', 'periods' => fn ($q) => $q->orderByDesc('id')])
            ->when($term, fn ($q) => $q->where(fn ($w) => $w
                ->where('customers.name', 'like', "%{$term}%")
                ->when($phone !== null && strlen($phone) >= 4, fn ($w2) => $w2->orWhere('customers.phone', 'like', "%{$phone}%"))))
            ->when($sort !== 'newest', fn ($q) => $q->orderByDesc('activity.'.$sort))
            ->orderByDesc('members.id')
            ->paginate(25)->withQueryString();
        $coaches = $activity->coaches(array_values(array_unique(array_map(fn (Member $member): int => $member->customer_id, $members->items()))));
        $used = $packages->usedFor(collect($members->items())->flatMap(fn (Member $member) => $member->periods->pluck('id')));
        $today = today()->toDateString();

        $members->through(fn (Member $member): array => [
            'id' => $member->id, 'customer_id' => $member->customer_id,
            'name' => $member->customer->name, 'phone' => $member->customer->phone,
            'start_date' => $member->start_date->toDateString(),
            'end_date' => $member->end_date->toDateString(), 'is_active' => $member->isActive(),
            'periods' => $member->periods->map(fn (MembershipPeriod $period): array => [
                'id' => $period->id, 'period_start' => $period->period_start->toDateString(),
                'period_end' => $period->period_end->toDateString(), 'amount' => $period->amount,
                'hours' => $period->hours, 'discount_percent' => $period->discount_percent,
                'used_hours' => $used[$period->id] ?? 0,
                'is_current' => $period->hours > 0 && $period->period_start->toDateString() <= $today && $period->period_end->toDateString() >= $today,
                'kind' => $period->kind, 'is_paid' => $period->is_paid,
            ]),
            'favorite_coach' => $coaches[$member->customer_id][0] ?? null,
        ] + $activity->summaryRow($member->getAttributes()));

        return Inertia::render('members/Index', [
            'members' => $members,
            'filters' => ['q' => $term, 'sort' => $sort],
            'summary' => $metrics->summary(),
            'packages' => $settings->member_packages,
            'defaults' => ['start_date' => today()->toDateString()],
            'can' => ['manage' => (bool) $request->user()?->can('member.manage'),
                'renew' => (bool) $request->user()?->can('member.renew')],
        ]);
    }

    public function export(Excel $excel): BinaryFileResponse
    {
        return $excel->download(new MembersSheet, 'El Oasis - Membership '.today()->toDateString().'.xlsx', Excel::XLSX, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function store(Request $request, RegisterMember $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($request->only(['customer_id', 'customer_name', 'customer_phone', 'package_hours', 'start_date']), $by);

        if ($request->boolean('return_to_list') && $by->can('customer.view')) {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Member personal terdaftar.']);

            return to_route('customer-directory.index', ['kind' => 'personal']);
        }

        return $this->toast('Member terdaftar.');
    }

    public function update(Request $request, Member $member, UpdateMember $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($member, $request->only(['customer_id', 'customer_name', 'customer_phone']), $by);

        return $this->toast('Member diperbarui. Paket dan pembayaran tetap.');
    }

    public function renew(Request $request, Member $member, RenewMember $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $period = $action->handle($member, $request->only(['package_hours', 'start_date']), $by);

        return $this->toast("Paket {$period->hours} jam tercatat dan pembayarannya masuk pendapatan.");
    }

    public function destroy(Request $request, Member $member, DeleteMember $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($member, $by);

        return $this->toast('Member dan entri keuangan terkait dihapus.');
    }

    private function toast(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
