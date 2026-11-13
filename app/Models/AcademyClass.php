<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $program_id
 * @property int $coach_user_id
 * @property int $court_id
 * @property string $name
 * @property string $cycle
 * @property Carbon $start_date
 * @property array<array-key, mixed> $days
 * @property string $start_time
 * @property int $duration_minutes
 * @property int $weeks
 * @property int $capacity
 * @property string $status
 */
class AcademyClass extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected $table = 'academy_classes';

    protected function casts(): array
    {
        return [
            'program_id' => 'integer',
            'coach_user_id' => 'integer',
            'court_id' => 'integer',
            'start_date' => 'date:Y-m-d',
            'days' => 'array',
            'duration_minutes' => 'integer',
            'weeks' => 'integer',
            'capacity' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('academy')->logUnguarded()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
