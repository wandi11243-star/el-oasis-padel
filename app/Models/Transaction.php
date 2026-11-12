<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TransactionType;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Buku besar tunggal (ADR-003). source = null → input manual; selain itu
 * dibuat otomatis oleh FinancePostingService dan TIDAK boleh diedit dari
 * menu Keuangan (BR-37).
 *
 * @property int $id
 * @property TransactionType $type
 * @property Carbon $date
 * @property int $category_id
 * @property string $description
 * @property int $amount selalu positif
 * @property string|null $source_type
 * @property int|null $source_id
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read TransactionCategory $category
 * @property-read Model|null $source
 */
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    use LogsActivity {
        shouldLogEvent as protected traitShouldLogEvent;
    }

    protected $fillable = ['type', 'date', 'category_id', 'description', 'amount', 'created_by'];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'date' => 'date',
            'amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TransactionCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(TransactionCategory::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    public function isAutomatic(): bool
    {
        return $this->source_type !== null;
    }

    /**
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopeIncome(Builder $query): Builder
    {
        return $query->where('type', TransactionType::Income);
    }

    /**
     * @param  Builder<Transaction>  $query
     * @return Builder<Transaction>
     */
    public function scopeExpense(Builder $query): Builder
    {
        return $query->where('type', TransactionType::Expense);
    }

    public function getActivitylogOptions(): LogOptions
    {
        // Transaksi otomatis sudah tercatat lewat log modul sumbernya.
        return LogOptions::defaults()->useLogName('finance')
            ->logOnly(['type', 'date', 'description', 'amount'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected function shouldLogEvent(string $eventName): bool
    {
        return ! $this->isAutomatic() && $this->traitShouldLogEvent($eventName);
    }
}
