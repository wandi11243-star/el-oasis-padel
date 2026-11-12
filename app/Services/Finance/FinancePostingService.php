<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Contracts\PostsToLedger;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya penulis transaksi otomatis ke buku besar (BR-30, ADR-003).
 *
 * sync() idempoten: hapus semua transaksi milik sumber, lalu tulis ulang
 * entri yang nominalnya > 0. Aman dipanggil berkali-kali (posting ulang,
 * ganti mode pengakuan omset, edit sumber, dll).
 */
final class FinancePostingService
{
    /** Entri historis tanpa link tetap manual; tidak membuat source otomatis palsu. */
    public function importManual(TransactionType $type, TransactionCategory $category, CarbonInterface $date, string $description, int $amount, User $by): Transaction
    {
        if ($amount <= 0 || $category->type !== $type) {
            throw ValidationException::withMessages(['amount' => 'Nominal atau jenis kategori transaksi tidak valid.']);
        }

        return Transaction::query()->create(['type' => $type, 'category_id' => $category->id, 'date' => $date->toDateString(), 'description' => $description, 'amount' => $amount, 'created_by' => $by->id]);
    }

    /**
     * @param  Model&PostsToLedger  $source
     * @param  iterable<PostingEntry>  $entries
     */
    public function sync(Model $source, iterable $entries): void
    {
        DB::transaction(function () use ($source, $entries): void {
            $source->transactions()->delete();

            foreach ($entries as $entry) {
                if ($entry->amount <= 0) {
                    continue;
                }

                $source->transactions()->create([
                    'type' => $entry->type,
                    'date' => $entry->date->toDateString(),
                    'category_id' => TransactionCategory::idFor($entry->categorySlug),
                    'description' => mb_substr($entry->description, 0, 255),
                    'amount' => $entry->amount,
                    'created_by' => auth()->id(),
                ]);
            }
        });
    }

    /**
     * @param  Model&PostsToLedger  $source
     */
    public function clear(Model $source): void
    {
        $this->sync($source, []);
    }
}
