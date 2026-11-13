<?php

declare(strict_types=1);

namespace App\Http\Controllers\Events;

use App\Actions\Events\DeleteClubEvent;
use App\Actions\Events\PostEventFinance;
use App\Actions\Events\ReconcileEventFinance;
use App\Actions\Events\RecordEventFinance;
use App\Actions\Events\SaveClubEvent;
use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\ClubEvent;
use App\Models\Court;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M5 — Event & Turnamen (F2-04).
 */
class ClubEventController extends Controller
{
    public function recordFinance(Request $request, ClubEvent $event, RecordEventFinance $action): RedirectResponse
    {
        $action->handle($event, $request->all(), $request->user());

        return $this->toast('Penerimaan/biaya aktual tersimpan.');
    }

    public function reconcileFinance(Request $request, ClubEvent $event, ReconcileEventFinance $action): RedirectResponse
    {
        $action->handle($event, $request->all(), $request->user());

        return $this->toast('Saldo aktual direkonsiliasi; riwayat koreksi tersimpan.');
    }

    public function index(Request $request): Response
    {
        $filters = $request->validate(['filter' => ['nullable', Rule::in(['all', 'upcoming', 'done'])], 'audience' => ['nullable', Rule::in(['all', 'general', 'academy'])]]);
        $filter = $filters['filter'] ?? 'all';

        $events = ClubEvent::query()
            ->when(($filters['audience'] ?? 'all') !== 'all', fn ($q) => $q->where('audience', $filters['audience']))
            ->withExists('transactions as posted')
            ->with('academyTournament:id,club_event_id')
            ->with('financeEntries')
            ->when($filter === 'upcoming', fn ($q) => $q->where('end_date', '>=', today())
                ->whereNotIn('status', [EventStatus::Completed, EventStatus::Cancelled]))
            ->when($filter === 'done', fn ($q) => $q->where('status', EventStatus::Completed))
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (ClubEvent $e): array => [
                'id' => $e->id,
                'legacy_posted' => (bool) $e->getAttribute('posted'),
                'audience' => $e->audience, 'court_ids' => $e->court_ids ?? [], 'start_hour' => $e->start_hour, 'end_hour' => $e->end_hour,
                'received_amount' => (int) $e->financeEntries->where('type', 'income')->sum('amount'), 'spent_amount' => (int) $e->financeEntries->where('type', 'expense')->sum('amount'),
                'finance_entries' => $request->user()?->can('event.post-finance') ? $e->financeEntries->map(fn ($entry) => $entry->only(['id', 'type', 'date', 'amount', 'description', 'method'])) : [],
                'academy_tournament_id' => $e->academyTournament?->id,
                'name' => $e->name,
                'type' => $e->type->value,
                'start_date' => $e->start_date->toDateString(),
                'end_date' => $e->end_date->toDateString(),
                'target_participants' => $e->target_participants,
                'registration_fee' => $e->registration_fee,
                'registered_count' => $e->registered_count,
                'budget' => $e->budget,
                'actual_cost' => $e->actual_cost,
                'sponsor' => $e->sponsor,
                'description' => $e->description,
                'status' => $e->status->value,
                'projected_income' => $e->projectedIncome(),
                'cost' => (int) $e->financeEntries->where('type', 'expense')->sum('amount'),
                'posted' => (bool) $e->getAttribute('posted'),
            ]);

        $user = $request->user();

        return Inertia::render('events/Index', [
            'courts' => Court::query()->where('is_active', true)->get(['id', 'name']),
            'events' => $events,
            'filter' => $filter,
            'audience' => $filters['audience'] ?? 'all',
            'can' => [
                'manage' => (bool) $user?->can('event.manage'),
                'academy' => (bool) $user?->can('academy.access'),
                'post' => (bool) $user?->can('event.post-finance'),
            ],
        ]);
    }

    public function store(Request $request, SaveClubEvent $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($request->all(), $by);

        return $this->toast(__('Event tersimpan.'));
    }

    public function update(Request $request, ClubEvent $event, SaveClubEvent $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($request->all(), $by, $event);

        return $this->toast(__('Event diperbarui.'));
    }

    public function destroy(Request $request, ClubEvent $event, DeleteClubEvent $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $action->handle($event, $by);

        return $this->toast(__('Event & entri keuangannya dihapus.'), 'info');
    }

    public function post(Request $request, ClubEvent $event, PostEventFinance $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $action->handle($event, $user);

        return $this->toast(__('Event terposting ke keuangan.'));
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
