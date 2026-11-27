<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EmployeeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property string $name
 * @property string $position
 * @property int $monthly_salary
 * @property CarbonImmutable $start_date
 * @property bool $is_active
 * @property int|null $user_id akun login absen (HRIS), unik
 * @property-read User|null $user
 */
class Employee extends Model
{
    /** @use HasFactory<EmployeeFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = ['name', 'position', 'monthly_salary', 'start_date', 'is_active'];

    protected function casts(): array
    {
        return ['monthly_salary' => 'integer', 'start_date' => 'immutable_date', 'is_active' => 'boolean'];
    }

    /** @return HasMany<ShiftAssignment, $this> */
    public function shiftAssignments(): HasMany
    {
        return $this->hasMany(ShiftAssignment::class);
    }

    /**
     * Wajah aktif terbaru (BR-122).
     *
     * @return HasOne<EmployeeFace, $this>
     */
    public function activeFace(): HasOne
    {
        return $this->hasOne(EmployeeFace::class)->where('status', EmployeeFace::ACTIVE)->latestOfMany();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<Employee>  $query
     * @return Builder<Employee>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('employee')
            ->logOnly(['name', 'position', 'monthly_salary', 'start_date', 'is_active'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
