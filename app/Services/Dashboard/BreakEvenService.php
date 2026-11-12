<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Data\BreakEvenSummary;
use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Settings\ClubSettings;
use Brick\Math\BigInteger;
use Brick\Math\BigRational;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** BR-70..75: seluruh buku besar, terpisah dari periode dashboard. */
final class BreakEvenService
{
    public function __construct(private readonly ClubSettings $settings) {}

    public function summary(): BreakEvenSummary
    {
        $sums = Transaction::query()->groupBy('type')->pluck(DB::raw('SUM(amount)'), 'type');
        $profit = BigInteger::of((string) ($sums[TransactionType::Income->value] ?? '0'))
            ->minus((string) ($sums[TransactionType::Expense->value] ?? '0'));
        $investment = BigInteger::of($this->settings->investment_amount);
        $start = CarbonImmutable::parse($this->settings->operation_start_date);
        $today = CarbonImmutable::today();
        $months = max(1, ($today->year - $start->year) * 12 + ($today->month - $start->month) + 1);

        // Uang tetap integer; rasio memakai pecahan eksak sampai hasil persen.
        $average = $profit->dividedBy($months, RoundingMode::HalfUp)->toInt();
        $remaining = null;
        $progress = null;
        $barProgress = null;
        $roi = null;
        $estimatedMonths = null;
        $estimateLabel = __('Investasi belum diatur');

        if ($investment->isPositive()) {
            $difference = $investment->minus($profit);
            $remaining = $difference->isPositive() ? $difference->toInt() : 0;
            $progress = max(0.0, BigRational::of($profit)->dividedBy($investment)->multipliedBy(100)->toFloat());
            $barProgress = min(100.0, $progress);
            $roi = BigRational::of($profit)->multipliedBy(1200)->dividedBy($months)->dividedBy($investment)->toFloat();

            if ($remaining === 0) {
                $estimatedMonths = 0;
                $estimateLabel = __('✅ Tercapai');
            } elseif (! $profit->isPositive()) {
                $estimateLabel = __('Belum profitabel');
            } else {
                // ceil(sisa / (profit / bulan)) tanpa pembulatan rata-rata atau float uang.
                $estimatedMonths = $difference->multipliedBy($months)->dividedBy($profit, RoundingMode::Ceiling)->toInt();
                $estimateLabel = __('± :months bulan lagi', ['months' => $estimatedMonths]);
            }
        }

        return new BreakEvenSummary(
            investment_amount: $this->settings->investment_amount,
            operation_start_date: $start->toDateString(),
            operating_months: $months,
            accumulated_profit: $profit->toInt(),
            average_monthly_profit: $average,
            remaining_amount: $remaining,
            progress_percentage: $progress,
            progress_bar_percentage: $barProgress,
            annual_roi_percentage: $roi,
            estimated_months: $estimatedMonths,
            estimate_label: $estimateLabel,
        );
    }
}
