<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\PostsToLedger;
use App\Models\Concerns\HasFinancialPostings;
use Carbon\CarbonImmutable;
use Database\Factories\MembershipPeriodFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $member_id
 * @property CarbonImmutable $period_start
 * @property CarbonImmutable $period_end
 * @property int $amount harga paket yang dibayar
 * @property int $hours jam paket (BR-141); 0 = periode iuran lama tanpa jam
 * @property int $discount_percent
 * @property string $kind
 * @property bool $is_paid
 * @property-read Member $member
 */
class MembershipPeriod extends Model implements PostsToLedger
{
    /** @use HasFactory<MembershipPeriodFactory> */
    use HasFactory, HasFinancialPostings;

    protected $fillable = ['member_id', 'period_start', 'period_end', 'amount', 'hours', 'discount_percent', 'kind', 'is_paid', 'created_by'];

    protected function casts(): array
    {
        return ['period_start' => 'immutable_date', 'period_end' => 'immutable_date', 'amount' => 'integer', 'hours' => 'integer', 'discount_percent' => 'integer', 'is_paid' => 'boolean'];
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return HasMany<Reservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function financialSourceLabel(): string
    {
        return "Membership #{$this->member_id} · {$this->period_start->toDateString()}";
    }
}
