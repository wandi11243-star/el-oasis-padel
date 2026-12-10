<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Communities\ManageCommunityPlay;
use App\Models\Community;
use App\Models\User;
use App\Services\Communities\CommunityAnalyticsService;
use App\Services\Communities\CommunityFollowUpService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CommunityPlayController extends Controller
{
    public function analytics(Request $request, CommunityAnalyticsService $analytics, CommunityFollowUpService $followUp): Response
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $input = $request->validate([
            'period' => ['nullable', Rule::in(['month', 'range', '30', '90', '180', 'all'])],
            'month' => ['exclude_unless:period,month', 'required', 'date_format:Y-m', 'before_or_equal:'.$today->format('Y-m')],
            'from' => ['exclude_unless:period,range', 'required', 'date_format:Y-m-d', 'before_or_equal:to'],
            'to' => ['exclude_unless:period,range', 'required', 'date_format:Y-m-d', 'before_or_equal:'.$today->toDateString()],
        ]);
        $period = $input['period'] ?? '90';
        $start = match ($period) {
            'month' => CarbonImmutable::parse($input['month'].'-01', 'Asia/Jakarta'),
            'range' => CarbonImmutable::parse($input['from'], 'Asia/Jakarta'),
            default => null,
        };
        $end = match ($period) {
            'month' => $start->endOfMonth()->startOfDay()->min($today),
            'range' => CarbonImmutable::parse($input['to'], 'Asia/Jakarta'),
            default => null,
        };

        $rows = $analytics->report(days: is_numeric($period) ? (int) $period : null, from: $start, through: $end);
        $latest = DB::table('community_plays')->whereIn('community_id', array_column($rows, 'id'))
            ->where('played_on', '<=', $today->toDateString())->orderByDesc('played_on')->orderByDesc('id')->limit(8)
            ->get(['id', 'community_id', 'played_on', 'start_hour', 'booker_name', 'has_promo']);

        return Inertia::render('communities/Analytics', [
            'latest' => $latest,
            'alerts' => $followUp->alerts($rows, Gate::allows('community.contact')),
            'rows' => $rows,
            'period' => (string) $period,
            'filters' => [
                'month' => $input['month'] ?? $today->format('Y-m'),
                'from' => $input['from'] ?? $today->startOfMonth()->toDateString(),
                'to' => $input['to'] ?? $today->toDateString(),
                'today' => $today->toDateString(),
            ],
        ]);
    }

    public function index(Community $community, CommunityAnalyticsService $analytics): Response
    {
        $plays = DB::table('community_plays')->leftJoin('courts', 'courts.id', '=', 'community_plays.court_id')->where('community_id', $community->getKey())
            ->orderByDesc('played_on')->orderByDesc('community_plays.id')->paginate(15, ['community_plays.*', 'courts.name as court_name'])->withQueryString();
        $attendees = DB::table('community_play_attendees')->whereIn('play_id', $plays->pluck('id'))
            ->get()->groupBy('play_id');
        $mayEdit = Gate::allows('community.play');
        $plays->through(fn ($play) => [
            ...array_diff_key((array) $play, $mayEdit ? [] : ['booker_phone' => true]),
            'attendees' => $attendees->get($play->id, collect())->pluck('customer_id')->all(),
        ]);

        return Inertia::render('communities/Plays', [
            'community' => $community->only('id', 'name'),
            'summary' => Gate::allows('community.analytics') ? ($analytics->report((int) $community->getKey())[0] ?? null) : null,
            'plays' => $plays,
            'defaults' => ['minutes' => $community->getAttribute('routine_minutes') ?? 120, 'channel' => $community->getAttribute('booking_channel')],
            'courts' => Gate::allows('community.play') ? DB::table('courts')->orderBy('name')->get(['id', 'name']) : [],
            'promotions' => Gate::allows('community.play') ? DB::table('partnerships')->orderBy('name')->get(['id', 'name']) : [],
            'members' => Gate::allows('community.play')
                ? DB::table('community_members')->join('customers', 'customers.id', '=', 'community_members.customer_id')
                    ->where('community_id', $community->getKey())->orderBy('customers.name')->get(['customers.id', 'customers.name'])
                : [],
        ]);
    }

    public function save(Request $request, Community $community, ManageCommunityPlay $action, ?int $play = null): RedirectResponse
    {
        $fields = $request->validate([
            'played_on' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(),
            'start_hour' => 'nullable|date_format:H:i',
            'play_minutes' => 'required|integer|between:1,1440',
            'court_minutes' => 'required|integer|gte:play_minutes|max:144000',
            'courts_count' => 'required|integer|between:1,100',
            'player_count' => 'nullable|integer|between:1,1000',
            'booker_name' => 'required|string|max:120',
            'booker_customer_id' => 'nullable|integer|exists:customers,id',
            'booker_phone' => 'nullable|string|max:30',
            'court_id' => 'nullable|integer|exists:courts,id',
            'amount' => 'nullable|integer|min:0|max:999999999999',
            'partnership_id' => 'nullable|integer|exists:partnerships,id',
            'booking_channel' => 'nullable|string|max:100',
            'has_promo' => 'required|boolean',
            'promo_label' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:3000',
            'attendees' => 'array|max:1000',
            'attendees.*' => 'integer|distinct',
        ]);
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        if (! $fields['has_promo']) {
            $fields['partnership_id'] = null;
            $fields['promo_label'] = null;
        } elseif (! empty($fields['partnership_id'])) {
            $fields['promo_label'] = DB::table('partnerships')->where('id', $fields['partnership_id'])->value('name');
        }
        $action->save($community, $play, $fields, $actor);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Riwayat main tersimpan.']);

        return back();
    }

    public function destroy(Request $request, Community $community, int $play, ManageCommunityPlay $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $action->remove($community, $play, $actor);

        return back();
    }
}
