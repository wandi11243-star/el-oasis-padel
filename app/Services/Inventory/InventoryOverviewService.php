<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Builder;

/** Ringkasan dan daftar "perlu perhatian" Inventaris (BR-116). Hanya membaca. */
final class InventoryOverviewService
{
    public const int ATTENTION_LIMIT = 6;

    /** @return array{active: int, low: int, out: int, damaged: int} */
    public function summary(): array
    {
        return [
            'active' => $this->active()->count(),
            'low' => $this->needsRestock()->count(),
            'out' => $this->needsRestock()->where('available_quantity', 0)->count(),
            'damaged' => $this->active()->where('damaged_quantity', '>', 0)->count(),
        ];
    }

    /**
     * Barang aktif yang perlu diisi, yang paling jauh di bawah minimum lebih dulu.
     *
     * @return list<array<string, mixed>>
     */
    public function attention(): array
    {
        // Safe on unsigned columns: every row here has available <= minimum.
        return array_values($this->needsRestock()
            ->orderByRaw('(minimum_quantity - available_quantity) desc')
            ->orderBy('available_quantity')->orderBy('name')->orderBy('id')
            ->limit(self::ATTENTION_LIMIT)->get()
            ->map(fn (InventoryItem $item): array => $this->row($item))->all());
    }

    /** @return array<string, mixed> */
    public function row(InventoryItem $item): array
    {
        return $item->toArray() + ['stock_state' => $item->stockState()];
    }

    /** @return Builder<InventoryItem> */
    private function active(): Builder
    {
        return InventoryItem::query()->where('is_active', true);
    }

    /** @return Builder<InventoryItem> */
    private function needsRestock(): Builder
    {
        return $this->active()->whereColumn('available_quantity', '<=', 'minimum_quantity');
    }
}
