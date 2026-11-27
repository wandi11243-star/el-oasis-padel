<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu absen masuk atau pulang (BR-123). Waktu, jarak, kecocokan wajah,
 * telat, dan status selalu dihitung server.
 *
 * @property int $id
 * @property int $employee_id
 * @property CarbonImmutable $work_date
 * @property string $direction in|out
 * @property CarbonImmutable $punched_at
 * @property string $status valid|pending|rejected
 * @property string|null $reason_code
 * @property string|null $employee_note
 * @property int|null $decided_by
 * @property CarbonImmutable|null $decided_at
 * @property string|null $decision_note
 * @property int|null $shift_id
 * @property string|null $shift_name
 * @property CarbonImmutable|null $shift_start
 * @property CarbonImmutable|null $shift_end
 * @property int $late_minutes
 * @property int $early_leave_minutes
 * @property string|null $lat
 * @property string|null $lng
 * @property int|null $accuracy_m
 * @property int|null $distance_m
 * @property string|null $photo_path
 * @property string|null $face_distance
 * @property bool $face_matched
 * @property string $face_source
 * @property list<string>|null $flags
 * @property string $source
 * @property-read Employee $employee
 */
class AttendancePunch extends Model
{
    public const string IN = 'in';

    public const string OUT = 'out';

    public const string VALID = 'valid';

    public const string PENDING = 'pending';

    public const string REJECTED = 'rejected';

    /** Alasan menunggu persetujuan, urut prioritas (docs/25 §7). */
    public const array REASONS = [
        'outside_area' => 'Di luar area klub atau akurasi lokasi buruk',
        'face_mismatch' => 'Wajah tidak cocok',
        'no_clock_in' => 'Pulang tanpa absen masuk',
        'no_shift' => 'Tidak ada jadwal hari ini',
        'day_off' => 'Jadwal hari ini libur',
        'outside_shift' => 'Di luar jam shift',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'work_date' => 'immutable_date', 'punched_at' => 'immutable_datetime', 'decided_at' => 'immutable_datetime',
            'shift_start' => 'immutable_datetime', 'shift_end' => 'immutable_datetime',
            'late_minutes' => 'integer', 'early_leave_minutes' => 'integer', 'accuracy_m' => 'integer', 'distance_m' => 'integer',
            'face_matched' => 'boolean', 'flags' => 'array',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public static function reasonLabel(?string $code): ?string
    {
        return $code === null ? null : (self::REASONS[$code] ?? $code);
    }
}
