<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Customers\MemberDirectoryService;
use App\Settings\ClubSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CustomerDirectoryController extends Controller
{
    public function __invoke(Request $request, ClubSettings $settings, MemberDirectoryService $directory): Response
    {
        $personal = Gate::allows('customer.view');
        $community = Gate::allows('community.view');
        abort_unless($personal || $community, 403);

        $available = array_keys(array_filter(['personal' => $personal, 'community' => $community]));
        $input = $request->validate([
            'q' => 'nullable|string|max:120',
            'kind' => ['nullable', Rule::in(['all', ...$available])],
            'view' => ['nullable', Rule::in(['cards', 'table'])],
        ]);
        $kind = $input['kind'] ?? 'all';
        $term = $input['q'] ?? '';

        $memberStatus = Gate::allows('member.view')
            ? "CASE WHEN EXISTS (SELECT 1 FROM members WHERE members.customer_id = customers.id AND members.end_date >= ?) THEN 'Member aktif' END"
            : 'NULL';
        $memberBindings = $memberStatus === 'NULL' ? [] : [today()->toDateString()];
        $customers = DB::table('customers')
            ->select('id', 'name')->selectRaw("'personal' as kind, NULL as city, {$memberStatus} as status", $memberBindings)
            ->when($term !== '', fn ($query) => $query->whereLike('name', "%{$term}%"));
        $communities = DB::table('communities')->whereNull('deleted_at')
            ->select('id', 'name')->selectRaw("'community' as kind, city, status")
            ->when($term !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('name', "%{$term}%")->orWhereLike('city', "%{$term}%")));

        $query = match (true) {
            $kind === 'personal', ! $community => $customers,
            $kind === 'community', ! $personal => $communities,
            default => $customers->unionAll($communities),
        };

        $entries = DB::query()->fromSub($query, 'directory_entries')->orderBy('name')
            ->orderBy('kind')->orderBy('id')->paginate(24)->withQueryString();
        $entries->setCollection(collect($directory->describe($entries->items(), [
            'customers' => $personal,
            'members' => Gate::allows('member.view'),
            'communities' => $community,
            'contacts' => Gate::any(['community.manage', 'community.contact']),
        ])));

        return Inertia::render('customers/Directory', [
            'entries' => $entries,
            'kpis' => $directory->kpis(Gate::allows('member.view'), $community),
            'filters' => ['q' => $term, 'kind' => $kind, 'view' => $input['view'] ?? 'cards'],
            'available' => $available,
            'memberPackages' => Gate::allows('member.manage') ? $settings->member_packages : null,
        ]);
    }

    public static function returnUrl(Request $request): string
    {
        return route('customer-directory.index', self::returnFilters($request, 'page'), absolute: false);
    }

    /** @return array<string, string|int> */
    public static function returnFilters(Request $request, string $pageKey): array
    {
        $kind = $request->query('kind');
        $q = $request->query('q');
        $page = $request->query('list_page');
        $canUseKind = match ($kind) {
            'personal' => Gate::allows('customer.view'),
            'community' => Gate::allows('community.view'),
            default => false,
        };

        return array_filter([
            'view' => $request->query('view') === 'table' ? 'table' : null,
            'kind' => $canUseKind ? $kind : null,
            'q' => is_string($q) && mb_strlen($q) <= 120 ? $q : null,
            $pageKey => is_string($page) && ctype_digit($page) && (int) $page > 1 ? (int) $page : null,
        ], fn ($value) => $value !== null);
    }
}
