<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int $program_id
 * @property string $name
 * @property string $phone
 * @property string $side
 * @property string $starting_level
 * @property Carbon $joined_on
 * @property bool $is_active
 * @property bool $video_consent
 * @property bool $partner_opt_in
 * @property bool $team_candidate
 * @property string|null $notes
 */
class AcademyStudent extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'program_id' => 'integer',
            'joined_on' => 'date:Y-m-d',
            'is_active' => 'boolean',
            'video_consent' => 'boolean',
            'partner_opt_in' => 'boolean',
            'team_candidate' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('academy')->logUnguarded()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
