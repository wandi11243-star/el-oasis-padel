<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Communities\ManageCommunity;
use App\Models\Community;
use App\Models\User;
use App\Services\Communities\CommunityAnalyticsService;
use App\Services\Customers\MemberDirectoryService;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CommunityController extends Controller
{
    public function index(Request $request, MemberDirectoryService $directory): Response
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:120',
            'status' => ['nullable', Rule::in(Community::STATUSES)],
        ]);

        $plays = DB::table('community_plays')->whereColumn('community_id', 'communities.id')
            ->where('played_on', '<=', now('Asia/Jakarta')->toDateString());
        $leader = DB::table('community_officers')->whereColumn('leader_of', 'communities.id');
        $query = Community::query()->select(['id', 'name', 'city', 'status', 'area', 'instagram', 'tiktok', 'usual_venues', 'member_estimate'])
            ->addSelect([
                'last_play' => (clone $plays)->selectRaw('MAX(played_on)'),
                'play_count' => $plays->selectRaw('COUNT(*)'),
                'leader_name' => (clone $leader)->select('name'),
            ])
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($query) => $query
                ->whereLike('name', "%{$term}%")->orWhereLike('city', "%{$term}%")->orWhereLike('area', "%{$term}%")
                ->orWhereLike('instagram', "%{$term}%")->orWhereLike('type', "%{$term}%")
                ->orWhereRaw('CAST(usual_venues AS CHAR) LIKE ?', ["%{$term}%"])
                ->orWhereExists((clone $leader)->whereLike('name', "%{$term}%"))))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status));
        if (Gate::allows('community.manage') || Gate::allows('community.contact')) {
            $query->addSelect(['leader_phone' => $leader->select('phone')]);
        }
        $communities = $query->orderBy('city')->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();
        $facts = $directory->communityFacts(
            array_values(array_map(fn (Community $community): int => (int) $community->getKey(), $communities->items())),
            Gate::any(['community.manage', 'community.contact']),
        );
        $communities->through(fn (Community $community): array => $community->toArray() + $facts[(int) $community->getKey()]);

        return Inertia::render('communities/Index', [
            'communities' => $communities,
            'filters' => $filters,
            'statuses' => Community::STATUSES,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('communities/Detail', [
            'statuses' => Community::STATUSES,
            'users' => $this->activeUsers(),
            'cities' => $this->cities(),
        ]);
    }

    public function show(Request $request, Community $community, CommunityAnalyticsService $analytics): Response
    {
        $officerFields = ['community_officers.id', 'community_officers.name', 'community_officers.role', 'community_officers.instagram', 'leader_of', 'customer_id', 'customers.name as customer_name'];
        if (Gate::allows('community.manage') || Gate::allows('community.contact')) {
            $officerFields[] = 'community_officers.phone';
        }

        // Nomor telepon hanya untuk yang boleh menghubungi komunitas (sama dengan nomor pengurus).
        if (! Gate::allows('community.manage') && ! Gate::allows('community.contact')) {
            $community->makeHidden('phone');
        }

        return Inertia::render('communities/Detail', [
            'community' => $community,
            'summary' => Gate::allows('community.analytics') ? ($analytics->report((int) $community->getKey(), days: null)[0] ?? null) : null,
            'playCount' => DB::table('community_plays')->where('community_id', $community->getKey())->count(),
            'contactCount' => Gate::allows('community.contact')
                ? DB::table('community_contacts')->where('community_id', $community->getKey())->count()
                : null,
            'backUrl' => $request->routeIs('customer-directory.community')
                ? CustomerDirectoryController::returnUrl($request)
                : null,
            'updateUrl' => $request->routeIs('customer-directory.community')
                ? route('customer-directory.update-community', ['community' => $community, ...CustomerDirectoryController::returnFilters($request, 'list_page')], absolute: false)
                : null,
            'statuses' => Community::STATUSES,
            'users' => Gate::allows('community.manage') || Gate::allows('community.contact') ? $this->activeUsers() : [],
            'cities' => Gate::allows('community.manage') ? $this->cities() : [],
            'officers' => DB::table('community_officers')->leftJoin('customers', 'customers.id', '=', 'community_officers.customer_id')->where('community_id', $community->getKey())
                ->orderByDesc('leader_of')->orderBy('community_officers.name')->get($officerFields),
            'members' => DB::table('community_members')->join('customers', 'customers.id', '=', 'community_members.customer_id')
                ->where('community_id', $community->getKey())->orderBy('customers.name')
                ->get(['community_members.id', 'customer_id', 'customers.name', 'community_members.joined_on', 'community_members.notes']),
            'contacts' => Gate::allows('community.contact')
                ? DB::table('community_contacts')->leftJoin('users', 'users.id', '=', 'community_contacts.contacted_by')
                    ->where('community_id', $community->getKey())->orderByDesc('contacted_on')->orderByDesc('community_contacts.id')
                    ->get(['community_contacts.*', 'users.name as staff_name'])
                : [],
        ]);
    }

    public function store(Request $request, ManageCommunity $action): RedirectResponse
    {
        return $this->save($request, $action);
    }

    public function update(Request $request, Community $community, ManageCommunity $action): RedirectResponse
    {
        return $this->save($request, $action, $community);
    }

    public function destroy(Request $request, Community $community, ManageCommunity $action): RedirectResponse
    {
        $action->archive($community, $this->actor($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Komunitas diarsipkan.']);

        return to_route('communities.index');
    }

    public function officer(Request $request, Community $community, ManageCommunity $action, ?int $officer = null): RedirectResponse
    {
        $fields = $request->validate([
            'name' => 'required|string|max:120',
            'role' => 'nullable|string|max:100',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+\d ().-]+$/'],
            'instagram' => 'nullable|string|max:100',
            'is_leader' => 'required|boolean',
            'customer_id' => 'nullable|integer|exists:customers,id',
        ]);
        $action->saveOfficer($community, $officer, $fields, $this->actor($request));

        return back();
    }

    public function member(Request $request, Community $community, ManageCommunity $action, ?int $member = null): RedirectResponse
    {
        $fields = $request->validate([
            'customer_id' => $member === null ? 'required|integer|exists:customers,id' : 'exclude',
            'joined_on' => 'nullable|date_format:Y-m-d',
            'notes' => 'nullable|string|max:3000',
        ]);
        $action->saveMember($community, $member, $fields, $this->actor($request));

        return back();
    }

    public function contact(Request $request, Community $community, ManageCommunity $action, ?int $contact = null): RedirectResponse
    {
        $fields = $request->validate([
            'contacted_on' => 'required|date_format:Y-m-d',
            'contacted_by' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            'channel' => ['required', Rule::in(['whatsapp', 'instagram', 'telepon', 'langsung'])],
            'summary' => 'required|string|max:3000',
            'next_action' => 'nullable|string|max:255',
            'next_action_on' => 'nullable|date_format:Y-m-d|required_with:next_action',
        ]);
        if ($contact === null) {
            $action->addContact($community, $fields, $this->actor($request));
        } else {
            $action->updateContact($community, $contact, $fields, $this->actor($request));
        }

        return back();
    }

    public function completeContact(Request $request, Community $community, int $contact, ManageCommunity $action): RedirectResponse
    {
        $action->completeContact($community, $contact, $this->actor($request));

        return back();
    }

    public function removeOfficer(Request $request, Community $community, int $officer, ManageCommunity $action): RedirectResponse
    {
        $action->remove($community, 'community_officers', $officer, $this->actor($request));

        return back();
    }

    public function removeMember(Request $request, Community $community, int $member, ManageCommunity $action): RedirectResponse
    {
        $action->remove($community, 'community_members', $member, $this->actor($request));

        return back();
    }

    public function removeContact(Request $request, Community $community, int $contact, ManageCommunity $action): RedirectResponse
    {
        $action->remove($community, 'community_contacts', $contact, $this->actor($request));

        return back();
    }

    /**
     * Akun (@nama) atau tautan https, agar tombolnya bisa dibuka. Isian lama
     * yang tidak diubah tetap diterima supaya profil lama bisa disimpan.
     */
    private function socialHandle(?Community $community, string $field, string $label): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($community, $field, $label): void {
            if ($community !== null && $value === $community->getAttribute($field)) {
                return;
            }
            if (! is_string($value) || ! preg_match('~^(@?[A-Za-z0-9_.]+|https://\S+)$~', $value)) {
                $fail("Isi {$label} dengan nama akun (contoh @oasispadel) atau tautan https.");
            }
        };
    }

    private function save(Request $request, ManageCommunity $action, ?Community $community = null): RedirectResponse
    {
        $fields = $request->validate([
            'name' => 'required|string|max:120',
            'city' => 'required|string|max:100',
            'status' => ['required', Rule::in(Community::STATUSES)],
            'area' => 'nullable|string|max:100',
            'type' => 'nullable|string|max:100',
            'level' => 'nullable|string|max:100',
            'play_style' => 'nullable|string|max:100',
            'member_estimate' => 'nullable|integer|min:1|max:1000000',
            'active_since' => 'nullable|date_format:Y-m-d',
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+\d ().-]+$/'],
            'instagram' => ['nullable', 'string', 'max:100', $this->socialHandle($community, 'instagram', 'Instagram')],
            'tiktok' => ['nullable', 'string', 'max:100', $this->socialHandle($community, 'tiktok', 'TikTok')],
            'reclub_url' => 'nullable|url:https|max:500',
            'wa_group_url' => 'nullable|url:https|max:500',
            'other_url' => 'nullable|url:https|max:500',
            'routine_days' => 'nullable|array|max:7',
            'routine_days.*' => 'integer|between:1,7|distinct',
            'routine_time' => 'nullable|date_format:H:i',
            'routine_minutes' => 'nullable|integer|between:1,1440',
            'usual_venues' => 'nullable|array|max:20',
            'usual_venues.*' => 'required|string|max:100',
            'booking_channel' => 'nullable|string|max:100',
            'needs' => 'nullable|array|max:20',
            'needs.*' => 'required|string|max:100',
            'character_notes' => 'nullable|string|max:4000',
            'pic_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
        ], [
            'reclub_url.url' => 'Tautan Reclub harus berupa URL HTTPS.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, titik, atau tanda kurung.',
        ]);

        try {
            $record = $action->save($community, [...$fields, 'city' => $fields['city'] ?? ''], $this->actor($request));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Nama komunitas sudah terdaftar di kota ini.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Profil komunitas tersimpan.']);

        if ($community === null && $request->boolean('return_to_list') && Gate::allows('community.view')) {
            return to_route('customer-directory.index', ['kind' => 'community']);
        }

        if ($request->routeIs('customer-directory.update-community')) {
            return to_route('customer-directory.community', ['community' => $record, ...CustomerDirectoryController::returnFilters($request, 'list_page')]);
        }

        return to_route('communities.show', $record);
    }

    /** @return list<array{id: int, name: string}> */
    private function activeUsers(): array
    {
        return array_values(User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            ->map(fn (User $user) => ['id' => $user->id, 'name' => $user->name])->all());
    }

    /** @return list<string> */
    private function cities(): array
    {
        return array_values(Community::query()->where('city', '!=', '')->distinct()->orderBy('city')->pluck('city')->all());
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
