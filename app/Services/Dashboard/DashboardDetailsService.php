<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Enums\EventStatus;
use App\Enums\EventVisibility;
use App\Enums\PartnershipStatus;
use App\Enums\ReservationStatus;
use App\Enums\TransactionType;
use App\Models\ClubEvent;
use App\Models\Partnership;
use App\Models\Reservation;
use App\Models\TransactionCategory;
use Illuminate\Support\Facades\DB;

final class DashboardDetailsService
{
    /**
     * BR-59/60: agregasi buku besar, bukan proyeksi modul sumber.
     *
     * @param  list<string>  $excludedSlugs
     * @return list<array{category_id: int, name: string, slug: string, amount: int}>
     */
    public function categoryAmounts(Period $period, TransactionType $type, array $excludedSlugs = []): array
    {
        return array_values(DB::table('transactions')->join('transaction_categories as categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.type', $type->value)
            ->whereBetween('transactions.date', [$period->start->toDateString(), $period->end->toDateString()])
            ->whereNotIn('categories.slug', $excludedSlugs)
            ->select(['categories.id as category_id', 'categories.name', 'categories.slug'])
            ->selectRaw('SUM(transactions.amount) as amount')->groupBy('categories.id', 'categories.name', 'categories.slug')
            ->havingRaw('SUM(transactions.amount) > 0')->orderByDesc('amount')->orderBy('categories.id')->get()
            ->map(fn (object $row): array => ['category_id' => (int) $row->category_id, 'name' => (string) $row->name,
                'slug' => (string) $row->slug, 'amount' => (int) $row->amount])->all());
    }

    /** @return list<array{category_id: int, name: string, slug: string, amount: int}> */
    public function otherIncome(Period $period): array
    {
        return $this->categoryAmounts($period, TransactionType::Income, [TransactionCategory::COURT_RENTAL, TransactionCategory::RACKET_RENTAL]);
    }

    /** @return list<array{source: string, count: int, amount: int}> */
    public function bookingSources(Period $period): array
    {
        return array_values(Reservation::query()->where('status', '!=', ReservationStatus::Cancelled)
            ->whereBetween('date', [$period->start->toDateString(), $period->end->toDateString()])->toBase()
            ->selectRaw('source, COUNT(*) as count, SUM(total_amount) as amount')->groupBy('source')
            ->orderByDesc('amount')->orderBy('source')->get()->map(fn (object $row): array => [
                'source' => (string) $row->source, 'count' => (int) $row->count, 'amount' => (int) $row->amount,
            ])->all());
    }

    /** @return list<array{id: int, name: string, type: string, start_date: string, end_date: string, status: string}> */
    public function upcomingEvents(bool $includeHidden = false): array
    {
        // BR-139: event internal/private hanya untuk pemegang izin event.view.
        return array_values(ClubEvent::query()
            ->when(! $includeHidden, fn ($query) => $query->where('visibility', EventVisibility::Public))
            ->where('end_date', '>=', today()->toDateString())
            ->whereNotIn('status', [EventStatus::Completed, EventStatus::Cancelled])
            ->orderBy('start_date')->orderBy('id')->limit(5)->get()->map(fn (ClubEvent $event): array => [
                'id' => $event->id, 'name' => $event->name, 'type' => $event->type->value,
                'start_date' => $event->start_date->toDateString(), 'end_date' => $event->end_date->toDateString(), 'status' => $event->status->value,
            ])->all());
    }

    /** @return list<array{id: int, name: string, type: string, partner_name: string|null, start_date: string, end_date: string|null, status: string}> */
    public function activePartnerships(): array
    {
        return array_values(Partnership::query()->where('status', PartnershipStatus::Active)->orderByDesc('start_date')->orderByDesc('id')->limit(6)
            ->get()->map(fn (Partnership $partnership): array => [
                'id' => $partnership->id, 'name' => $partnership->name, 'type' => $partnership->type->value,
                'partner_name' => $partnership->partner_name, 'start_date' => $partnership->start_date->toDateString(),
                'end_date' => $partnership->end_date?->toDateString(), 'status' => $partnership->status->value,
            ])->all());
    }
}
