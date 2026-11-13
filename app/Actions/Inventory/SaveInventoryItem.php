<?php

declare(strict_types=1);

namespace App\Actions\Inventory;

use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class SaveInventoryItem
{
    /** @param array<string, mixed> $data */
    public function handle(array $data, User $by, ?InventoryItem $item = null): InventoryItem
    {
        Gate::forUser($by)->authorize($item ? 'update' : 'create', $item ?? InventoryItem::class);
        $fields = Validator::make($data, [
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:30'],
            'location' => ['nullable', 'string', 'max:150'],
            'minimum_quantity' => ['required', 'integer', 'between:0,1000000'],
            'is_active' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], ['name' => 'nama barang', 'category' => 'kategori', 'unit' => 'satuan', 'minimum_quantity' => 'stok minimum'])->validate();

        return DB::transaction(function () use ($item, $fields): InventoryItem {
            $saved = $item ? InventoryItem::query()->lockForUpdate()->findOrFail($item->id) : new InventoryItem;
            if ($saved->exists && $saved->unit !== $fields['unit'] && $saved->movements()->exists()) {
                throw ValidationException::withMessages(['unit' => 'Satuan tidak dapat diubah setelah ada pergerakan. Buat barang baru bila satuannya berbeda.']);
            }
            $saved->fill($fields)->save();

            return $saved;
        });
    }
}
