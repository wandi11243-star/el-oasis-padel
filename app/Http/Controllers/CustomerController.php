<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Member;
use App\Models\Reservation;
use App\Services\Customers\CustomerActivityService;
use App\Services\Customers\CustomerMetricsService;
use App\Services\Customers\MemberDirectoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M3 — Pelanggan (F1-05). No. HP dinormalisasi ke 08… & unik.
 */
class CustomerController extends Controller
{
    public function index(Request $request, CustomerMetricsService $metrics, CustomerActivityService $activity): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['name', 'visits', 'play_minutes', 'last_visit'])],
            'range' => ['nullable', Rule::in(['all', '30', '90', '365'])],
            'members' => ['nullable', 'boolean'],
        ]);
        $term = $filters['q'] ?? null;
        $sort = $filters['sort'] ?? 'name';
        $range = $filters['range'] ?? 'all';
        $members = $request->boolean('members');
        $since = $activity->since($range);
        $phone = $term ? Customer::normalizePhone($term) : null;

        $customers = $metrics->withActivity($since)
            ->when($term, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->when($phone !== null && strlen($phone) >= 4, fn ($w2) => $w2->orWhere('phone', 'like', "%{$phone}%"))))
            ->when($members, fn ($q) => $q->whereHas('members', fn ($m) => $m->where('end_date', '>=', today()->toDateString())))
            ->when($sort !== 'name', fn ($q) => $q->orderByDesc('activity.'.$sort)
                ->orderByDesc($sort === 'visits' ? 'activity.play_minutes' : 'activity.visits'))
            ->orderBy('customers.name')->orderBy('customers.id')
            ->paginate(25)->withQueryString();

        $coaches = $activity->coaches(array_values(array_map(fn (Customer $c): int => $c->id, $customers->items())), $since);

        $customers->through(fn (Customer $c): array => [
            'id' => $c->id,
            'name' => $c->name,
            'phone' => $c->phone,
            'email' => $c->email,
            'notes' => $c->notes,
            'reservations_count' => (int) $c->getAttribute('reservations_count'),
            'no_show_count' => (int) $c->getAttribute('no_show_count'),
            'total_spent' => (int) $c->getAttribute('total_spent'),
            'last_booking' => $c->getAttribute('last_booking'),
            'is_member' => (bool) $c->getAttribute('is_member'),
            'favorite_coach' => $coaches[$c->id][0] ?? null,
        ] + $activity->summaryRow($c->getAttributes()));

        return Inertia::render('customers/Index', [
            'customers' => $customers,
            'filters' => ['q' => $term, 'sort' => $sort, 'range' => $range, 'members' => $members],
            'topPlayers' => $activity->topPlayers($since),
            'canManage' => (bool) $request->user()?->can('customer.manage'),
        ]);
    }

    public function show(Request $request, Customer $customer, CustomerMetricsService $metrics, CustomerActivityService $activity, MemberDirectoryService $directory): Response
    {
        $row = $metrics->withActivity(null)->whereKey($customer->id)->firstOrFail();
        $summary = $activity->summaryRow($row->getAttributes());
        $member = $customer->members()->orderByDesc('end_date')->orderByDesc('id')->first();

        return Inertia::render('customers/Show', [
            'backUrl' => $request->routeIs('customer-directory.personal')
                ? CustomerDirectoryController::returnUrl($request)
                : null,
            'customer' => [
                'id' => $customer->id, 'name' => $customer->name, 'phone' => $customer->phone,
                'email' => $customer->email, 'notes' => $customer->notes,
                'member' => $member instanceof Member ? ['start_date' => $member->start_date->toDateString(),
                    'end_date' => $member->end_date->toDateString(), 'is_active' => $member->isActive()] : null,
            ],
            'summary' => $summary + [
                'visits_per_month' => $activity->visitsPerMonth($summary['visits'], $summary['first_visit']),
                'reservations_count' => (int) $row->getAttribute('reservations_count'),
                'no_show_count' => (int) $row->getAttribute('no_show_count'),
                'total_spent' => (int) $row->getAttribute('total_spent'),
            ],
            // BR-115: dues amounts and community names follow their own permissions.
            'dues' => $request->user()?->can('member.view') ? $directory->dues($customer) : null,
            'communities' => $request->user()?->can('community.view')
                ? ($directory->communitiesOf([$customer->id])[$customer->id] ?? [])
                : null,
            'habits' => $activity->habits($customer->id),
            'coaches' => array_slice($activity->coaches([$customer->id])[$customer->id] ?? [], 0, 5),
            'monthly' => $activity->monthly($customer->id),
            'reservations' => $customer->reservations()->with('court')
                ->orderByDesc('date')->orderByDesc('start_hour')->orderByDesc('id')
                ->paginate(15)->withQueryString()
                ->through(fn (Reservation $r): array => [
                    'id' => $r->id, 'code' => $r->code, 'date' => $r->date->toDateString(), 'start_hour' => $r->start_hour,
                    'duration_hours' => $r->duration_hours, 'court' => $r->court->name, 'status' => $r->status->value,
                    'attendance' => $r->attendance?->value, 'total_amount' => $r->total_amount,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Customer::query()->create($this->validated($request));

        return $this->toast(__('Pelanggan ditambahkan.'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validated($request, $customer));

        return $this->toast(__('Pelanggan diperbarui.'));
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->reservations()->withTrashed()->exists() || $customer->members()->exists()) {
            throw ValidationException::withMessages([
                'customer' => __('Pelanggan punya riwayat booking atau member dan tidak bisa dihapus.'),
            ]);
        }

        if (DB::table('community_members')->where('customer_id', $customer->id)->exists()) {
            throw ValidationException::withMessages([
                'customer' => __('Pelanggan masih terdaftar sebagai anggota komunitas dan tidak bisa dihapus.'),
            ]);
        }

        $customer->delete();

        return $this->toast(__('Pelanggan dihapus.'), 'info');
    }

    /**
     * @return array{name: string, phone: string|null, email: string|null, notes: string|null}
     */
    private function validated(Request $request, ?Customer $customer = null): array
    {
        $request->merge(['phone' => Customer::normalizePhone($request->string('phone')->toString() ?: null)]);

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('customers', 'phone')->ignore($customer?->id)],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], ['phone.unique' => __('No. HP ini sudah terdaftar untuk pelanggan lain.')], ['name' => 'nama', 'phone' => 'no. HP']);

        return [
            'name' => $request->string('name')->trim()->toString(),
            'phone' => $request->input('phone'),
            'email' => $request->filled('email') ? $request->string('email')->toString() : null,
            'notes' => $request->filled('notes') ? $request->string('notes')->toString() : null,
        ];
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
