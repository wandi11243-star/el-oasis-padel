<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\PostsToLedger;
use App\Enums\CoachSessionStatus;
use App\Models\Concerns\HasFinancialPostings;
use App\Services\Coaching\CoachPricingService;
use Database\Factories\CoachSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Sesi coach (M4). Tulis HANYA lewat App\Actions\Coaching\*.
 * Status Selesai → income "Coach Booking" + expense "Fee Coach" (BR-32).
 * Bila memilih lapangan → reservasi lapangan terkait (BR-15, ADR-008).
 *
 * @property int $id
 * @property Carbon $date
 * @property int $start_hour
 * @property int $duration_minutes 60, 90, 120, 180
 * @property int $coach_id
 * @property int|null $customer_id
 * @property string $customer_name
 * @property int|null $court_id
 * @property int|null $reservation_id
 * @property CoachSessionStatus $status
 * @property int $rate_snapshot tarif/jam saat dibuat
 * @property int $fee_snapshot fee/jam saat dibuat
 * @property bool $booking_managed
 * @property int $participant_count
 * @property int|null $participant_rate_snapshot
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Coach $coach
 * @property-read Court|null $court
 * @property-read Reservation|null $reservation
 */
class CoachSession extends Model implements PostsToLedger
{
    /** @use HasFactory<CoachSessionFactory> */
    use HasFactory, HasFinancialPostings;

    protected $fillable = [
        'date', 'start_hour', 'duration_minutes', 'coach_id', 'customer_id', 'customer_name',
        'court_id', 'reservation_id', 'status', 'rate_snapshot', 'fee_snapshot', 'notes', 'created_by',
        'booking_managed', 'participant_count', 'participant_rate_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'start_hour' => 'integer',
            'duration_minutes' => 'integer',
            'status' => CoachSessionStatus::class,
            'rate_snapshot' => 'integer',
            'fee_snapshot' => 'integer',
            'booking_managed' => 'boolean',
            'participant_count' => 'integer',
            'participant_rate_snapshot' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Coach, $this>
     */
    public function coach(): BelongsTo
    {
        return $this->belongsTo(Coach::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Court, $this>
     */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /**
     * @return BelongsTo<Reservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /** Biaya ke customer (tarif × jam). */
    public function customerAmount(): int
    {
        if ($this->participant_rate_snapshot !== null) {
            return CoachPricingService::perParticipantSession($this->participant_rate_snapshot, $this->participant_count);
        }

        return CoachPricingService::perHour($this->rate_snapshot, $this->duration_minutes);
    }

    public function coachFee(): int
    {
        return CoachPricingService::perHour($this->fee_snapshot, $this->duration_minutes);
    }

    public function startMinute(): int
    {
        return $this->start_hour * 60;
    }

    public function financialSourceLabel(): string
    {
        return 'Sesi coach #'.$this->id;
    }
}
