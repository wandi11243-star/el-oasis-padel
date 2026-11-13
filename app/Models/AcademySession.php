<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $class_id
 * @property int|null $court_block_id
 * @property int $number
 * @property int $week
 * @property Carbon $date
 * @property string $start_time
 * @property string $theme
 * @property string $mode
 * @property array<array-key, mixed> $blocks
 * @property string $status
 * @property string|null $summary
 */
class AcademySession extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'class_id' => 'integer',
            'court_block_id' => 'integer',
            'number' => 'integer',
            'week' => 'integer',
            'date' => 'date:Y-m-d',
            'blocks' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('academy')->logUnguarded()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
