<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int|null $tournament_id
 * @property Carbon $date
 * @property int $round
 * @property int $court
 * @property array<array-key, mixed> $team_a
 * @property array<array-key, mixed> $team_b
 * @property string|null $team_a_key
 * @property string|null $team_b_key
 * @property int|null $score_a
 * @property int|null $score_b
 * @property array<array-key, mixed> $stats
 */
class AcademyMatch extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tournament_id' => 'integer',
            'date' => 'date:Y-m-d',
            'round' => 'integer',
            'court' => 'integer',
            'team_a' => 'array',
            'team_b' => 'array',
            'score_a' => 'integer',
            'score_b' => 'integer',
            'stats' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('academy')->logUnguarded()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
