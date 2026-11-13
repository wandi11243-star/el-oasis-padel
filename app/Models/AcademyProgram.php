<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $audience
 * @property string $focus
 * @property bool $is_active
 * @property array<array-key, mixed> $curriculum
 * @property array<array-key, mixed> $promotion
 */
class AcademyProgram extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'curriculum' => 'array',
            'promotion' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('academy')->logUnguarded()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
