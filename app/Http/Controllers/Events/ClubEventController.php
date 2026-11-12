<?php

declare(strict_types=1);

namespace App\Http\Controllers\Events;

use App\Actions\Events\PostEventFinance;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Http\Controllers\Controller;
use App\Models\ClubEvent;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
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
    public function index(Request $request): Response
    {
        $filters = $request->validate(['filter' => ['nullable', Rule::in(['all', 'upcoming', 'done'])]]);
        $filter = $filters['filter'] ?? 'all';

        $events = ClubEvent::query()
            ->withExists('transactions as posted')
            ->when($filter === 'upcoming', fn ($q) => $q->where('end_date', '>=', today())
                ->whereNotIn('status', [EventStatus::Completed, EventStatus::Cancelled]))
            ->when($filter === 'done', fn ($q) => $q->where('status', EventStatus::Completed))
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (ClubEvent $e): array => [
                'id' => $e->id,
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
                'cost' => $e->effectiveCost(),
                'posted' => (bool) $e->getAttribute('posted'),
            ]);

        $user = $request->user();

        return Inertia::render('events/Index', [
            'events' => $events,
            'filter' => $filter,
            'can' => [
                'manage' => (bool) $user?->can('event.manage'),
                'post' => (bool) $user?->can('event.post-finance'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        ClubEvent::query()->create($this->validated($request) + ['created_by' => $request->user()?->id]);

        return $this->toast(__('Event tersimpan.'));
    }

    public function update(Request $request, ClubEvent $event): RedirectResponse
    {
        $event->update($this->validated($request));

        return $this->toast(__('Event diperbarui.'));
    }

    public function destroy(ClubEvent $event, FinancePostingService $poster): RedirectResponse
    {
        $poster->clear($event); // BR-38
        $event->delete();

        return $this->toast(__('Event & entri keuangannya dihapus.'), 'info');
    }

    public function post(Request $request, ClubEvent $event, PostEventFinance $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $action->handle($event, $user);

        return $this->toast(__('Event terposting ke keuangan.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(EventType::class)],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'target_participants' => ['required', 'integer', 'min:0'],
            'registration_fee' => ['required', 'integer', 'min:0'],
            'registered_count' => ['required', 'integer', 'min:0'],
            'budget' => ['required', 'integer', 'min:0'],
            'actual_cost' => ['required', 'integer', 'min:0'],
            'sponsor' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(EventStatus::class)],
        ], [], ['name' => 'nama event', 'start_date' => 'tanggal mulai', 'end_date' => 'tanggal selesai']);

        $data['end_date'] ??= $data['start_date'];

        return $data;
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
