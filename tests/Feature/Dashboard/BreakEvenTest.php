<?php

declare(strict_types=1);

use App\Actions\Members\RegisterMember;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Dashboard\BreakEvenService;
use App\Settings\ClubSettings;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 11)->setTime(10, 0));
    $settings = app(ClubSettings::class);
    $settings->operation_start_date = '2026-06-01';
    $settings->investment_amount = 6000;
    $settings->save();
});

it('profit akumulasi mencakup seluruh ledger tanpa batas periode atau tanggal operasi (BR-70)', function () {
    Transaction::factory()->create(['date' => '2026-01-01', 'amount' => 1000]);
    Transaction::factory()->create(['date' => '2027-01-01', 'amount' => 2000]);
    Transaction::factory()->expense()->create(['date' => '2026-11-11', 'amount' => 500]);
    $data = app(BreakEvenService::class)->summary();
    expect($data->accumulated_profit)->toBe(2500)->and($data->operating_months)->toBe(6)
        ->and($data->average_monthly_profit)->toBe(417)->and($data->remaining_amount)->toBe(3500)
        ->and($data->estimated_months)->toBe(9);
});

it('bulan operasi inklusif minimal satu termasuk tanggal mulai di masa depan (BR-71)', function (string $start, int $expected) {
    $settings = app(ClubSettings::class);
    $settings->operation_start_date = $start;
    $settings->save();
    expect(app(BreakEvenService::class)->summary()->operating_months)->toBe($expected);
})->with([
    ['2026-11-01', 1], ['2026-11-30', 1], ['2026-12-01', 1],
    ['2027-06-01', 1], ['2026-06-30', 6], ['2025-12-31', 12], ['2024-11-01', 25],
]);

it('rata-rata uang dibulatkan ke Rupiah terdekat termasuk pecahan negatif (BR-72)', function (int $profit, int $expected) {
    $settings = app(ClubSettings::class);
    $settings->operation_start_date = '2026-10-31';
    $settings->save();
    $factory = $profit < 0 ? Transaction::factory()->expense() : Transaction::factory();
    $factory->create(['amount' => abs($profit)]);
    expect(app(BreakEvenService::class)->summary()->average_monthly_profit)->toBe($expected);
})->with([[1, 1], [-1, -1], [1001, 501], [-1001, -501]]);

it('proyeksi memakai rata-rata eksak sehingga pembulatan tampilan tidak memangkas satu bulan (BR-74)', function () {
    $settings = app(ClubSettings::class);
    $settings->investment_amount = 2001;
    $settings->save();
    Transaction::factory()->create(['amount' => 1000]);
    $data = app(BreakEvenService::class)->summary();
    expect($data->average_monthly_profit)->toBe(167)->and($data->estimated_months)->toBe(7)
        ->and($data->estimate_label)->toBe('± 7 bulan lagi');
});

it('profit kecil tetap memiliki proyeksi meski rata-rata tampilan nol', function () {
    $settings = app(ClubSettings::class);
    $settings->investment_amount = 101;
    $settings->save();
    Transaction::factory()->create(['amount' => 1]);
    $data = app(BreakEvenService::class)->summary();
    expect($data->average_monthly_profit)->toBe(0)->and($data->estimated_months)->toBe(600)
        ->and($data->estimate_label)->toBe('± 600 bulan lagi');
});

it('profit nol atau negatif tidak diproyeksikan; ROI negatif dan progres minimal nol (BR-73..75)', function (int $profit, int $average, int $remaining, float $roi) {
    if ($profit < 0) {
        Transaction::factory()->expense()->create(['amount' => -$profit]);
    }
    $data = app(BreakEvenService::class)->summary();
    expect($data->accumulated_profit)->toBe($profit)->and($data->average_monthly_profit)->toBe($average)
        ->and($data->remaining_amount)->toBe($remaining)->and($data->progress_percentage)->toBe(0.0)
        ->and($data->progress_bar_percentage)->toBe(0.0)->and($data->annual_roi_percentage)->toBe($roi)
        ->and($data->estimated_months)->toBeNull()->and($data->estimate_label)->toBe('Belum profitabel');
})->with([[0, 0, 6000, 0.0], [-600, -100, 6600, -20.0]]);

it('BEP tercapai dan lebih dari seratus persen mempertahankan nilai persen dengan bar maksimal seratus (BR-73..75)', function (int $profit, float $progress, float $roi) {
    Transaction::factory()->create(['amount' => $profit]);
    $data = app(BreakEvenService::class)->summary();
    expect($data->remaining_amount)->toBe(0)->and($data->estimated_months)->toBe(0)
        ->and($data->estimate_label)->toBe('✅ Tercapai')->and($data->progress_percentage)->toBe($progress)
        ->and($data->progress_bar_percentage)->toBe(100.0)->and($data->annual_roi_percentage)->toBe($roi);
})->with([[6000, 100.0, 200.0], [9000, 150.0, 300.0]]);

it('investasi nol menampilkan belum diatur tanpa pembagian nol', function (int $profit) {
    $settings = app(ClubSettings::class);
    $settings->investment_amount = 0;
    $settings->save();
    if ($profit !== 0) {
        ($profit < 0 ? Transaction::factory()->expense() : Transaction::factory())->create(['amount' => abs($profit)]);
    }
    $data = app(BreakEvenService::class)->summary();
    expect($data->estimate_label)->toBe('Investasi belum diatur')->and($data->remaining_amount)->toBeNull()
        ->and($data->progress_percentage)->toBeNull()->and($data->progress_bar_percentage)->toBeNull()
        ->and($data->annual_roi_percentage)->toBeNull()->and($data->estimated_months)->toBeNull()
        ->and($data->accumulated_profit)->toBe($profit);
})->with([0, 100, -100]);

it('perkalian proyeksi besar tidak melewati float uang atau overflow integer sementara', function () {
    $settings = app(ClubSettings::class);
    $settings->investment_amount = 9000000000000000;
    $settings->operation_start_date = '1000-01-01';
    $settings->save();
    Transaction::factory()->create(['amount' => 1000000000000000]);
    $data = app(BreakEvenService::class)->summary();
    expect($data->remaining_amount)->toBe(8000000000000000)->and($data->estimated_months)->toBe(98584);
});

it('sumber yang belum diposting tidak dihitung sebagai profit', function () {
    $by = User::factory()->create();
    app(RegisterMember::class)->handle(['customer_name' => 'Belum bayar'], $by);
    expect(app(BreakEvenService::class)->summary()->accumulated_profit)->toBe(0);
    app(RegisterMember::class)->handle(['customer_name' => 'Sudah bayar', 'record_first_payment' => true], $by);
    expect(app(BreakEvenService::class)->summary()->accumulated_profit)->toBe(1500000);
});

it('owner manager dan investor menerima BEP deferred terpisah dari filter dashboard', function (string $role) {
    Transaction::factory()->create(['date' => '2026-01-01', 'amount' => 1000]);
    $this->actingAs(User::factory()->withRole($role)->create())->get(route('dashboard', ['month' => 2, 'year' => 2020]))
        ->assertInertia(fn (Assert $page) => $page->where('financials.revenue', 0)->missing('breakEven')
            ->loadDeferredProps('break-even', fn (Assert $reload) => $reload
                ->where('breakEven.accumulated_profit', 1000)->where('breakEven.operating_months', 6)
                ->where('breakEven.average_monthly_profit', 167)->where('breakEven.estimated_months', 30)));
})->with(['owner', 'manager', 'investor']);

it('kasir tidak menerima investasi BEP atau ROI termasuk request partial langsung', function () {
    $response = $this->actingAs(User::factory()->withRole('cashier')->create())->get(route('dashboard'));
    $response->assertInertia(fn (Assert $page) => $page->where('breakEven', null));
    $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $response->inertiaPage()['version'],
        'X-Inertia-Partial-Component' => 'Dashboard', 'X-Inertia-Partial-Data' => 'breakEven'])
        ->get(route('dashboard'))->assertOk()->assertJsonPath('props.breakEven', null);
});

it('BEP tersedia meski belum ada data operasional', function () {
    $this->actingAs(User::factory()->withRole('owner')->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('hasData', false)
            ->loadDeferredProps('break-even', fn (Assert $reload) => $reload
                ->where('breakEven.accumulated_profit', 0)->where('breakEven.estimate_label', 'Belum profitabel')));
});

it('pencabutan izin keuangan menutup deferred BEP yang sebelumnya tersedia', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(['dashboard.view', 'dashboard.view-financials']);
    $response = $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->missing('breakEven'));
    $user->revokePermissionTo('dashboard.view-financials');
    $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $response->inertiaPage()['version'],
        'X-Inertia-Partial-Component' => 'Dashboard', 'X-Inertia-Partial-Data' => 'breakEven'])
        ->get(route('dashboard'))->assertOk()->assertJsonPath('props.breakEven', null);
});
