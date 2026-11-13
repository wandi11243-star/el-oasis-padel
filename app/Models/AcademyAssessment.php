<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $student_id
 * @property int $class_id
 * @property int $coach_user_id
 * @property string $stage
 * @property Carbon $date
 * @property array<array-key, mixed> $scores
 * @property array<array-key, mixed> $tests
 * @property string $report
 * @property string|null $notes
 * @property string|null $video_url
 */
class AcademyAssessment extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'class_id' => 'integer',
            'coach_user_id' => 'integer',
            'date' => 'date:Y-m-d',
            'scores' => 'array',
            'tests' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('academy')->logUnguarded()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
