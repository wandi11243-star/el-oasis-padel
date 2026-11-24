<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CustomerDirectoryController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $personal = Gate::allows('customer.view');
        $community = Gate::allows('community.view');
        abort_unless($personal || $community, 403);

        $available = array_keys(array_filter(['personal' => $personal, 'community' => $community]));
        $input = $request->validate([
            'q' => 'nullable|string|max:120',
            'kind' => ['nullable', Rule::in(['all', ...$available])],
        ]);
        $kind = $input['kind'] ?? 'all';
        $term = $input['q'] ?? '';

        $customers = DB::table('customers')
            ->select('id', 'name')->selectRaw("'personal' as kind, NULL as city, NULL as status")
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

        return Inertia::render('customers/Directory', [
            'entries' => DB::query()->fromSub($query, 'directory_entries')->orderBy('name')
                ->orderBy('kind')->orderBy('id')->paginate(25)->withQueryString(),
            'filters' => ['q' => $term, 'kind' => $kind],
            'available' => $available,
        ]);
    }
}
