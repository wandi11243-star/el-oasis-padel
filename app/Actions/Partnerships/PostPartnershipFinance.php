<?php

declare(strict_types=1);

namespace App\Actions\Partnerships;

use App\Models\Partnership;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use App\Services\Finance\PostingEntry;
use Illuminate\Validation\ValidationException;

/**
 * BR-34: posting program ke keuangan (idempoten). Income "Sponsorship /
 * Partnership" = nilai kontrak; expense "Marketing" = biaya program.
 */
final class PostPartnershipFinance
{
    public function __construct(private readonly FinancePostingService $poster) {}

    public function handle(Partnership $program, User $by): void
    {
        if ($program->contract_value === 0 && $program->cost === 0) {
            throw ValidationException::withMessages([
                'partnership' => __('Belum ada nilai/biaya untuk diposting.'),
            ]);
        }

        $this->poster->sync($program, [
            PostingEntry::income(
                TransactionCategory::SPONSORSHIP,
                $program->start_date,
                trim("{$program->name} — {$program->partner_name}", ' —'),
                $program->contract_value,
            ),
            PostingEntry::expense(TransactionCategory::MARKETING, $program->start_date, "Biaya program {$program->name}", $program->cost),
        ]);

        activity('partnership')->performedOn($program)->causedBy($by)->event('posted')
            ->log("Posting keuangan program {$program->name}");
    }
}
