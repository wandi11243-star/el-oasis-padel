<?php

declare(strict_types=1);

use App\Actions\Reports\DownloadMonthlyPdf;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Investment\InvestmentReportService;
use App\Services\Reports\MonthlyInvestorReport;
use App\Settings\ClubSettings;
use Illuminate\Support\Facades\View;
use Inertia\Testing\AssertableInertia as Assert;

// M16 Investasi — BR-109

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 24)->setTime(10, 0));
    $settings = app(ClubSettings::class);
    $settings->operation_start_date = '2026-09-01';
    $settings->investment_amount = 6000;
    $settings->save();
});

it('akses halaman mengikuti izin investment.view', function (string $role, int $status) {
    $this->actingAs(User::factory()->withRole($role)->create())->get(route('investment.index'))->assertStatus($status);
})->with([['owner', 200], ['manager', 200], ['investor', 200], ['cashier', 403], ['coach', 403], ['student', 403]]);

it('tamu diarahkan ke login', function () {
    $this->get(route('investment.index'))->assertRedirect(route('login'));
});

it('izin bisa dicabut dari peran dan diberikan ke peran lain oleh Owner', function () {
    $manager = User::factory()->withRole('manager')->create();
    $manager->primaryRole()?->revokePermissionTo('investment.view');
    $this->actingAs($manager->fresh())->get(route('investment.index'))->assertForbidden();

    $custom = User::factory()->create();
    $custom->givePermissionTo('investment.view');
    $this->actingAs($custom)->get(route('investment.index'))->assertOk();
    $this->get(route('home'))->assertRedirect(route('investment.index'));
});

it('tanpa izin laporan hanya BEP yang dikirim', function () {
    Transaction::factory()->create(['date' => '2026-11-01', 'amount' => 1000]);
    $user = User::factory()->create();
    $user->givePermissionTo('investment.view');
    $response = $this->actingAs($user)->get(route('investment.index'))->assertInertia(fn (Assert $page) => $page
        ->component('investment/Index')->where('canReports', false)->where('breakEven.accumulated_profit', 1000)
        ->where('statement', null)->where('monthly', null)->where('transactions', null)
        ->where('categories', [])->where('reportUrl', null));

    $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $response->inertiaPage()['version'],
        'X-Inertia-Partial-Component' => 'investment/Index', 'X-Inertia-Partial-Data' => 'statement,monthly,transactions'])
        ->get(route('investment.index'))->assertOk()
        ->assertJsonPath('props.statement', null)->assertJsonPath('props.monthly', null)->assertJsonPath('props.transactions', null);
});

it('laporan mengikuti rentang bulan inklusif dari buku besar', function () {
    Transaction::factory()->create(['date' => '2026-09-01', 'amount' => 3000]);
    Transaction::factory()->create(['date' => '2026-10-31', 'amount' => 1000]);
    Transaction::factory()->expense()->create(['date' => '2026-10-15', 'amount' => 2500]);
    Transaction::factory()->create(['date' => '2026-11-01', 'amount' => 9000]);
    Transaction::factory()->create(['date' => '2026-08-31', 'amount' => 7000]);

    $this->actingAs(User::factory()->withRole('investor')->create())
        ->get(route('investment.index', ['from' => '2026-09', 'to' => '2026-10']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('usesDefaultPeriod', false)
            ->where('periodLabel', 'Sep 2026 – Okt 2026')
            ->where('statement.revenue', 4000)->where('statement.expenses', 2500)->where('statement.profit', 1500)
            ->where('statement.margin', 37.5)
            ->where('statement.income.0.amount', 4000)->where('statement.income.0.share', fn ($v) => (float) $v === 100.0)
            ->has('monthly', 2)
            ->where('monthly.0', ['month' => '2026-09', 'label' => 'Sep 2026', 'income' => 3000, 'expense' => 0, 'profit' => 3000, 'cumulative_profit' => 3000])
            ->where('monthly.1', ['month' => '2026-10', 'label' => 'Okt 2026', 'income' => 1000, 'expense' => 2500, 'profit' => -1500, 'cumulative_profit' => 1500])
            ->where('transactions.total', 3)
            ->where('breakEven.accumulated_profit', 17500));
});

it('default sejak mulai operasi mencakup transaksi di luar rentang sehingga sama dengan akumulasi BEP', function () {
    Transaction::factory()->create(['date' => '2026-07-10', 'amount' => 500]);
    Transaction::factory()->create(['date' => '2026-12-05', 'amount' => 700]);

    $this->actingAs(User::factory()->withRole('owner')->create())->get(route('investment.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('usesDefaultPeriod', true)
            ->where('filters.from', '2026-07')->where('filters.to', '2026-12')
            ->where('statement.profit', 1200)->where('breakEven.accumulated_profit', 1200)->has('monthly', 6));
});

it('tanpa transaksi rentang default mulai operasi s/d bulan ini', function () {
    $period = app(InvestmentReportService::class)->period(null, null);
    expect($period->start->toDateString())->toBe('2026-09-01')->and($period->end->toDateString())->toBe('2026-11-30');
    $this->actingAs(User::factory()->withRole('owner')->create())->get(route('investment.index'))
        ->assertInertia(fn (Assert $page) => $page->where('statement.margin', null)->where('statement.income', [])->has('monthly', 3));
});

it('rincian bisa difilter jenis', function () {
    Transaction::factory()->create(['date' => '2026-10-01', 'amount' => 1000]);
    Transaction::factory()->expense()->create(['date' => '2026-10-02', 'amount' => 400]);
    $this->actingAs(User::factory()->withRole('owner')->create())
        ->get(route('investment.index', ['type' => 'expense']))
        ->assertInertia(fn (Assert $page) => $page->where('transactions.total', 1)->where('transactions.data.0.amount', 400)
            ->where('transactions.data.0.type', 'expense')->where('statement.revenue', 1000));
});

it('menolak rentang tidak valid', function (array $query, string $field) {
    $this->actingAs(User::factory()->withRole('owner')->create())->get(route('investment.index', $query))->assertSessionHasErrors($field);
})->with([
    [['from' => '2026-13'], 'from'], [['from' => 'abc'], 'from'], [['to' => '1999-01'], 'to'],
    [['from' => '2026-10', 'to' => '2026-09'], 'to'], [['from' => '2000-01', 'to' => '2026-09'], 'to'],
    [['type' => 'lain'], 'type'],
]);

it('dashboard tidak lagi mengirim BEP', function () {
    $this->actingAs(User::factory()->withRole('owner')->create())->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->missing('breakEven'));
});

it('PDF bulanan hanya memuat BEP bila punya izin halaman Investasi', function (bool $allowed) {
    $user = User::factory()->create();
    $user->givePermissionTo($allowed ? ['report.export', 'investment.view'] : ['report.export']);
    $flag = null;
    View::composer('reports.monthly-investor', function ($view) use (&$flag) {
        $flag = $view->getData()['showBreakEven'];
    });
    app(DownloadMonthlyPdf::class)->handle(11, 2026, $user);
    expect($flag)->toBe($allowed);

    $rendered = view('reports.monthly-investor', app(MonthlyInvestorReport::class)->summary(11, 2026) + ['showBreakEven' => $allowed])->render();
    expect(str_contains($rendered, 'Investasi Awal'))->toBe($allowed);
})->with([true, false]);
