<?php

declare(strict_types=1);

use App\Models\InventoryItem;
use App\Models\User;
use App\Services\Inventory\InventoryOverviewService;
use Inertia\Testing\AssertableInertia as Assert;

// BR-116 — keadaan stok, ringkasan, dan daftar perlu perhatian

function stockItem(string $name, int $available, int $minimum, int $damaged = 0, bool $active = true): InventoryItem
{
    // Quantities are not fillable: in the app only movements change them.
    return InventoryItem::query()->forceCreate([
        'name' => $name, 'category' => 'Olahraga', 'unit' => 'buah', 'available_quantity' => $available,
        'minimum_quantity' => $minimum, 'damaged_quantity' => $damaged, 'is_active' => $active,
    ]);
}

it('menentukan keadaan stok dari jumlah, minimum, dan status aktif', function (int $available, int $minimum, bool $active, string $state): void {
    expect(stockItem('Barang', $available, $minimum, active: $active)->stockState())->toBe($state);
})->with([
    'cukup' => [6, 5, true, 'ok'],
    'tepat di minimum' => [5, 5, true, 'low'],
    'habis' => [0, 5, true, 'out'],
    'habis tanpa minimum' => [0, 0, true, 'out'],
    'nonaktif walau habis' => [0, 5, false, 'inactive'],
]);

it('menghitung ringkasan tanpa barang nonaktif; habis termasuk perlu diisi', function (): void {
    stockItem('Aman', 10, 2);
    stockItem('Menipis', 2, 5, damaged: 1);
    stockItem('Habis', 0, 3);
    stockItem('Arsip', 0, 9, damaged: 4, active: false);

    expect(app(InventoryOverviewService::class)->summary())
        ->toBe(['active' => 3, 'low' => 2, 'out' => 1, 'damaged' => 1]);
});

it('mengurutkan perlu perhatian dari kekurangan terbesar dan membatasi enam', function (): void {
    stockItem('Kurang dua', 3, 5);
    stockItem('Kurang sepuluh', 0, 10);
    stockItem('Pas minimum', 4, 4);
    stockItem('Aman', 9, 1);
    foreach (range(1, 6) as $number) {
        stockItem("Kurang satu {$number}", 1, 2);
    }

    $names = array_column(app(InventoryOverviewService::class)->attention(), 'name');

    expect($names)->toHaveCount(InventoryOverviewService::ATTENTION_LIMIT)
        ->and($names[0])->toBe('Kurang sepuluh')
        ->and($names[1])->toBe('Kurang dua')
        ->and($names)->not->toContain('Aman', 'Pas minimum');
});

it('mengirim keadaan stok, filter habis, dan pilihan tampilan ke halaman', function (): void {
    stockItem('Menipis', 2, 5);
    stockItem('Habis', 0, 3);
    $this->actingAs(User::factory()->create()->givePermissionTo('inventory.view'));

    $this->get(route('inventory.index', ['status' => 'out']))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('items.data', 1)
        ->where('items.data.0.name', 'Habis')
        ->where('items.data.0.stock_state', 'out')
        ->where('filters.view', 'cards')
        ->has('attention', 2)
        ->where('can', ['manage' => false, 'move' => false]));
    $this->get(route('inventory.index', ['view' => 'table']))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('filters.view', 'table')->has('items.data', 2));
});
