<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Wajah terdaftar karyawan (BR-122). `descriptors` (sidik, data biometrik)
 * terenkripsi dan disembunyikan dari serialisasi; jangan pernah dikirim ke
 * browser, log, atau activity log.
 *
 * @property int $id
 * @property int $employee_id
 * @property string $model
 * @property list<list<float>> $descriptors
 * @property string|null $photo_path
 * @property Carbon $consent_at
 * @property string $status active|reset
 * @property int|null $created_by
 * @property Carbon|null $reset_at
 * @property int|null $reset_by
 * @property Carbon|null $created_at
 * @property-read Employee $employee
 */
class EmployeeFace extends Model
{
    public const string ACTIVE = 'active';

    public const string RESET = 'reset';

    protected $fillable = ['employee_id', 'model', 'descriptors', 'photo_path', 'consent_at', 'status', 'created_by', 'reset_at', 'reset_by'];

    protected $hidden = ['descriptors'];

    protected function casts(): array
    {
        return ['descriptors' => 'encrypted:array', 'consent_at' => 'datetime', 'reset_at' => 'datetime'];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
