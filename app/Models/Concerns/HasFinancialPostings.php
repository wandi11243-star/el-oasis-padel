<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Model yang memposting uang ke buku besar (reservasi, sesi coach, event, …).
 * Tulis transaksinya HANYA lewat App\Services\FinancePostingService (BR-30).
 *
 * @mixin Model
 */
trait HasFinancialPostings
{
    /**
     * @return MorphMany<Transaction, $this>
     */
    public function transactions(): MorphMany
    {
        return $this->morphMany(Transaction::class, 'source');
    }

    /** Label singkat sumber untuk tooltip 🔗 di menu Keuangan. */
    abstract public function financialSourceLabel(): string;
}
