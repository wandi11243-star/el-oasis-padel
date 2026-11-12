<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TransactionType;
use Database\Factories\TransactionCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Kategori pendapatan/pengeluaran (docs/03). Kategori sistem dipakai posting
 * otomatis dan dirujuk lewat slug (konstanta di bawah).
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property TransactionType $type
 * @property bool $is_system
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TransactionCategory extends Model
{
    /** @use HasFactory<TransactionCategoryFactory> */
    use HasFactory, LogsActivity;

    // Slug kategori sistem (income)
    public const string COURT_RENTAL = 'court_rental';

    public const string RACKET_RENTAL = 'racket_rental';

    public const string FNB = 'fnb';

    public const string PRO_SHOP = 'pro_shop';

    public const string COACH_BOOKING = 'coach_booking';

    public const string EVENT_REGISTRATION = 'event_registration';

    public const string MEMBERSHIP = 'membership';

    public const string SPONSORSHIP = 'sponsorship';

    public const string FORFEITED_DEPOSIT = 'forfeited_deposit';

    // Slug kategori sistem (expense)
    public const string SALARY = 'salary';

    public const string MARKETING = 'marketing';

    public const string COACH_FEE = 'coach_fee';

    public const string EVENT_COST = 'event_cost';

    /** Kategori yang boleh diinput user dengan permission income.create-basic. */
    public const array BASIC_INCOME = [self::FNB, self::PRO_SHOP];

    protected $fillable = ['name', 'slug', 'type', 'is_system', 'sort_order'];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'is_system' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'category_id');
    }

    /** Cari id kategori dari slug (memo per request/test lewat once()). */
    public static function idFor(string $slug): int
    {
        return once(fn (): int => (int) static::query()->where('slug', $slug)->valueOrFail('id'));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('settings')
            ->logOnly(['name', 'slug', 'type'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
