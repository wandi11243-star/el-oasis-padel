<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\PostsToLedger;
use App\Enums\PartnershipStatus;
use App\Enums\PartnershipType;
use App\Models\Concerns\HasFinancialPostings;
use Database\Factories\PartnershipFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Promo, kolaborasi brand, sponsorship, endorse (M6). Posting manual (BR-34).
 *
 * @property int $id
 * @property string $name
 * @property PartnershipType $type
 * @property string|null $partner_name
 * @property Carbon $start_date
 * @property Carbon|null $end_date
 * @property int $contract_value
 * @property int $cost
 * @property string|null $description
 * @property PartnershipStatus $status
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Partnership extends Model implements PostsToLedger
{
    /** @use HasFactory<PartnershipFactory> */
    use HasFactory, HasFinancialPostings, LogsActivity;

    protected $fillable = [
        'name', 'type', 'partner_name', 'start_date', 'end_date', 'contract_value', 'cost',
        'description', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => PartnershipType::class,
            'status' => PartnershipStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'contract_value' => 'integer',
            'cost' => 'integer',
        ];
    }

    public function financialSourceLabel(): string
    {
        return 'Program '.$this->name;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('partnership')
            ->logOnly(['name', 'type', 'partner_name', 'contract_value', 'cost', 'status'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
