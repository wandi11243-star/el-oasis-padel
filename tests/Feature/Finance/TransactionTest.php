<?php

declare(strict_types=1);

use App\Actions\Reservations\CreateReservation;
use App\Enums\TransactionType;
use App\Models\Court;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// M8 — Pendapatan & Pengeluaran manual (F1-09), BR-37, docs/02

function categoryId(string $slug): int
{
    return TransactionCategory::idFor($slug);
}

function entry(string $slug, int $amount = 500000): array
{
    return ['date' => '2026-11-11', 'category_id' => categoryId($slug), 'description' => 'Tes', 'amount' => $amount];
}

it('manager input pendapatan & pengeluaran manual', function () {
    $manager = User::factory()->withRole('manager')->create();

    $this->actingAs($manager)->post(route('finance.store', 'income'), entry('fnb'))->assertSessionHasNoErrors();
    $this->actingAs($manager)->post(route('finance.store', 'expenses'), entry('utilities', 1200000))->assertSessionHasNoErrors();

    expect(Transaction::query()->income()->sum('amount'))->toEqual(500000)
        ->and(Transaction::query()->expense()->sum('amount'))->toEqual(1200000);

    $this->actingAs($manager)->get(route('finance.index', ['kind' => 'expenses', 'month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('finance/Index')
            ->where('total', 1200000)
            ->has('transactions.data', 1)
            ->where('transactions.data.0.can_edit', true)
        );
});

it('kasir hanya boleh input F&B / Pro Shop & melihat kategori itu saja', function () {
    $cashier = User::factory()->withRole('cashier')->create();
    Transaction::factory()->create(['category_id' => categoryId('other_income'), 'date' => '2026-11-11']);

    $this->actingAs($cashier)->post(route('finance.store', 'income'), entry('pro_shop'))->assertSessionHasNoErrors();
    $this->actingAs($cashier)->post(route('finance.store', 'income'), entry('other_income'))->assertForbidden();
    $this->actingAs($cashier)->post(route('finance.store', 'expenses'), entry('utilities'))->assertForbidden();
    $this->actingAs($cashier)->get(route('finance.index', 'expenses'))->assertForbidden();

    $this->actingAs($cashier)->get(route('finance.index', ['kind' => 'income', 'month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions.data', 1) // entri "Lainnya" tidak terlihat
            ->has('formCategories', 2)
        );
});

it('investor hanya bisa melihat', function () {
    $investor = User::factory()->withRole('investor')->create();

    $this->actingAs($investor)->get(route('finance.index', 'income'))
        ->assertInertia(fn (Assert $page) => $page->has('formCategories', 0));
    $this->actingAs($investor)->post(route('finance.store', 'income'), entry('fnb'))->assertForbidden();
});

it('kategori sistem tidak bisa dipakai input manual, termasuk oleh owner', function () {
    $owner = User::factory()->withRole('owner')->create();

    $this->actingAs($owner)->post(route('finance.store', 'income'), entry(TransactionCategory::COURT_RENTAL))
        ->assertSessionHasErrors('category_id');
});

it('transaksi otomatis tidak bisa diubah/dihapus dari menu Keuangan, termasuk oleh owner (BR-37)', function () {
    $owner = User::factory()->withRole('owner')->create();
    app(CreateReservation::class)->handle([
        'date' => '2026-11-11', 'court_id' => Court::query()->firstOrFail()->id, 'start_hour' => 8, 'duration_hours' => 1,
        'customer_name' => 'A', 'source' => 'walk_in', 'payment_mode' => 'full',
    ], $owner);
    $auto = Transaction::query()->where('source_type', 'reservation')->firstOrFail();

    $this->actingAs($owner)->put(route('finance.update', ['kind' => 'income', 'transaction' => $auto]), entry('fnb'))
        ->assertSessionHasErrors('transaction');
    $this->actingAs($owner)->delete(route('finance.destroy', ['kind' => 'income', 'transaction' => $auto]))
        ->assertSessionHasErrors('transaction');

    $this->actingAs($owner)->get(route('finance.index', ['kind' => 'income', 'month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.data.0.automatic', true)
            ->where('transactions.data.0.source.label', 'Reservasi '.$auto->source()->first()?->getAttribute('code'))
        );
});

it('kasir hanya bisa mengubah entri F&B miliknya sendiri', function () {
    $cashier = User::factory()->withRole('cashier')->create();
    $other = User::factory()->withRole('cashier')->create();
    $mine = Transaction::factory()->create(['created_by' => $cashier->id, 'type' => TransactionType::Income]);
    $theirs = Transaction::factory()->create(['created_by' => $other->id]);

    $this->actingAs($cashier)->put(route('finance.update', ['kind' => 'income', 'transaction' => $mine]), entry('fnb', 750000))
        ->assertSessionHasNoErrors();
    $this->actingAs($cashier)->delete(route('finance.destroy', ['kind' => 'income', 'transaction' => $theirs]))
        ->assertForbidden();

    expect($mine->fresh()?->amount)->toBe(750000);
});
