<?php

declare(strict_types=1);

namespace App\Http\Controllers\Coaching;

use App\Actions\Coaching\CompleteCoachSession;
use App\Actions\Coaching\DeleteCoachSession;
use App\Actions\Coaching\SaveCoachSession;
use App\Enums\CoachSessionStatus;
use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Court;
use App\Models\User;
use App\Services\Coaching\CoachAnalyticsService;
use App\Services\Coaching\CoachSessionPricingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M4 — Sesi coach (F2-02, F2-03). User dengan `coach-session.view-all` melihat
 * semua sesi; dengan `coach-session.view-own` hanya sesi coach yang terhubung
 * ke akunnya (coaches.user_id) — bukan berdasarkan nama peran (ADR-014).
 */
class CoachSessionController extends Controller
{
    public function index(Request $request, CoachAnalyticsService $analytics): Response
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->canAny(['coach-session.view-all', 'coach-session.view-own']), 403);

        $filters = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'coach' => ['nullable', 'integer'],
            'analytics' => ['nullable', Rule::in(['month', 'all'])],
        ]);
        $filters['month'] ??= today()->format('Y-m');
        $scope = $filters['analytics'] ?? 'month';
        [$y, $m] = array_map('intval', explode('-', $filters['month']));

        $query = $this->scoped(CoachSession::query(), $user)
            ->whereYear('date', $y)->whereMonth('date', $m)
            ->when($filters['coach'] ?? null, fn ($q, $id) => $q->where('coach_id', $id));

        // Tabel hanya mengambil satu halaman; ringkasan bulan dihitung dari kolom yang diperlukan saja.
        $sessions = (clone $query)->with(['coach', 'court', 'reservation'])
            ->orderBy('date')->orderBy('start_hour')->orderBy('id')->paginate(25)->withQueryString();

        $coachList = $this->scopedCoaches($user)->when($filters['coach'] ?? null, fn ($q, $id) => $q->whereKey($id))->orderBy('name')->get();
        $analyticsQuery = $this->scoped(CoachSession::query(), $user)
            ->when($scope === 'month', fn ($q) => $q->whereYear('date', $y)->whereMonth('date', $m))
            ->when($filters['coach'] ?? null, fn ($q, $id) => $q->where('coach_id', $id));

        $done = (clone $query)->where('status', CoachSessionStatus::Completed)
            ->get(['id', 'duration_minutes', 'rate_snapshot', 'fee_snapshot', 'participant_rate_snapshot', 'participant_count']);
        $revenue = $done->sum(fn (CoachSession $s) => $s->customerAmount());
        $fee = $done->sum(fn (CoachSession $s) => $s->coachFee());

        return Inertia::render('coach-sessions/Index', [
            'sessions' => collect($sessions->items())->map(fn (CoachSession $s): array => [
                'id' => $s->id,
                'date' => $s->date->toDateString(),
                'start_hour' => $s->start_hour,
                'duration_minutes' => $s->duration_minutes,
                'coach_id' => $s->coach_id,
                'coach_name' => $s->coach->name,
                'customer_id' => $s->customer_id,
                'customer_name' => $s->customer_name,
                'court_id' => $s->court_id,
                'court_name' => $s->court?->name,
                'reservation_code' => $s->reservation?->code,
                'reservation_status' => $s->reservation?->status->value,
                'status' => $s->status->value,
                'notes' => $s->notes,
                'amount' => $s->customerAmount(),
                'booking_managed' => $s->booking_managed,
                'participant_count' => $s->participant_count,
                'participant_rate_snapshot' => $s->participant_rate_snapshot,
                'fee' => $s->coachFee(),
                'can_complete' => $s->status === CoachSessionStatus::Scheduled && $this->canComplete($user, $s),
            ])->values(),
            'pagination' => Arr::except($sessions->toArray(), 'data'),
            'summary' => [
                'count' => (clone $query)->where('status', '!=', CoachSessionStatus::Cancelled)->count(),
                'revenue' => $revenue,
                'fee' => $fee,
                'margin' => $revenue - $fee,
            ],
            'filters' => ['month' => $filters['month'], 'coach' => $filters['coach'] ?? null, 'analytics' => $scope],
            'analytics' => $analytics->build($analyticsQuery, $coachList),
            'coaches' => $this->scopedCoaches($user)->orderBy('name')->get(['id', 'name', 'rate_per_hour', 'fee_per_hour', 'is_active']),
            'courts' => Court::query()->active()->ordered()->get(['id', 'name']),
            'canManage' => $user->can('coach-session.manage'),
        ]);
    }

    public function store(Request $request, SaveCoachSession $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $action->handle(null, $this->validated($request), $user);

        return $this->toast(__('Sesi coach tersimpan.'));
    }

    public function quote(Request $request, CoachSessionPricingService $pricing): JsonResponse
    {
        $request->validate([
            'coach_id' => ['required', 'integer', 'exists:coaches,id'],
            'duration_minutes' => ['required', 'integer', Rule::in([60, 90, 120, 180, 240])],
            'except_id' => ['nullable', 'integer', 'exists:coach_sessions,id'],
        ]);

        return response()->json($pricing->quote($request->integer('coach_id'), $request->integer('duration_minutes'), $request->filled('except_id') ? $request->integer('except_id') : null));
    }

    public function update(Request $request, CoachSession $session, SaveCoachSession $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $session = $action->handle($session, $this->validated($request), $user);

        return $this->toast($session->status === CoachSessionStatus::Completed
            ? __('Sesi selesai — keuangan tercatat otomatis.')
            : __('Sesi coach diperbarui.'));
    }

    public function complete(Request $request, CoachSession $session, CompleteCoachSession $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canComplete($user, $session), 403);

        $action->handle($session, $user);

        return $this->toast(__('Sesi selesai — keuangan tercatat otomatis.'));
    }

    public function destroy(Request $request, CoachSession $session, DeleteCoachSession $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $action->handle($session, $user);

        return $this->toast(__('Sesi coach dihapus.'), 'info');
    }

    private function canComplete(User $user, CoachSession $session): bool
    {
        if ($user->can('coach-session.manage')) {
            return true;
        }

        $session->loadMissing('coach');

        return $user->can('coach-session.complete-own') && $session->coach->user_id === $user->id;
    }

    /**
     * @param  Builder<CoachSession>  $query
     * @return Builder<CoachSession>
     */
    private function scoped(Builder $query, User $user): Builder
    {
        return $user->can('coach-session.view-all')
            ? $query
            : $query->whereHas('coach', fn ($q) => $q->where('user_id', $user->id));
    }

    /**
     * @return Builder<Coach>
     */
    private function scopedCoaches(User $user): Builder
    {
        return $user->can('coach-session.view-all')
            ? Coach::query()
            : Coach::query()->where('user_id', $user->id);
    }

    /**
     * @return array{date: string, start_hour: int, duration_minutes: int, coach_id: int, customer_id: int|null, customer_name: string|null, customer_phone: string|null, court_id: int|null, status: string, notes: string|null}
     */
    private function validated(Request $request): array
    {
        $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'start_hour' => ['required', 'integer', 'between:0,23'],
            'duration_minutes' => ['required', 'integer', Rule::in([60, 90, 120, 180, 240])],
            'coach_id' => ['required', 'integer', Rule::exists('coaches', 'id')],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'court_id' => ['nullable', 'integer', Rule::exists('courts', 'id')],
            'status' => ['required', Rule::enum(CoachSessionStatus::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [], ['coach_id' => 'coach', 'customer_name' => 'nama murid', 'duration_minutes' => 'durasi']);

        return [
            'date' => $request->string('date')->toString(),
            'start_hour' => $request->integer('start_hour'),
            'duration_minutes' => $request->integer('duration_minutes'),
            'coach_id' => $request->integer('coach_id'),
            'customer_id' => $request->filled('customer_id') ? $request->integer('customer_id') : null,
            'customer_name' => $request->filled('customer_name') ? $request->string('customer_name')->toString() : null,
            'customer_phone' => $request->filled('customer_phone') ? $request->string('customer_phone')->toString() : null,
            'court_id' => $request->filled('court_id') ? $request->integer('court_id') : null,
            'status' => $request->string('status')->toString(),
            'notes' => $request->filled('notes') ? $request->string('notes')->toString() : null,
        ];
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
