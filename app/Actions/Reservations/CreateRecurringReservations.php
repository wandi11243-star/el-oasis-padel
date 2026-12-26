<?php

declare(strict_types=1);

namespace App\Actions\Reservations;

use App\Data\RecurringReservationResult;
use App\Exceptions\ReservationConflictException;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

final class CreateRecurringReservations
{
    public function __construct(private readonly SaveBooking $create) {}

    /**
     * @param array{
     *     date: string, court_id: int, start_hour: int, duration_hours: int,
     *     community_id?: int|null, is_trial?: bool, customer_id?: int|null, customer_name?: string|null, customer_phone?: string|null,
     *     source: string, racket_qty?: int, discount_amount?: int, notes?: string|null,
     *     payment_mode: 'full'|'dp', payment_amount?: int|null, payment_method?: string|null,
     *     coaching_enabled?: bool|null, coach_id?: int|null, participant_count?: int|null,
     * } $data
     */
    public function handle(array $data, int $weeks, User $by): RecurringReservationResult
    {
        Validator::make(['weeks' => $weeks, 'date' => $data['date']], [
            'weeks' => ['required', 'integer', 'between:1,12'],
            'date' => ['required', 'date_format:Y-m-d'],
        ], [], ['weeks' => 'jumlah minggu', 'date' => 'tanggal'])->validate();

        $firstDate = CarbonImmutable::parse($data['date'])->startOfDay();
        $group = (string) Str::uuid();

        return DB::transaction(function () use ($data, $weeks, $by, $firstDate, $group): RecurringReservationResult {
            $created = [];
            $skipped = [];
            for ($week = 0; $week < $weeks; $week++) {
                $date = $firstDate->addWeeks($week)->toDateString();
                $input = array_replace($data, ['date' => $date, 'recurring_group' => $group]);
                if ($created !== []) {
                    $input['payment_mode'] = 'dp';
                    $input['payment_amount'] = 0;
                }

                try {
                    // Booking dan coaching setiap tanggal memakai savepoint yang sama.
                    $reservation = $this->create->create($input, $by);
                    $created[] = ['id' => $reservation->id, 'code' => (string) $reservation->code,
                        'date' => $reservation->date->toDateString(), 'total_amount' => $reservation->total_amount,
                        'paid_amount' => $reservation->paid_amount];
                } catch (ReservationConflictException $exception) {
                    $skipped[] = ['date' => $date, 'reason' => implode(' ', array_merge(...array_values($exception->errors())))];
                }
            }

            if ($created !== []) {
                activity('reservation')->causedBy($by)->event('recurring_created')
                    ->withProperties(['recurring_group' => $group, 'created' => $created, 'skipped' => $skipped])
                    ->log(sprintf('Membuat booking berulang: %d dibuat, %d tanggal dilewati', count($created), count($skipped)));
            }

            return new RecurringReservationResult($group, $created, $skipped);
        }, attempts: 3);
    }
}
