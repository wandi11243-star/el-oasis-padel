<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\PostsToLedger;
use App\Enums\Attendance;
use App\Enums\BookingSource;
use App\Enums\CoachSessionStatus;
use App\Enums\PaymentState;
use App\Enums\ReservationStatus;
use App\Models\Concerns\HasFinancialPostings;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Reservasi lapangan (M2). Tulis HANYA lewat App\Actions\Reservations\*.
 * Harga adalah snapshot saat dibuat/diubah (BR-06). Activity log ditulis
 * eksplisit oleh Action (deskripsi bermakna), bukan otomatis per kolom.
 *
 * @property int $id
 * @property string|null $code RSV-YYYYMMDD-<id 4 digit>
 * @property Carbon $date
 * @property int $court_id
 * @property int $start_hour
 * @property int $duration_hours
 * @property int|null $community_id
 * @property int|null $member_id member pemilik paket yang dipakai (BR-141)
 * @property int|null $membership_period_id paket jam yang dipotong (BR-141)
 * @property int $promo_amount potongan promo otomatis (BR-142)
 * @property bool $is_trial booking trial pemain baru (BR-140)
 * @property Carbon|null $trial_followed_up_at
 * @property int|null $trial_followed_up_by
 * @property int|null $customer_id
 * @property string $customer_name
 * @property BookingSource $source
 * @property int $racket_qty
 * @property int $court_amount
 * @property int $racket_amount
 * @property int $discount_amount
 * @property int $total_amount
 * @property int $paid_amount
 * @property int $forfeited_amount
 * @property ReservationStatus $status
 * @property Attendance|null $attendance
 * @property string|null $cancelled_reason
 * @property Carbon|null $cancelled_at
 * @property string|null $recurring_group
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Court $court
 * @property-read CoachSession|null $coachSession
 * @property-read Customer|null $customer
 */
class Reservation extends Model implements PostsToLedger
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory, HasFinancialPostings, SoftDeletes;

    protected $fillable = [
        'date', 'court_id', 'start_hour', 'duration_hours', 'customer_id', 'customer_name', 'community_id', 'member_id', 'membership_period_id', 'is_trial',
        'source', 'racket_qty', 'court_amount', 'racket_amount', 'promo_amount', 'discount_amount',
        'total_amount', 'paid_amount', 'forfeited_amount', 'status', 'attendance',
        'cancelled_reason', 'cancelled_at', 'recurring_group', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'start_hour' => 'integer',
            'duration_hours' => 'integer',
            'source' => BookingSource::class,
            'racket_qty' => 'integer',
            'court_amount' => 'integer',
            'racket_amount' => 'integer',
            'promo_amount' => 'integer',
            'discount_amount' => 'integer',
            'total_amount' => 'integer',
            'paid_amount' => 'integer',
            'forfeited_amount' => 'integer',
            'status' => ReservationStatus::class,
            'attendance' => Attendance::class,
            'cancelled_at' => 'datetime',
            'is_trial' => 'boolean',
            'trial_followed_up_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Court, $this>
     */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return HasOne<CoachSession, $this> */
    public function coachSession(): HasOne
    {
        return $this->hasOne(CoachSession::class)->where('status', '!=', CoachSessionStatus::Cancelled)->latest('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function trialFollower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trial_followed_up_by');
    }

    /**
     * @return HasMany<ReservationSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(ReservationSlot::class);
    }

    /**
     * @return MorphMany<Payment, $this>
     */
    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    /**
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', ReservationStatus::Cancelled);
    }

    public function isCancelled(): bool
    {
        return $this->status === ReservationStatus::Cancelled;
    }

    public function endHour(): int
    {
        return $this->start_hour + $this->duration_hours;
    }

    public function remainingAmount(): int
    {
        return max(0, $this->total_amount - $this->paid_amount);
    }

    /** BR-114. Batal menang; tagihan nol dihitung lunas. */
    public function paymentState(): PaymentState
    {
        return match (true) {
            $this->isCancelled() => PaymentState::Cancelled,
            $this->remainingAmount() === 0 => PaymentState::Paid,
            $this->paid_amount <= 0 => PaymentState::Unpaid,
            default => PaymentState::Partial,
        };
    }

    /**
     * Jam-jam yang dipakai, mis. [17, 18].
     *
     * @return list<int>
     */
    public function hours(): array
    {
        return range($this->start_hour, $this->endHour() - 1);
    }

    public function financialSourceLabel(): string
    {
        return 'Reservasi '.($this->code ?? '#'.$this->id);
    }
}
