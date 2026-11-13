<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CourtBlockFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $court_id
 * @property CarbonImmutable $date
 * @property int $start_hour
 * @property int $end_hour
 * @property string $reason
 * @property int|null $club_event_id
 * @property-read Court $court
 */
class CourtBlock extends Model
{
    /** @use HasFactory<CourtBlockFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = ['court_id', 'date', 'start_hour', 'end_hour', 'reason', 'created_by', 'club_event_id'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'start_hour' => 'integer', 'end_hour' => 'integer'];
    }

    /** @return BelongsTo<Court, $this> */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('court_block')
            ->logOnly(['court_id', 'date', 'start_hour', 'end_hour', 'reason'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
