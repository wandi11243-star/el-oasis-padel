<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Contracts\PostsToLedger;
use App\Models\AcademyEnrollment;
use App\Models\ClubEvent;
use App\Models\CoachSession;
use App\Models\EventFinanceEntry;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Academy\AcademyPortal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Asal transaksi otomatis: nama modul, keterangan, dan alamat halaman sumber.
 * Alamat hanya diisi bila penonton boleh membuka halaman itu (BR-119).
 * Relasi `source` harus sudah dimuat.
 */
final class LedgerSourceService
{
    private const array MODULES = [
        'reservation' => 'Reservasi',
        'coach_session' => 'Sesi Coach',
        'club_event' => 'Event',
        'event_finance_entry' => 'Event',
        'partnership' => 'Promo & Partner',
        'membership_period' => 'Member',
        'payroll_run' => 'Payroll',
        'academy_enrollment' => 'Academy',
    ];

    public function __construct(private readonly AcademyPortal $academy) {}

    /**
     * @return array{module: string, module_label: string, label: string|null, url: string|null}|null null = input manual
     */
    public function describe(Transaction $transaction, User $user, Request $request): ?array
    {
        $module = $transaction->source_type;

        if ($module === null) {
            return null;
        }

        $source = $transaction->source;

        return [
            'module' => $module,
            'module_label' => self::MODULES[$module] ?? 'Modul lain',
            'label' => $source instanceof PostsToLedger ? $source->financialSourceLabel() : null,
            // Sumber yang sudah dihapus tidak punya halaman untuk dibuka.
            'url' => $source === null ? null : $this->url($source, $user, $request),
        ];
    }

    private function url(Model $source, User $user, Request $request): ?string
    {
        return match (true) {
            $source instanceof Reservation => $source->code !== null && $user->can('reservation.view')
                ? route('reservations.index', ['mode' => 'all', 'q' => $source->code], false)
                : null,
            $source instanceof CoachSession => $user->can('coach-session.view-all')
                ? route('coach-sessions.index', ['month' => $source->date->format('Y-m'), 'coach' => $source->coach_id], false)
                : null,
            $source instanceof ClubEvent => $this->eventUrl($source->id, $user),
            $source instanceof EventFinanceEntry => $this->eventUrl($source->club_event_id, $user),
            $source instanceof AcademyEnrollment => $user->can('academy.access')
                ? $this->academy->url($request)
                : null,
            default => $this->listUrl((string) $source->getMorphClass(), $user),
        };
    }

    private function eventUrl(int $event, User $user): ?string
    {
        return $user->can('event.view') ? route('events.index', ['event' => $event], false) : null;
    }

    /** Modul yang belum bisa membuka satu data langsung: ke halaman daftarnya. */
    private function listUrl(string $module, User $user): ?string
    {
        [$permission, $name] = match ($module) {
            'partnership' => ['partnership.view', 'partnerships.index'],
            'membership_period' => ['member.view', 'members.index'],
            'payroll_run' => ['employee.view', 'employees.index'],
            default => [null, null],
        };

        return $permission !== null && $user->can($permission) ? route($name, [], false) : null;
    }
}
