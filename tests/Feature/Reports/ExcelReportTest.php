<?php

declare(strict_types=1);
use App\Actions\Reports\RequestExcelReport;
use App\Actions\Reservations\CreateReservation;
use App\Exports\Sheets\EmployeesSheet;
use App\Exports\Sheets\EventsSheet;
use App\Exports\Sheets\MembersSheet;
use App\Exports\Sheets\MonthlySummarySheet;
use App\Exports\Sheets\PartnershipsSheet;
use App\Jobs\BuildExcelReport;
use App\Models\ClubEvent;
use App\Models\CoachSession;
use App\Models\Court;
use App\Models\Employee;
use App\Models\Member;
use App\Models\Partnership;
use App\Models\ReportExport;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\ReportReady;
use App\Services\Reports\ReportScope;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 11)->setTime(10, 0));
    Storage::fake('local');
});

it('izin laporan dan ekspor diperiksa melalui HTTP', function (string $role, int $status) {
    Bus::fake();
    $this->actingAs(User::factory()->withRole($role)->create());
    $this->get(route('reports.index'))->assertStatus($status);
    $this->get(route('reports.excel'))->assertStatus($status === 200 ? 302 : $status);
})->with([['owner', 200], ['manager', 200], ['investor', 200], ['cashier', 403], ['coach', 403]]);

it('izin view tidak otomatis mengizinkan ekspor dan izin ekspor berdiri sendiri', function () {
    Bus::fake();
    $user = User::factory()->create();
    $user->givePermissionTo('report.view');
    $this->actingAs($user);
    $this->get(route('reports.index'))->assertOk();
    $this->get(route('reports.excel'))->assertForbidden();
    $user->revokePermissionTo('report.view');
    $user->givePermissionTo('report.export');
    $this->get(route('reports.excel'))->assertRedirect();
});

it('investor menerima tujuh sheet sedangkan owner sembilan dan izin modul granular berlaku (BR-90)', function () {
    $scope = app(ReportScope::class);
    $investor = User::factory()->withRole('investor')->create();
    expect($scope->sheets($investor))->toHaveCount(7)->not->toContain('Member', 'Karyawan');
    $investor->givePermissionTo('member.view');
    expect($scope->sheets($investor))->toHaveCount(8)->toContain('Member');
    expect($scope->sheets(User::factory()->withRole('owner')->create()))->toHaveCount(9);
    $this->actingAs($investor)->get(route('reports.index'))->assertInertia(fn (Assert $page) => $page->component('reports/Index')->has('sheets', 8));
});

it('Action mencatat permintaan dan mengantrekan job tanpa menulis ledger', function () {
    Bus::fake();
    $by = User::factory()->withRole('owner')->create();
    $before = Transaction::count();
    $report = app(RequestExcelReport::class)->execute('2026-11-01', '2026-11-30', $by);
    expect($report->status)->toBe('queued')->and($report->sheets)->toHaveCount(9)->and(Transaction::count())->toBe($before);
    Bus::assertDispatched(BuildExcelReport::class, fn ($job) => $job->reportId === $report->id && $job->afterCommit);
    $this->assertDatabaseHas('activity_log', ['subject_type' => 'report_export', 'subject_id' => $report->id, 'event' => 'export']);
});

it('rentang terbalik dan tanggal tidak valid ditolak termasuk tanggal default', function (array $query) {
    Bus::fake();
    $this->actingAs(User::factory()->withRole('owner')->create())->get(route('reports.excel', $query))->assertSessionHasErrors();
    Bus::assertNothingDispatched();
    expect(ReportExport::count())->toBe(0);
})->with([[['from' => '2026-11-12', 'to' => '2026-11-01']], [['from' => '2026-02-30', 'to' => '2026-03-01']], [['from' => '2026-12-01']]]);

it('filter memakai irisan inklusif dan periode tanpa akhir (BR-91)', function () {
    ClubEvent::factory()->create(['start_date' => '2026-10-01', 'end_date' => '2026-11-01']);
    ClubEvent::factory()->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-02']);
    Partnership::factory()->create(['start_date' => '2026-01-01', 'end_date' => null]);
    Partnership::factory()->create(['start_date' => '2026-10-01', 'end_date' => '2026-10-31']);
    Member::factory()->create(['start_date' => '2026-10-01', 'end_date' => '2026-11-01']);
    Member::factory()->create(['start_date' => '2026-12-01', 'end_date' => '2027-01-01']);
    Employee::factory()->create(['start_date' => '2026-11-30']);
    Employee::factory()->create(['start_date' => '2026-12-01']);
    foreach ([EventsSheet::class, PartnershipsSheet::class, MembersSheet::class, EmployeesSheet::class] as $sheet) {
        expect((new $sheet('2026-11-01', '2026-11-30'))->query()->count())->toBe(1);
    }
});

it('job menghasilkan XLSX nyata dengan integer uang teks aman nol dan sembilan sheet (BR-92)', function () {
    Notification::fake();
    $by = User::factory()->withRole('owner')->create();
    $reservation = app(CreateReservation::class)->handle(['date' => '2026-11-11', 'court_id' => Court::firstOrFail()->id, 'start_hour' => 8, 'duration_hours' => 1, 'customer_name' => '=SUM(1,2)', 'source' => 'whatsapp', 'payment_mode' => 'dp', 'payment_amount' => 0], $by);
    $report = ReportExport::factory()->create(['user_id' => $by->id, 'sheets' => app(ReportScope::class)->sheets($by)]);
    // Fixtures tampilan untuk memastikan seluruh mapper benar-benar dieksekusi.
    CoachSession::factory()->create();
    ClubEvent::factory()->create(['start_date' => '2026-10-30', 'end_date' => '2026-11-02']);
    Partnership::factory()->create(['start_date' => '2026-10-01', 'end_date' => null]);
    Member::factory()->create(['start_date' => '2026-10-01', 'end_date' => '2026-11-30']);
    Employee::factory()->create(['start_date' => '2026-10-01']);
    Transaction::factory()->expense()->create(['date' => '2026-11-11']);
    $job = new BuildExcelReport($report->id);
    app()->call([$job, 'handle']);
    $report->refresh();
    expect($report->status)->toBe('ready');
    $book = IOFactory::load(Storage::disk('local')->path($report->path));
    expect($book->getSheetCount())->toBe(9)->and($book->getSheetByName('Reservasi')->getCell('F2')->getValue())->toBe('=SUM(1,2)')
        ->and($book->getSheetByName('Reservasi')->getCell('F2')->getDataType())->toBe('s')
        ->and($book->getSheetByName('Reservasi')->getCell('L2')->getValue())->toBe($reservation->total_amount)
        ->and($book->getSheetByName('Reservasi')->getCell('M2')->getValue())->toBe(0);
    Notification::assertSentTo($by, ReportReady::class);
    foreach (['Sesi Coach', 'Event', 'Promo & Partner', 'Member', 'Pendapatan', 'Pengeluaran', 'Karyawan'] as $title) {
        expect($book->getSheetByName($title)->getHighestDataRow())->toBeGreaterThan(1);
    }
    app()->call([$job, 'handle']);
    Notification::assertSentToTimes($by, ReportReady::class, 1);
    $book->disconnectWorksheets();
});

it('ringkasan bulanan menghitung hanya rentang pilihan dari ledger dan reservasi (BR-52..55/92)', function () {
    Transaction::factory()->create(['date' => '2026-11-11', 'amount' => 1001]);
    Transaction::factory()->expense()->create(['date' => '2026-11-11', 'amount' => 201]);
    Transaction::factory()->create(['date' => '2026-11-01', 'amount' => 99999]);
    $rows = (new MonthlySummarySheet('2026-11-11', '2026-12-01'))->array();
    expect($rows)->toHaveCount(2)->and(array_slice($rows[0], 0, 5))->toBe(['2026-11', 1001, 201, 800, 0])->and($rows[1][1])->toBe(0);
});

it('izin dicabut sebelum job tidak mengekspor data sensitif', function () {
    Notification::fake();
    $user = User::factory()->withRole('investor')->create();
    $user->givePermissionTo('member.view');
    $report = ReportExport::factory()->create(['user_id' => $user->id, 'sheets' => app(ReportScope::class)->sheets($user)]);
    $user->revokePermissionTo('member.view');
    app()->call([new BuildExcelReport($report->id), 'handle']);
    expect($report->fresh()->sheets)->not->toContain('Member');
    $book = IOFactory::load(Storage::disk('local')->path($report->fresh()->path));
    expect($book->getSheetCount())->toBe(7);
    $book->disconnectWorksheets();
});

it('izin ekspor dicabut atau akun nonaktif membatalkan job', function (bool $active) {
    Notification::fake();
    $user = User::factory()->create(['is_active' => $active]);
    if (! $active) {
        $user->givePermissionTo('report.export');
    }
    $report = ReportExport::factory()->create(['user_id' => $user->id]);
    app()->call([new BuildExcelReport($report->id), 'handle']);
    expect($report->fresh()->status)->toBe('failed');
    Storage::disk('local')->assertDirectoryEmpty('reports');
    Notification::assertNothingSent();
})->with([true, false]);

it('unduhan privat hanya untuk pembuat termasuk Owner dan izin diperiksa ulang (BR-90)', function () {
    $user = User::factory()->withRole('investor')->create();
    $report = ReportExport::factory()->create(['user_id' => $user->id, 'status' => 'ready', 'path' => 'reports/private.xlsx']);
    Storage::disk('local')->put($report->path, 'xlsx');
    $this->actingAs($user)->get(route('reports.download', $report))->assertOk()->assertDownload('El Oasis - Laporan 2026-11-30.xlsx');
    $this->actingAs(User::factory()->withRole('owner')->create())->get(route('reports.download', $report))->assertNotFound();
    $report->update(['sheets' => ['Member']]);
    $this->actingAs($user)->get(route('reports.download', $report))->assertForbidden();
    $user->givePermissionTo('member.view');
    $this->get(route('reports.download', $report))->assertOk();
});

it('laporan yang belum siap atau file hilang tidak dapat diunduh', function () {
    $user = User::factory()->withRole('owner')->create();
    $report = ReportExport::factory()->create(['user_id' => $user->id]);
    $this->actingAs($user)->get(route('reports.download', $report))->assertNotFound();
    $report->update(['status' => 'ready', 'path' => 'reports/missing.xlsx']);
    $this->get(route('reports.download', $report))->assertNotFound();
});

it('kegagalan worker ditampilkan tanpa membocorkan pesan internal', function () {
    $report = ReportExport::factory()->create();
    (new BuildExcelReport($report->id))->failed(new RuntimeException('secret'));
    expect($report->fresh()->status)->toBe('failed')->and($report->fresh()->finished_at)->not->toBeNull();
});

it('query chunk tidak kehilangan baris dan notifikasi database tersimpan (BR-92)', function () {
    $by = User::factory()->withRole('investor')->create();
    Transaction::factory()->count(1001)->create(['date' => '2026-11-11', 'amount' => 1]);
    $report = ReportExport::factory()->create(['user_id' => $by->id, 'sheets' => ['Pendapatan']]);
    app()->call([new BuildExcelReport($report->id), 'handle']);
    $book = IOFactory::load(Storage::disk('local')->path($report->fresh()->path));
    expect($book->getActiveSheet()->getHighestDataRow())->toBe(1002)
        ->and($book->getActiveSheet()->getCell('D1002')->getValue())->toBe(1);
    expect($by->notifications()->sole()->data['url'])->toBe(route('reports.download', $report));
    $book->disconnectWorksheets();
});

it('halaman laporan hanya mengirim riwayat pembuat dan tautan dashboard berizin', function () {
    $by = User::factory()->withRole('investor')->create();
    ReportExport::factory()->create(['user_id' => $by->id]);
    ReportExport::factory()->create();
    $this->actingAs($by)->get(route('reports.index'))->assertInertia(fn (Assert $page) => $page->has('exports', 1));
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('reportUrl', fn ($url) => str_contains($url, '/reports/excel?from=')));
    $this->actingAs(User::factory()->withRole('cashier')->create())->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('reportUrl', null));
});
