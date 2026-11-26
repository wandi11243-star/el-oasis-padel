<?php

declare(strict_types=1);

use App\Actions\Reservations\CreateReservation;
use App\Models\Court;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// F6-35 — ringkasan bulanan dan tautan sumber transaksi (BR-119)

function financeRow(string $slug, int $amount, string $date = '2026-11-11'): Transaction
{
    return Transaction::factory()->create([
        'category_id' => TransactionCategory::idFor($slug), 'amount' => $amount, 'date' => $date,
    ]);
}

function bookPaid(User $by): Reservation
{
    return app(CreateReservation::class)->handle([
        'date' => '2026-11-11', 'court_id' => Court::query()->firstOrFail()->id, 'start_hour' => 8, 'duration_hours' => 1,
        'customer_name' => 'Uji Ringkasan', 'source' => 'walk_in', 'payment_mode' => 'full',
    ], $by);
}

it('ringkasan menghitung satu bulan dan memisahkan otomatis dari manual', function () {
    $owner = User::factory()->withRole('owner')->create();
    bookPaid($owner);
    $automatic = (int) Transaction::query()->whereNotNull('source_type')->sum('amount');
    $automaticCount = Transaction::query()->whereNotNull('source_type')->count();
    financeRow('fnb', 9_000_000);
    financeRow('fnb', 1_000_000);
    financeRow('pro_shop', 250_000);
    financeRow('other_income', 7_000_000, '2026-10-31'); // bulan lain

    $this->actingAs($owner)->get(route('finance.index', ['kind' => 'income', 'month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('restricted', false)
            ->where('overview.total', 10_250_000 + $automatic)
            ->where('overview.count', 3 + $automaticCount)
            ->where('overview.manual_total', 10_250_000)
            ->where('overview.manual_count', 3)
            ->where('overview.automatic_total', $automatic)
            ->where('overview.automatic_count', $automaticCount)
            ->where('overview.categories.0.slug', 'fnb')
            ->where('overview.categories.0.total', 10_000_000)
            ->where('overview.categories.0.count', 2)
        );
});

it('owner pun tidak diberi tombol ubah di transaksi otomatis atau kategori sistem di form', function () {
    $owner = User::factory()->withRole('owner')->create();
    bookPaid($owner);
    $system = TransactionCategory::query()->where('type', 'income')->where('is_system', true)->pluck('id');

    $this->actingAs($owner)->get(route('finance.index', ['kind' => 'income', 'month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.data.0.automatic', true)
            ->where('transactions.data.0.can_edit', false)
            ->where('formCategories', fn ($categories) => collect($categories)->isNotEmpty()
                && collect($categories)->pluck('id')->intersect($system)->isEmpty())
        );
});

it('filter kategori mengubah daftar dan total daftar, bukan ringkasan', function () {
    $owner = User::factory()->withRole('owner')->create();
    financeRow('fnb', 400_000);
    financeRow('pro_shop', 150_000);

    $this->actingAs($owner)->get(route('finance.index', [
        'kind' => 'income', 'month' => '2026-11', 'category' => TransactionCategory::idFor('pro_shop'),
    ]))->assertInertia(fn (Assert $page) => $page
        ->where('filters.category', TransactionCategory::idFor('pro_shop'))
        ->where('total', 150_000)
        ->has('transactions.data', 1)
        ->where('overview.total', 550_000)
        ->has('overview.categories', 2)
    );
});

it('bulan tanpa transaksi memberi ringkasan kosong', function () {
    $owner = User::factory()->withRole('owner')->create();

    $this->actingAs($owner)->get(route('finance.index', ['kind' => 'expenses', 'month' => '2020-01']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('overview.total', 0)
            ->where('overview.count', 0)
            ->where('overview.manual_total', 0)
            ->has('overview.categories', 0)
        );
});

it('ringkasan kasir hanya berisi kategori yang boleh dilihatnya', function () {
    $cashier = User::factory()->withRole('cashier')->create();
    financeRow('fnb', 300_000);
    financeRow('other_income', 5_000_000);

    $this->actingAs($cashier)->get(route('finance.index', ['kind' => 'income', 'month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('restricted', true)
            ->where('overview.total', 300_000)
            ->where('overview.count', 1)
            ->has('overview.categories', 1)
        );
});

it('tautan sumber hanya dikirim bila penonton boleh membuka halamannya', function () {
    $owner = User::factory()->withRole('owner')->create();
    $reservation = bookPaid($owner);
    $url = route('reservations.index', ['mode' => 'all', 'q' => $reservation->code], false);

    $this->actingAs($owner)->get(route('finance.index', ['kind' => 'income', 'month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.data.0.source.module', 'reservation')
            ->where('transactions.data.0.source.module_label', 'Reservasi')
            ->where('transactions.data.0.source.url', $url)
        );

    // Alamatnya benar-benar membuka booking itu.
    $this->actingAs($owner)->get($url)
        ->assertInertia(fn (Assert $page) => $page->has('reservations.data', 1)
            ->where('reservations.data.0.code', $reservation->code));

    $viewer = User::factory()->create()->givePermissionTo('income.view');

    $this->actingAs($viewer)->get(route('finance.index', ['kind' => 'income', 'month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.data.0.source.module_label', 'Reservasi')
            ->where('transactions.data.0.source.url', null)
        );
});

it('sumber yang sudah dihapus tetap ditandai otomatis tanpa tautan', function () {
    $owner = User::factory()->withRole('owner')->create();
    $reservation = bookPaid($owner);
    // Hapus tanpa lewat Action agar transaksinya tetap ada tanpa sumber.
    Reservation::query()->whereKey($reservation->id)->toBase()->delete();

    $this->actingAs($owner)->get(route('finance.index', ['kind' => 'income', 'month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.data.0.automatic', true)
            ->where('transactions.data.0.source.module_label', 'Reservasi')
            ->where('transactions.data.0.source.label', null)
            ->where('transactions.data.0.source.url', null)
        );
});

it('input manual tidak punya sumber', function () {
    $owner = User::factory()->withRole('owner')->create();
    financeRow('fnb', 100_000);

    $this->actingAs($owner)->get(route('finance.index', ['kind' => 'income', 'month' => '2026-11']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.data.0.source', null)
            ->where('transactions.data.0.category_slug', 'fnb')
        );
});
