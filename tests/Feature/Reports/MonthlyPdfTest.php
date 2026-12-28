<?php

declare(strict_types=1);

use App\Actions\Coaching\SaveCoachSession;
use App\Actions\CourtBlocks\CreateCourtBlock;
use App\Actions\Members\RegisterMember;
use App\Actions\Reports\DownloadMonthlyPdf;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Models\Coach;
use App\Models\Court;
use App\Models\ReportExport;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Reports\MonthlyInvestorReport;
use App\Services\Reports\ReportFormatter;
use App\Settings\ClubSettings;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 12)->setTime(10, 0));
});

it('unduhan PDF diotorisasi di server menurut permission', function (string $role, int $status) {
    $this->actingAs(User::factory()->withRole($role)->create())
        ->get(route('reports.pdf', ['month' => 11, 'year' => 2026]))->assertStatus($status);
})->with([['owner', 200], ['manager', 200], ['investor', 200], ['cashier', 403], ['coach', 403]]);

it('izin view saja tidak memberi izin PDF dan izin ekspor custom tidak perlu izin dashboard', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('report.view');
    $this->actingAs($user)->get(route('reports.pdf', ['month' => 11, 'year' => 2026]))->assertForbidden();
    $user->givePermissionTo('report.export');
    $this->get(route('reports.pdf', ['month' => 11, 'year' => 2026]))->assertOk();
    $user->revokePermissionTo('report.export');
    $this->get(route('reports.pdf', ['month' => 11, 'year' => 2026]))->assertForbidden();
});

it('tamu tidak dapat mengunduh PDF', function () {
    $this->get(route('reports.pdf', ['month' => 11, 'year' => 2026]))->assertRedirect(route('login'));
});

it('bulan dan tahun wajib valid termasuk untuk Owner (BR-93)', function (array $query, string $field) {
    $this->actingAs(User::factory()->withRole('owner')->create())->get(route('reports.pdf', $query))->assertSessionHasErrors($field);
    expect(Activity::query()->where('log_name', 'report')->count())->toBe(0);
})->with([
    [[], 'month'], [['month' => 11], 'year'], [['month' => 0, 'year' => 2026], 'month'],
    [['month' => 13, 'year' => 2026], 'month'], [['month' => '1.5', 'year' => 2026], 'month'],
    [['month' => 11, 'year' => 1999], 'year'], [['month' => 11, 'year' => 2101], 'year'],
]);

it('ringkasan memakai ledger bulan inklusif sementara BEP seluruh transaksi (BR-52/59/70/93)', function () {
    Transaction::factory()->create(['date' => '2026-11-01', 'amount' => 1001, 'category_id' => TransactionCategory::idFor('fnb')]);
    Transaction::factory()->create(['date' => '2026-11-30', 'amount' => 2001, 'category_id' => TransactionCategory::idFor('fnb')]);
    Transaction::factory()->expense()->create(['date' => '2026-11-15', 'amount' => 1000]);
    Transaction::factory()->create(['date' => '2026-10-31', 'amount' => 4000]);
    Transaction::factory()->create(['date' => '2026-12-01', 'amount' => 5000]);
    $data = app(MonthlyInvestorReport::class)->summary(11, 2026);
    expect($data['financials']['revenue'])->toBe(3002)->and($data['financials']['expenses'])->toBe(1000)
        ->and($data['financials']['profit'])->toBe(2002)->and($data['incomeCategories'][0]['amount'])->toBe(3002)
        ->and($data['expenseCategories'][0]['amount'])->toBe(1000)->and($data['breakEven']->accumulated_profit)->toBe(11002)
        ->and($data['period']->label)->toBe('Bulanan — November 2026');
});

it('KPI mengikuti Action reservasi blokir sesi dan member (BR-54..56/93)', function () {
    $by = User::factory()->withRole('owner')->create();
    $court = Court::query()->ordered()->firstOrFail();
    $book = fn (int $hour) => app(CreateReservation::class)->handle([
        'date' => '2026-11-11', 'court_id' => $court->id, 'start_hour' => $hour, 'duration_hours' => 1,
        'customer_name' => 'Nadia', 'source' => 'whatsapp', 'payment_mode' => 'dp', 'payment_amount' => 0,
    ], $by);
    $book(8);
    app(CancelReservation::class)->handle($book(9), 'Tidak jadi', 0, $by);
    app(CreateCourtBlock::class)->handle(['court_id' => $court->id, 'date' => '2026-11-11', 'start_hour' => 10, 'end_hour' => 12, 'reason' => 'Maintenance'], $by);
    $coach = Coach::factory()->create();
    app(SaveCoachSession::class)->handle(null, ['date' => '2026-11-11', 'start_hour' => 8, 'duration_minutes' => 60, 'coach_id' => $coach->id, 'customer_name' => 'Nadia', 'status' => 'scheduled'], $by);
    app(RegisterMember::class)->handle(['customer_name' => 'Member Baru', 'package_hours' => 10], $by);
    $data = app(MonthlyInvestorReport::class)->summary(11, 2026);
    expect($data['operations']['bookings'])->toBe(1)->and($data['operations']['hours_sold'])->toBe(1)
        ->and($data['operations']['capacity_hours'])->toBe(3 * 17 * 30 - 2)
        ->and($data['operations']['coach_sessions'])->toBe(1)->and($data['operations']['active_members'])->toBe(1);
});

it('PDF nyata langsung terunduh tanpa antrean atau menulis ledger dan aktivitas tercatat', function () {
    $user = User::factory()->withRole('investor')->create();
    $response = $this->actingAs($user)->get(route('reports.pdf', ['month' => 2, 'year' => 2024]));
    $response->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload('El Oasis - Laporan Bulanan 2024-02.pdf');
    expect($response->getContent())->toStartWith('%PDF-')->and(strlen($response->getContent()))->toBeGreaterThan(5000)
        ->and($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
        ->and(Transaction::count())->toBe(0)->and(ReportExport::count())->toBe(0);
    $this->assertDatabaseHas('activity_log', ['log_name' => 'report', 'event' => 'export', 'causer_id' => $user->id]);
    expect(Activity::query()->where('log_name', 'report')->sole()->properties->get('month'))->toBe(2);
    $data = app(MonthlyInvestorReport::class)->summary(2, 2024);
    expect($data['period']->end->toDateString())->toBe('2024-02-29');
});

it('tampilan aman menampilkan investasi nol dan data kosong serta escape nama (BR-73..75/93)', function () {
    $settings = app(ClubSettings::class);
    $settings->investment_amount = 0;
    $settings->club_name = '<script>alert(1)</script>';
    $settings->save();
    $data = app(MonthlyInvestorReport::class)->summary(11, 2026);
    $html = view('reports.monthly-investor', $data)->render();
    expect($html)->toContain('Investasi belum diatur', 'Belum ada pendapatan', 'Belum ada pengeluaran', '&lt;script&gt;', 'Saat Cetak', 'Seluruh buku besar')
        ->not->toContain('<script>', 'NAN', 'INF', 'Sisa Menuju BEP');
    expect($data['financials']['margin'])->toBeNull()->and($data['financials']['profit'])->toBe(0);
});

it('format Rupiah menjaga ketepatan integer besar dan negatif', function () {
    expect(ReportFormatter::rupiah(9007199254740993))->toBe('Rp 9.007.199.254.740.993')
        ->and(ReportFormatter::rupiah(-1500001))->toBe('-Rp 1.500.001')
        ->and(ReportFormatter::rupiah(0))->toBe('Rp 0');
});

it('default pilihan PDF mengikuti akhir filter Excel pada halaman Laporan', function () {
    $this->actingAs(User::factory()->withRole('investor')->create())
        ->get(route('reports.index', ['from' => '2024-01-01', 'to' => '2024-02-29']))
        ->assertInertia(fn (Assert $page) => $page->where('pdfDefaults', ['month' => 2, 'year' => 2024]));
});

it('kategori panjang dapat dirender menjadi PDF beberapa halaman', function () {
    for ($i = 0; $i < 35; $i++) {
        $category = TransactionCategory::factory()->create(['name' => str_repeat('Kategori panjang ', 8).$i]);
        Transaction::factory()->create(['category_id' => $category->id, 'date' => '2026-11-11', 'amount' => 1000]);
    }
    $response = app(DownloadMonthlyPdf::class)->handle(11, 2026, User::factory()->withRole('investor')->create());
    expect($response->getContent())->toStartWith('%PDF-');
    preg_match_all('~/Type\s*/Page\b~', $response->getContent(), $pages);
    expect(count($pages[0]))->toBeGreaterThan(1);
});
