<?php

declare(strict_types=1);

namespace App\Services\Reservations;

use App\Enums\Attendance;
use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\Reservation;
use App\Settings\ClubSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar follow-up booking trial (BR-140): trial yang sudah selesai main
 * dikelompokkan belum/sudah dihubungi; trial yang belum main tampil terpisah.
 */
final class TrialFollowUpService
{
    public const TABS = ['pending', 'done', 'upcoming'];

    public const PLACEHOLDERS = ['{nama}', '{tanggal}', '{jam}', '{lapangan}', '{klub}'];

    public function __construct(private readonly ClubSettings $settings) {}

    /** @return Builder<Reservation> */
    public function query(string $tab, ?string $search = null): Builder
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $today = $now->toDateString();
        $hour = $now->hour;

        $query = Reservation::query()
            ->where('is_trial', true)
            ->where('status', '!=', ReservationStatus::Cancelled)
            ->when($search, fn (Builder $q, string $term) => $q->where(fn (Builder $w) => $w
                ->where('customer_name', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%")));

        // Selesai = jam berakhir sudah lewat (jam penuh, WIB).
        $finished = fn (Builder $q) => $q->where(fn (Builder $w) => $w
            ->whereDate('date', '<', $today)
            ->orWhere(fn (Builder $d) => $d->whereDate('date', $today)->whereRaw('start_hour + duration_hours <= ?', [$hour])));

        return match ($tab) {
            'upcoming' => $query->where(fn (Builder $w) => $w
                ->whereDate('date', '>', $today)
                ->orWhere(fn (Builder $d) => $d->whereDate('date', $today)->whereRaw('start_hour + duration_hours > ?', [$hour])))
                ->orderBy('date')->orderBy('start_hour'),
            'done' => $finished($query)->whereNotNull('trial_followed_up_at')->orderByDesc('trial_followed_up_at'),
            default => $finished($query)->whereNull('trial_followed_up_at')
                ->where(fn (Builder $w) => $w->whereNull('attendance')->orWhere('attendance', '!=', Attendance::NoShow))
                ->orderByDesc('date')->orderByDesc('start_hour'),
        };
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        return collect(self::TABS)->mapWithKeys(fn (string $tab): array => [$tab => $this->query($tab)->count()])->all();
    }

    /** @return LengthAwarePaginator<int, array<string, mixed>> */
    public function page(string $tab, ?string $search): LengthAwarePaginator
    {
        return $this->query($tab, $search)->with(['court', 'customer', 'trialFollower'])
            ->paginate(25)->withQueryString()
            ->through(fn (Reservation $r): array => $this->row($r, $tab !== 'upcoming'));
    }

    /**
     * Nomor WA unik (format 62…) semua trial yang perlu dihubungi, untuk daftar siaran WhatsApp.
     *
     * @return list<string>
     */
    public function pendingNumbers(): array
    {
        $numbers = $this->query('pending')->with('customer')->limit(500)->get()
            ->map(fn (Reservation $r): ?string => $this->number($r->customer?->phone))
            ->filter()->unique()->all();

        return array_values($numbers);
    }

    /** @return array<string, mixed> */
    public function row(Reservation $r, bool $withMessage = true): array
    {
        $number = $this->number($r->customer?->phone);
        $message = $withMessage ? $this->message($r) : null;

        return [
            'id' => $r->id,
            'code' => $r->code,
            'date' => $r->date->toDateString(),
            'start_hour' => $r->start_hour,
            'duration_hours' => $r->duration_hours,
            'court_name' => $r->court->name,
            'customer_id' => $r->customer_id,
            'customer_name' => $r->customer_name,
            'customer_phone' => $r->customer?->phone,
            'attendance' => $r->attendance?->value,
            'followed_up_at' => $r->trial_followed_up_at?->toIso8601String(),
            'followed_up_by' => $r->trialFollower?->name,
            'message' => $message,
            'whatsapp_url' => $number !== null && $message !== null ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : null,
        ];
    }

    public function message(Reservation $r, ?string $template = null): string
    {
        return self::render($template ?? $this->settings->trial_follow_up_message, [
            '{nama}' => trim($r->customer_name) ?: 'Kak',
            '{tanggal}' => CarbonImmutable::parse($r->date->toDateString())->settings(['locale' => 'id'])->translatedFormat('j F Y'),
            '{jam}' => sprintf('%02d.00–%02d.00', $r->start_hour, $r->endHour()),
            '{lapangan}' => $r->court->name,
            '{klub}' => $this->settings->club_name,
        ]);
    }

    /** @param array<string, string> $values */
    public static function render(string $template, array $values): string
    {
        return strtr($template, $values);
    }

    private function number(?string $phone): ?string
    {
        $phone = Customer::normalizePhone($phone);

        return $phone !== null && preg_match('/^08[0-9]{8,11}$/D', $phone) ? '62'.substr($phone, 1) : null;
    }
}
