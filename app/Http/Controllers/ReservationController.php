<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateRecurringReservations;
use App\Actions\Reservations\DeleteReservation;
use App\Actions\Reservations\RecordReservationPayment;
use App\Actions\Reservations\SaveBooking;
use App\Actions\Reservations\SetAttendance;
use App\Enums\Attendance;
use App\Enums\PaymentMethod;
use App\Enums\ReservationStatus;
use App\Http\Presenters\ReservationPresenter;
use App\Http\Requests\Reservations\ReservationRequest;
use App\Http\Requests\Reservations\StoreRecurringReservationsRequest;
use App\Http\Requests\Reservations\StoreReservationRequest;
use App\Models\Community;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Reservation;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\Coaching\BookingCoachingService;
use App\Services\Members\MemberPackageService;
use App\Services\PricingService;
use App\Services\Reservations\ReservationBillService;
use App\Services\Reservations\ReservationListService;
use App\Services\Reservations\ScheduleService;
use App\Settings\ClubSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M2 — Reservasi. Controller tipis: validasi → Action → redirect/flash.
 */
class ReservationController extends Controller
{
    public function bill(Reservation $reservation, ReservationBillService $bills): Response
    {
        return Inertia::render('reservations/Bill', ['bill' => $bills->data($reservation)]);
    }

    /** Jadwal harian/mingguan/bulanan dalam tampilan lapangan atau tabel. */
    public function schedule(Request $request, ClubSettings $settings, ScheduleService $schedule): Response
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'period' => ['nullable', Rule::in(['daily', 'weekly', 'monthly'])],
            'view' => ['nullable', Rule::in(['map', 'grid', 'table'])],
        ]);
        $date = CarbonImmutable::parse($request->string('date')->toString() ?: today()->toDateString());
        $asked = $request->string('period')->toString() ?: 'daily';
        // BR-18: the floor plan is the default for a single day and only shows
        // one; a link that asks for a week or month still gets the calendar.
        $view = $request->string('view')->toString() ?: ($asked === 'daily' ? 'map' : 'grid');
        $period = $view === 'map' ? 'daily' : $asked;
        $data = $schedule->load($date, $period, $view, (bool) $request->user()?->can('reservation.update'));
        $rows = $data['reservations'];
        unset($data['reservations']);

        return Inertia::render('reservations/Schedule', [
            ...$data,
            'view' => $view,
            'blocks' => $data['blocks']->map(fn (CourtBlock $block): array => [
                'id' => $block->id, 'court_id' => $block->court_id, 'date' => $block->date->toDateString(),
                'start_hour' => $block->start_hour, 'end_hour' => $block->end_hour, 'reason' => $block->reason,
            ]),
            'date' => $date->toDateString(),
            'courts' => Court::query()->active()->ordered()->get(['id', 'name']),
            'openHour' => $settings->open_hour,
            'closeHour' => $settings->close_hour,
            'reservations' => $rows instanceof LengthAwarePaginator ? [] : $rows->map(ReservationPresenter::row(...)),
            'tableReservations' => $rows instanceof LengthAwarePaginator ? $rows->through(ReservationPresenter::row(...)) : null,
            'can' => $this->abilities($request),
            'communityOptions' => Community::query()->orderBy('name')->get(['id', 'name']),
            'coachingOptions' => $request->user()?->can('coach-session.manage') ? app(BookingCoachingService::class)->options() : [],
        ]);
    }

    /** Daftar booking (per tanggal / per bulan / semua). */
    public function index(Request $request, ReservationListService $list): Response
    {
        $filters = $request->validate([
            'mode' => ['nullable', Rule::in(['date', 'month', 'all'])],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'month' => ['nullable', 'date_format:Y-m'],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ReservationStatus::class)],
            'payment' => ['nullable', Rule::in(ReservationListService::PAYMENT_FILTERS)],
        ]);

        $filters['payment'] ??= $list->fromStatus($filters['status'] ?? null);
        unset($filters['status']);
        $filters['mode'] ??= 'date';
        $filters['date'] ??= today()->toDateString();
        $filters['month'] ??= today()->format('Y-m');

        $query = Reservation::query()
            ->when($filters['mode'] === 'date', fn ($q) => $q->whereDate('date', $filters['date']))
            ->when($filters['mode'] === 'month', fn ($q) => $q
                ->whereYear('date', (int) substr($filters['month'], 0, 4))
                ->whereMonth('date', (int) substr($filters['month'], 5, 2)))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('customer_name', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%")));

        // The overview describes the period and search, before the payment filter.
        $overview = $list->overview($query);
        $list->filterPayment($query, $filters['payment']);

        $summary = (clone $query)->toBase()
            ->selectRaw('COUNT(*) as count')
            ->selectRaw('COALESCE(SUM(CASE WHEN status != ? THEN total_amount ELSE 0 END), 0) as revenue', [ReservationStatus::Cancelled->value])
            ->first();

        $reservations = $query->with(['court', 'customer', 'coachSession.coach'])
            ->orderBy('date')->orderBy('start_hour')->orderBy('court_id')->orderBy('id')
            ->paginate(25)->withQueryString()
            ->through(ReservationPresenter::row(...));

        return Inertia::render('reservations/Index', [
            'reservations' => $reservations,
            'filters' => $filters,
            'summary' => ['count' => (int) ($summary->count ?? 0), 'revenue' => (int) ($summary->revenue ?? 0)],
            'overview' => $overview,
            'courts' => Court::query()->active()->ordered()->get(['id', 'name']),
            'can' => $this->abilities($request),
            'communityOptions' => Community::query()->orderBy('name')->get(['id', 'name']),
            'coachingOptions' => $request->user()?->can('coach-session.manage') ? app(BookingCoachingService::class)->options() : [],
        ]);
    }

    /** BR-07: preview harga + cek bentrok (JSON, dipanggil saat form diisi). */
    public function quote(Request $request, PricingService $pricing, AvailabilityService $availability, BookingCoachingService $coaching, MemberPackageService $packages): JsonResponse
    {
        $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'court_id' => ['required', 'integer'],
            'start_hour' => ['required', 'integer', 'between:0,23'],
            'duration_hours' => ['required', 'integer', 'between:1,24'],
            'racket_qty' => ['nullable', 'integer', 'between:0,12'],
            'discount_amount' => ['nullable', 'integer', 'min:0'],
            'except_id' => ['nullable', 'integer'],
            'coaching_enabled' => ['nullable', 'boolean'],
            'coach_id' => ['required_if:coaching_enabled,1,true', 'nullable', 'integer', 'exists:coaches,id'],
            'participant_count' => ['required_if:coaching_enabled,1,true', 'nullable', 'integer', 'between:1,65535'],
            'customer_id' => ['nullable', 'integer'],
            'use_member_package' => ['nullable', 'boolean'],
            'is_trial' => ['nullable', 'boolean'],
        ]);

        // Query string selalu string → konversi eksplisit (strict_types).
        $date = CarbonImmutable::parse($request->string('date')->toString());
        $start = $request->integer('start_hour');
        $duration = $request->integer('duration_hours');

        $availability->assertWithinOperatingHours($start, $duration);

        $quote = $pricing->quote($date, $start, $duration, $request->integer('racket_qty'), $request->integer('discount_amount'));

        // BR-125: keadaan jatah main gratis hanya untuk member.view.
        $membership = $request->user()?->can('member.view')
            ? $packages->status($request->filled('customer_id') ? $request->integer('customer_id') : null, $date, $duration, $request->filled('except_id') ? $request->integer('except_id') : null)
            : null;
        $trial = $request->boolean('is_trial');
        if ($trial) {
            // BR-140: booking trial gratis.
            $quote = $pricing->trial($quote);
        } elseif ($membership !== null && $request->boolean('use_member_package') && $membership['reason'] === null) {
            $quote = $packages->prepaid($quote);
        }

        return response()->json([
            ...$quote->toArray(),
            'membership' => $membership,
            ...$coaching->quote(
                $request->user(), $date, $start, $duration, $quote->total_amount,
                $request->has('coaching_enabled') && $request->input('coaching_enabled') !== null ? $request->boolean('coaching_enabled') : null,
                $request->filled('coach_id') ? $request->integer('coach_id') : null,
                $request->filled('participant_count') ? $request->integer('participant_count') : null,
                $request->filled('except_id') ? $request->integer('except_id') : null,
                $trial,
            ),
            'has_conflict' => $availability->hasCourtConflict(
                $date,
                $request->integer('court_id'),
                $start,
                $duration,
                $request->filled('except_id') ? $request->integer('except_id') : null,
            ),
        ]);
    }

    public function store(StoreReservationRequest $request, SaveBooking $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $reservation = $action->create($request->storePayload(), $user);

        return $this->toast(__('Booking :code tersimpan — Rp :total', [
            'code' => $reservation->code,
            'total' => number_format($reservation->total_amount, 0, ',', '.'),
        ]));
    }

    public function storeRecurring(StoreRecurringReservationsRequest $request, CreateRecurringReservations $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $action->handle($request->storePayload(), $request->integer('weeks'), $user);
        Inertia::flash('recurring_reservations', $result->toArray());
        Inertia::flash('toast', [
            'type' => $result->skipped === [] ? 'success' : 'warning',
            'message' => sprintf('Booking berulang: %d dibuat, %d tanggal dilewati.', count($result->created), count($result->skipped)),
        ]);

        return back();
    }

    public function update(ReservationRequest $request, Reservation $reservation, SaveBooking $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $action->update($reservation, $request->payload(), $user);

        return $this->toast(__('Booking :code diperbarui.', ['code' => $reservation->code]));
    }

    public function attendance(Request $request, Reservation $reservation, SetAttendance $action): RedirectResponse
    {
        $request->validate(['attendance' => ['present', 'nullable', Rule::enum(Attendance::class)]], [], ['attendance' => 'kehadiran']);
        /** @var User $user */
        $user = $request->user();
        $action->handle($reservation, $request->enum('attendance', Attendance::class), $user);

        return $this->toast(__('Kehadiran booking :code diperbarui.', ['code' => $reservation->code]));
    }

    public function payments(Reservation $reservation): JsonResponse
    {
        return response()->json(
            $reservation->payments()->with('receiver')->orderBy('paid_at')->get()
                ->map(ReservationPresenter::payment(...)),
        );
    }

    public function storePayment(Request $request, Reservation $reservation, RecordReservationPayment $action): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $reservation = $action->handle($reservation, $data['amount'], PaymentMethod::from($data['method']), $user, $data['notes'] ?? null);

        return $this->toast(__('Pembayaran tercatat — :status.', ['status' => $reservation->status->label()]));
    }

    public function cancel(Request $request, Reservation $reservation, CancelReservation $action): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'refund_amount' => ['required', 'integer', 'min:0'],
            'refund_method' => ['nullable', Rule::enum(PaymentMethod::class)],
        ], [], ['reason' => 'alasan', 'refund_amount' => 'nominal pengembalian']);

        /** @var User $user */
        $user = $request->user();
        $action->handle(
            $reservation,
            $data['reason'],
            $data['refund_amount'],
            $user,
            PaymentMethod::from($data['refund_method'] ?? PaymentMethod::Cash->value),
        );

        return $this->toast(__('Booking :code dibatalkan.', ['code' => $reservation->code]), 'info');
    }

    public function destroy(Request $request, Reservation $reservation, DeleteReservation $action): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $action->handle($reservation, $user);

        return $this->toast(__('Booking :code dihapus.', ['code' => $reservation->code]), 'info');
    }

    /**
     * @return array<string, bool>
     */
    private function abilities(Request $request): array
    {
        $user = $request->user();

        return [
            'create' => (bool) $user?->can('reservation.create'),
            'coaching' => (bool) $user?->can('coach-session.manage'),
            'update' => (bool) $user?->can('reservation.update'),
            'cancel' => (bool) $user?->can('reservation.cancel'),
            'delete' => (bool) $user?->can('reservation.delete'),
        ];
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
