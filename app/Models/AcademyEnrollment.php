<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\PostsToLedger;
use App\Models\Concerns\HasFinancialPostings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property int $student_id
 * @property int $package_id
 * @property int|null $class_id
 * @property string $status
 * @property Carbon $start_date
 * @property int $session_quota
 * @property int $makeup_quota
 * @property int|null $price_snapshot
 * @property int $paid_amount
 * @property Carbon|null $paid_on
 * @property string|null $payment_method
 * @property array<array-key, mixed> $targets
 */
class AcademyEnrollment extends Model implements PostsToLedger
{
    use HasFinancialPostings, LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'student_id' => 'integer',
            'package_id' => 'integer',
            'class_id' => 'integer',
            'start_date' => 'date:Y-m-d',
            'session_quota' => 'integer',
            'makeup_quota' => 'integer',
            'price_snapshot' => 'integer',
            'paid_amount' => 'integer',
            'paid_on' => 'date:Y-m-d',
            'targets' => 'array',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('academy')->logUnguarded()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function financialSourceLabel(): string
    {
        return 'Paket Academy #'.$this->id;
    }
}
