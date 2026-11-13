<?php

declare(strict_types=1);

use App\Actions\Inventory\RecordInventoryMovement;
use App\Actions\Inventory\SaveInventoryItem;
use App\Models\InventoryMovement;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->withRole('owner')->create();
    $this->cashier = User::factory()->withRole('cashier')->create();
    $this->actingAs($this->owner);
    $this->item = app(SaveInventoryItem::class)->handle(['name' => 'Raket latihan', 'category' => 'Olahraga', 'unit' => 'buah', 'location' => 'Gudang', 'minimum_quantity' => 2, 'is_active' => true, 'notes' => null], $this->owner);
});

it('menyimpan master umum dan menghitung stok lewat pergerakan tanpa ledger', function () {
    $action = app(RecordInventoryMovement::class);
    foreach ([['received', 10], ['damaged', 3], ['repaired', 1], ['issued', 5], ['written_off', 2]] as [$kind, $qty]) {
        $action->handle($this->item, $kind, $qty, today()->toDateString(), 'Catatan inventaris', $this->owner);
    }
    expect($this->item->fresh()->available_quantity)->toBe(3)
        ->and($this->item->fresh()->damaged_quantity)->toBe(0)
        ->and(InventoryMovement::query()->count())->toBe(5)
        ->and(Transaction::query()->count())->toBe(0);
    $this->assertDatabaseHas('activity_log', ['subject_type' => 'inventory_item', 'event' => 'movement']);
});

it('menolak saldo negatif dan mengembalikan seluruh mutasi', function (string $kind) {
    expect(fn () => app(RecordInventoryMovement::class)->handle($this->item, $kind, 1, today()->toDateString(), 'Uji', $this->owner))->toThrow(ValidationException::class);
    expect($this->item->fresh()->available_quantity)->toBe(0)->and(InventoryMovement::query()->count())->toBe(0);
})->with(['issued', 'damaged', 'repaired', 'written_off']);

it('menolak tanggal mendatang, pecahan, dan mutasi barang nonaktif', function () {
    $url = route('inventory.movement', $this->item);
    $this->post($url, ['kind' => 'received', 'quantity' => 1.5, 'date' => today()->toDateString(), 'notes' => 'Uji'])->assertSessionHasErrors('quantity');
    $this->post($url, ['kind' => 'received', 'quantity' => 1, 'date' => today()->addDay()->toDateString(), 'notes' => 'Uji'])->assertSessionHasErrors('date');
    $this->item->update(['is_active' => false]);
    $this->post($url, ['kind' => 'received', 'quantity' => 1, 'date' => today()->toDateString(), 'notes' => 'Uji'])->assertSessionHasErrors('kind');
    expect(InventoryMovement::query()->count())->toBe(0);
});

it('kasir mencatat stok tetapi tidak mengubah master dan investor ditolak', function () {
    $this->actingAs($this->cashier)->get(route('inventory.index'))->assertOk();
    $this->put(route('inventory.update', $this->item), ['name' => 'Ubah'])->assertForbidden();
    $this->post(route('inventory.movement', $this->item), ['kind' => 'received', 'quantity' => 4, 'date' => today()->toDateString(), 'notes' => 'Stok awal'])->assertSessionHasNoErrors();
    $this->actingAs(User::factory()->withRole('investor')->create())->get(route('inventory.index'))->assertForbidden();
});

it('filter stok rendah dan riwayat terpisah per barang', function () {
    $this->get(route('inventory.index', ['status' => 'low', 'item' => $this->item->id]))->assertInertia(fn (Assert $page) => $page->component('inventory/Index')->has('items.data', 1)->where('summary.low', 1)->where('historyItem.name', 'Raket latihan'));
    $this->actingAs(User::factory()->create())->get(route('inventory.index'))->assertForbidden();
});

it('satuan historis tidak dapat diganti dan saldo tidak bisa ditimpa lewat master', function () {
    app(RecordInventoryMovement::class)->handle($this->item, 'received', 5, today()->toDateString(), 'Stok awal', $this->owner);
    $data = ['name' => 'Raket baru', 'category' => 'Olahraga', 'unit' => 'set', 'location' => 'Gudang', 'minimum_quantity' => 2, 'is_active' => true, 'notes' => null, 'available_quantity' => 9999];
    expect(fn () => app(SaveInventoryItem::class)->handle($data, $this->owner, $this->item))->toThrow(ValidationException::class);
    app(SaveInventoryItem::class)->handle(array_replace($data, ['unit' => 'buah']), $this->owner, $this->item);
    expect($this->item->fresh()->available_quantity)->toBe(5)->and($this->item->fresh()->unit)->toBe('buah');
});
