<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\PostsToLedger;
use App\Models\Concerns\HasFinancialPostings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** @property int $id
 * @property int $club_event_id
 * @property string $type
 * @property Carbon $date
 * @property int $amount
 * @property string $description
 * @property string $method
 * @property string $token
 */
class EventFinanceEntry extends Model implements PostsToLedger
{
    use HasFinancialPostings, LogsActivity;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['club_event_id' => 'integer', 'amount' => 'integer', 'date' => 'date'];
    }

    public function financialSourceLabel(): string
    {
        return 'Penerimaan/biaya event #'.$this->club_event_id;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('event')->logAll()->logOnlyDirty();
    }
}
