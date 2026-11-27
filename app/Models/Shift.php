<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ShiftFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Master shift absensi (docs/25 §6, BR-121). Jam disimpan "H:i:s".
 * Selesai ≤ mulai berarti melewati tengah malam.
 *
 * @property int $id
 * @property string $name
 * @property string $start_time
 * @property string $end_time
 * @property string $color
 * @property bool $is_active
 */
class Shift extends Model
{
    /** @use HasFactory<ShiftFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = ['name', 'start_time', 'end_time', 'color', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return HasMany<ShiftAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(ShiftAssignment::class);
    }

    public static function minutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }

    public function crossesMidnight(): bool
    {
        return self::minutes($this->end_time) <= self::minutes($this->start_time);
    }

    public function durationMinutes(): int
    {
        $start = self::minutes($this->start_time);
        $end = self::minutes($this->end_time);

        return $end > $start ? $end - $start : $end + 1440 - $start;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('shift')
            ->logOnly(['name', 'start_time', 'end_time', 'color', 'is_active'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
