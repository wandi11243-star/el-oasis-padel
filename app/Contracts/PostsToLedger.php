<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Sumber transaksi otomatis di buku besar (reservasi, sesi coach, event, …).
 * Implementasi umumnya lewat trait App\Models\Concerns\HasFinancialPostings.
 * Model baru WAJIB juga didaftarkan di morph map (AppServiceProvider).
 */
interface PostsToLedger
{
    /**
     * @return MorphMany<Transaction, covariant Model>
     */
    public function transactions(): MorphMany;

    /** Label singkat untuk tooltip 🔗 di menu Keuangan, mis. "Reservasi RSV-…". */
    public function financialSourceLabel(): string;
}
