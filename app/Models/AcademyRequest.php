<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int|null $student_id
 * @property int|null $session_id
 * @property int|null $package_id
 * @property int|null $created_by
 * @property string $type
 * @property string $status
 * @property string|null $name
 * @property string|null $phone
 * @property string|null $experience
 * @property string|null $reason
 * @property string|null $response
 */
class AcademyRequest extends Model
{
    use LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'session_id' => 'integer',
            'package_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('academy')->logUnguarded()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
