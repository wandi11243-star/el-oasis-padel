<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\PostsToLedger;
use App\Models\Concerns\HasFinancialPostings;
use Database\Factories\PayrollRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $period
 * @property int $total_amount
 * @property int $employee_count
 * @property list<array{employee_id: int, name: string, salary: int}> $details
 * @property int|null $posted_by
 * @property-read User|null $postedBy
 */
class PayrollRun extends Model implements PostsToLedger
{
    /** @use HasFactory<PayrollRunFactory> */
    use HasFactory, HasFinancialPostings;

    protected $fillable = ['period', 'total_amount', 'employee_count', 'details', 'posted_by'];

    protected function casts(): array
    {
        return ['total_amount' => 'integer', 'employee_count' => 'integer', 'details' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function financialSourceLabel(): string
    {
        return "Payroll {$this->period}";
    }
}
