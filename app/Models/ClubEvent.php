<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\PostsToLedger;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Concerns\HasFinancialPostings;
use Database\Factories\ClubEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Event & turnamen (M5, ADR-010). Posting keuangan manual (BR-33).
 *
 * @property int $id
 * @property string $name
 * @property EventType $type
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property int $target_participants
 * @property int|null $registration_fee
 * @property int $registered_count
 * @property int $budget
 * @property int $actual_cost
 * @property string|null $sponsor
 * @property string|null $description
 * @property EventStatus $status
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ClubEvent extends Model implements PostsToLedger
{
    /** @use HasFactory<ClubEventFactory> */
    use HasFactory, HasFinancialPostings, LogsActivity;

    protected $fillable = [
        'name', 'type', 'start_date', 'end_date', 'target_participants', 'registration_fee',
        'registered_count', 'budget', 'actual_cost', 'sponsor', 'description', 'status', 'created_by',
    ];

    /** @return HasOne<AcademyTournament, $this> */
    public function academyTournament(): HasOne
    {
        return $this->hasOne(AcademyTournament::class);
    }

    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'status' => EventStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'target_participants' => 'integer',
            'registration_fee' => 'integer',
            'registered_count' => 'integer',
            'budget' => 'integer',
            'actual_cost' => 'integer',
        ];
    }

    /** Proyeksi masuk = pendaftar × biaya (BR-33). */
    public function projectedIncome(): int
    {
        return $this->registered_count * ($this->registration_fee ?? 0);
    }

    /** Biaya = realisasi bila ada, selain itu budget (BR-33). */
    public function effectiveCost(): int
    {
        return $this->actual_cost > 0 ? $this->actual_cost : $this->budget;
    }

    public function financialSourceLabel(): string
    {
        return 'Event '.$this->name;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('event')
            ->logOnly(['name', 'start_date', 'registered_count', 'registration_fee', 'budget', 'actual_cost', 'status'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
