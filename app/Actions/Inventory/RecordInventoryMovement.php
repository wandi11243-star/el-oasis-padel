<?php

declare(strict_types=1);

namespace App\Actions\Inventory;

use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class RecordInventoryMovement
{
    public const array KINDS = ['received' => 'Barang masuk', 'issued' => 'Keluar / habis / hilang', 'damaged' => 'Tandai rusak', 'repaired' => 'Selesai diperbaiki', 'written_off' => 'Hapus barang rusak'];

    public function handle(InventoryItem $item, string $kind, int $quantity, string $date, string $notes, User $by): InventoryMovement
    {
        Gate::forUser($by)->authorize('recordMovement', $item);
        Validator::make(compact('kind', 'quantity', 'date', 'notes'), [
            'kind' => ['required', Rule::in(array_keys(self::KINDS))],
            'quantity' => ['required', 'integer', 'between:1,1000000'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['required', 'string', 'max:1000'],
        ], [], ['quantity' => 'jumlah', 'date' => 'tanggal', 'notes' => 'keterangan'])->validate();

        return DB::transaction(function () use ($item, $kind, $quantity, $date, $notes, $by): InventoryMovement {
            $locked = InventoryItem::query()->lockForUpdate()->findOrFail($item->id);
            if (! $locked->is_active) {
                throw ValidationException::withMessages(['kind' => 'Aktifkan barang sebelum mencatat pergerakan.']);
            }
            $available = $locked->available_quantity;
            $damaged = $locked->damaged_quantity;
            match ($kind) {
                'received' => $available += $quantity,
                'issued' => $available -= $quantity,
                'damaged' => [$available -= $quantity, $damaged += $quantity],
                'repaired' => [$available += $quantity, $damaged -= $quantity],
                'written_off' => $damaged -= $quantity,
                default => null,
            };
            if ($available < 0 || $damaged < 0 || $available > 1000000 || $damaged > 1000000) {
                throw ValidationException::withMessages(['quantity' => 'Jumlah melebihi stok yang tersedia atau batas penyimpanan.']);
            }
            $locked->available_quantity = $available;
            $locked->damaged_quantity = $damaged;
            $locked->save();
            $movement = $locked->movements()->create([
                'kind' => $kind, 'quantity' => $quantity, 'date' => $date, 'notes' => $notes,
                'available_after' => $available, 'damaged_after' => $damaged, 'created_by' => $by->id,
            ]);
            activity('inventory')->performedOn($locked)->causedBy($by)->event('movement')
                ->withProperties(['movement_id' => $movement->id, 'kind' => $kind, 'quantity' => $quantity, 'available_after' => $available, 'damaged_after' => $damaged])
                ->log(self::KINDS[$kind].': '.$quantity.' '.$locked->unit);

            return $movement;
        });
    }
}
