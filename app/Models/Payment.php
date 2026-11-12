<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Pembayaran / refund (BR-20..23). Refund disimpan dengan amount negatif.
 *
 * @property int $id
 * @property string $payable_type
 * @property int $payable_id
 * @property PaymentKind $kind
 * @property int $amount
 * @property PaymentMethod $method
 * @property Carbon $paid_at
 * @property int|null $received_by
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $receiver
 */
class Payment extends Model
{
    protected $fillable = ['kind', 'amount', 'method', 'paid_at', 'received_by', 'notes'];

    protected function casts(): array
    {
        return [
            'kind' => PaymentKind::class,
            'amount' => 'integer',
            'method' => PaymentMethod::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
