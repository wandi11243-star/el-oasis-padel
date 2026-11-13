<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property string|null $seed_key
 * @property int|null $program_id
 * @property string $name
 * @property string $kind
 * @property int $sessions
 * @property int $makeup_quota
 * @property int|null $price
 * @property string|null $description
 * @property bool $is_active
 */
class AcademyPackage extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'program_id' => 'integer',
            'sessions' => 'integer',
            'makeup_quota' => 'integer',
            'price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('academy')->logUnguarded()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
