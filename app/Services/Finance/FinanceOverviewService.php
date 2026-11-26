<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Models\Transaction;
use App\Models\TransactionCategory;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ringkasan bulanan halaman Pendapatan & Pengeluaran (BR-119).
 */
final class FinanceOverviewService
{
    /**
     * Query harus sudah dibatasi jenis, bulan, dan kategori yang boleh dilihat
     * penonton, tetapi BELUM disaring per kategori: angkanya tetap saat pengguna
     * berpindah kategori. Otomatis = punya sumber modul lain (BR-37).
     *
     * @param  Builder<Transaction>  $query
     * @return array{total: int, count: int, automatic_total: int, automatic_count: int, manual_total: int, manual_count: int, categories: list<array{id: int, name: string, slug: string, total: int, count: int}>}
     */
    public function overview(Builder $query): array
    {
        $rows = (clone $query)->toBase()
            ->select('category_id')
            ->selectRaw('COUNT(*) as entries')
            ->selectRaw('COALESCE(SUM(amount), 0) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN source_type IS NULL THEN 0 ELSE 1 END), 0) as automatic_entries')
            ->selectRaw('COALESCE(SUM(CASE WHEN source_type IS NULL THEN 0 ELSE amount END), 0) as automatic_total')
            ->groupBy('category_id')
            ->get();

        $names = TransactionCategory::query()
            ->whereIn('id', $rows->pluck('category_id'))
            ->get(['id', 'name', 'slug', 'sort_order'])
            ->keyBy('id');

        $categories = [];
        $total = $count = $automaticTotal = $automaticCount = 0;

        foreach ($rows as $row) {
            $total += (int) $row->total;
            $count += (int) $row->entries;
            $automaticTotal += (int) $row->automatic_total;
            $automaticCount += (int) $row->automatic_entries;

            $category = $names->get((int) $row->category_id);

            if ($category === null) {
                continue;
            }

            $categories[] = [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'total' => (int) $row->total,
                'count' => (int) $row->entries,
                'sort_order' => $category->sort_order,
            ];
        }

        // Terbesar dulu; bila sama, mengikuti urutan kategori di Pengaturan.
        usort($categories, fn (array $a, array $b): int => [$b['total'], $a['sort_order']] <=> [$a['total'], $b['sort_order']]);

        return [
            'total' => $total,
            'count' => $count,
            'automatic_total' => $automaticTotal,
            'automatic_count' => $automaticCount,
            'manual_total' => $total - $automaticTotal,
            'manual_count' => $count - $automaticCount,
            'categories' => array_map(fn (array $c): array => [
                'id' => $c['id'],
                'name' => $c['name'],
                'slug' => $c['slug'],
                'total' => $c['total'],
                'count' => $c['count'],
            ], $categories),
        ];
    }
}
