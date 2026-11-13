<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property string $tagline
 * @property string|null $address
 * @property string|null $instagram
 * @property string|null $whatsapp
 * @property int $leave_cutoff_hours
 * @property array<array-key, mixed> $policies
 * @property array<array-key, mixed> $rubric
 */
class AcademySetting extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'leave_cutoff_hours' => 'integer',
            'policies' => 'array',
            'rubric' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('academy')->logUnguarded()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
