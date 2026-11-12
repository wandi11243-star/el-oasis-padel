<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $customer_id
 * @property int $monthly_fee
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable $end_date
 * @property-read Customer $customer
 * @property-read Collection<int, MembershipPeriod> $periods
 */
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = ['customer_id', 'monthly_fee', 'start_date', 'end_date', 'created_by'];

    protected function casts(): array
    {
        return ['monthly_fee' => 'integer', 'start_date' => 'immutable_date', 'end_date' => 'immutable_date'];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<MembershipPeriod, $this> */
    public function periods(): HasMany
    {
        return $this->hasMany(MembershipPeriod::class);
    }

    /** @param Builder<Member> $query
     * @return Builder<Member>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('end_date', '>=', today()->toDateString());
    }

    public function isActive(): bool
    {
        return $this->end_date->gte(today());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('member')
            ->logOnly(['customer_id', 'monthly_fee', 'start_date', 'end_date'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
