<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jadwal satu karyawan pada satu tanggal: shift atau libur (BR-121).
 *
 * @property int $id
 * @property int $employee_id
 * @property CarbonImmutable $date
 * @property int|null $shift_id
 * @property bool $is_day_off
 * @property int|null $created_by
 * @property-read Shift|null $shift
 * @property-read Employee $employee
 */
class ShiftAssignment extends Model
{
    protected $fillable = ['employee_id', 'date', 'shift_id', 'is_day_off', 'created_by'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'is_day_off' => 'boolean'];
    }

    /** @return BelongsTo<Shift, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
