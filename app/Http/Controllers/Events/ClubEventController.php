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
use App\Services\Events\EventBoardService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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

    public function index(Request $request, EventBoardService $board): Response
    {
        $filters = $request->validate([
            'filter' => ['nullable', Rule::in(['all', 'upcoming', 'done'])],
            'audience' => ['nullable', Rule::in(['all', 'general', 'academy', 'internal', 'private'])],
            'view' => ['nullable', Rule::in(['grid', 'calendar', 'list'])],
            'month' => ['nullable', 'date_format:Y-m'],
            'event' => ['nullable', 'integer', 'min:1'],
        ]);
        $filter = $filters['filter'] ?? 'all';
        $audience = $filters['audience'] ?? 'all';
        $view = $filters['view'] ?? 'grid';
        $user = $request->user();
        // BR-117: money figures only for those who manage events or record their finance.
        $post = (bool) $user?->can('event.post-finance');
        $finance = $post || (bool) $user?->can('event.manage');

        // BR-139: kontak klien mengikuti izin data pelanggan.
        $contact = (bool) $user?->canAny(['event.manage', 'customer.view']);

        $query = $board->query($audience)
            ->when($filter === 'upcoming', fn ($q) => $q->where('end_date', '>=', today())
                ->whereNotIn('status', [EventStatus::Completed, EventStatus::Cancelled]))
            ->when($filter === 'done', fn ($q) => $q->where('status', EventStatus::Completed));

        $calendar = null;
        if ($view === 'calendar') {
            $calendar = $board->calendar(isset($filters['month'])
                ? CarbonImmutable::createFromFormat('!Y-m', $filters['month'])
                : CarbonImmutable::today());
            $board->overlapping($query, CarbonImmutable::parse($calendar['start']), CarbonImmutable::parse($calendar['end']))
                ->orderBy('start_date')->orderBy('id');
        } else {
            $query->orderByDesc('start_date')->orderByDesc('id');
        }

        // Kalender dibatasi satu bulan; kartu & daftar hanya mengambil satu halaman.
        $page = $calendar === null ? $query->paginate(20)->withQueryString() : null;
        $events = $page !== null ? collect($page->items()) : $query->get();

        // A shared link opens its detail even when the current filter hides it.
        $linked = isset($filters['event']) ? $board->query('all')->whereKey($request->integer('event'))->first() : null;

        return Inertia::render('events/Index', [
            'courts' => Court::query()->where('is_active', true)->get(['id', 'name']),
            'events' => $events->map(fn (ClubEvent $e): array => $board->row($e, $finance, $post, $contact))->values(),
            'pagination' => $page ? Arr::except($page->toArray(), 'data') : null,
            'linkedEvent' => $linked ? $board->row($linked, $finance, $post, $contact) : null,
            'summary' => $board->summary($audience),
            'calendar' => $calendar,
            'filter' => $filter,
            'audience' => $audience,
            'view' => $view,
            'can' => [
                'manage' => (bool) $user?->can('event.manage'),
                'academy' => (bool) $user?->can('academy.access'),
                'post' => $post,
                'finance' => $finance,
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
