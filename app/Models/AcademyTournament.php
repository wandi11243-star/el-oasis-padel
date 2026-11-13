<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int|null $club_event_id
 * @property string $name
 * @property string $format
 * @property Carbon $date
 * @property string $start_time
 * @property int $courts
 * @property int $points
 * @property int $rounds
 * @property int|null $program_id
 * @property int|null $fee
 * @property string $status
 * @property array<array-key, mixed> $registrations
 * @property array<array-key, mixed> $teams
 * @property string|null $description
 */
class AcademyTournament extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'courts' => 'integer',
            'points' => 'integer',
            'rounds' => 'integer',
            'program_id' => 'integer',
            'fee' => 'integer',
            'registrations' => 'array',
            'teams' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('academy')->logUnguarded()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
