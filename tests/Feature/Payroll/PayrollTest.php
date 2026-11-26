<?php

declare(strict_types=1);

use App\Actions\Employees\DeleteEmployee;
use App\Actions\Employees\SaveEmployee;
use App\Actions\Payroll\RunPayroll;
use App\Enums\TransactionType;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 11)->setTime(10, 0));
});

function savePayrollEmployee(User $by, array $data = [], ?Employee $employee = null): Employee
{
    return app(SaveEmployee::class)->handle($employee, array_merge([
        'name' => 'Dinda', 'position' => 'Admin', 'monthly_salary' => 3500000,
        'start_date' => '2026-06-01', 'is_active' => true,
    ], $data), $by);
}

it('payroll menjumlah karyawan aktif dan memposting expense hari ini (BR-36)', function () {
    $by = User::factory()->withRole('manager')->create();
    $one = savePayrollEmployee($by);
    $two = savePayrollEmployee($by, ['name' => 'Raka', 'monthly_salary' => 4000000]);
    savePayrollEmployee($by, ['name' => 'Nonaktif', 'monthly_salary' => 9000000, 'is_active' => false]);
    $this->actingAs($by);
    $run = app(RunPayroll::class)->handle('2026-07', $by);
    $entry = $run->transactions()->sole();

    expect($run->total_amount)->toBe(7500000)->and($run->employee_count)->toBe(2)
        ->and($run->details)->toBe([
            ['employee_id' => $one->id, 'name' => 'Dinda', 'salary' => 3500000],
            ['employee_id' => $two->id, 'name' => 'Raka', 'salary' => 4000000],
        ])->and($run->posted_by)->toBe($by->id)
        ->and($entry->type)->toBe(TransactionType::Expense)
        ->and($entry->date->toDateString())->toBe('2026-11-11')
        ->and($entry->amount)->toBe(7500000)
        ->and($entry->description)->toBe('Gaji bulan Jul 2026 (2 karyawan)')
        ->and($entry->category->slug)->toBe('salary')
        ->and($entry->source_type)->toBe('payroll_run')
        ->and($entry->created_by)->toBe($by->id)
        ->and($entry->source?->id)->toBe($run->id)
        ->and(Activity::query()->where('log_name', 'payroll')->where('causer_id', $by->id)->where('event', 'posted')->count())->toBe(1);
});

it('menolak payroll periode yang sama tanpa menggandakan run atau pengeluaran (BR-36)', function () {
    $by = User::factory()->create();
    savePayrollEmployee($by);
    app(RunPayroll::class)->handle('2026-11', $by);
    expect(fn () => app(RunPayroll::class)->handle('2026-11', $by))->toThrow(ValidationException::class);
    expect(PayrollRun::query()->count())->toBe(1)->and(Transaction::query()->count())->toBe(1);
    app(RunPayroll::class)->handle('2026-12', $by);
    expect(PayrollRun::query()->count())->toBe(2)->and(Transaction::query()->count())->toBe(2);
});

it('indeks unik menangkap tabrakan setelah pengecekan awal dan mengembalikan error validasi', function () {
    $by = User::factory()->create();
    savePayrollEmployee($by);
    // Simulasi duplikat muncul setelah exists(), sebelum INSERT utama.
    PayrollRun::creating(function (PayrollRun $run): void {
        DB::table('payroll_runs')->insert($run->getAttributes());
    });
    try {
        app(RunPayroll::class)->handle('2026-11', $by);
        test()->fail('Payroll duplikat seharusnya ditolak.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['period'][0])->toContain('sudah dicatat');
    } finally {
        PayrollRun::flushEventListeners();
    }
    // Kedua INSERT simulasi ada dalam satu transaksi dan seluruhnya dibatalkan.
    expect(PayrollRun::query()->count())->toBe(0)->and(Transaction::query()->count())->toBe(0);
});

it('menolak total nol tanpa run atau posting (BR-36)', function (string $fixture) {
    $by = User::factory()->create();
    if ($fixture === 'zero') {
        savePayrollEmployee($by, ['monthly_salary' => 0]);
    }
    if ($fixture === 'inactive') {
        savePayrollEmployee($by, ['is_active' => false]);
    }
    expect(fn () => app(RunPayroll::class)->handle('2026-11', $by))->toThrow(ValidationException::class);
    expect(PayrollRun::query()->count())->toBe(0)->and(Transaction::query()->count())->toBe(0);
})->with(['empty', 'zero', 'inactive']);

it('menolak format periode tidak valid di Action', function (string $period) {
    $by = User::factory()->create();
    savePayrollEmployee($by);
    expect(fn () => app(RunPayroll::class)->handle($period, $by))->toThrow(ValidationException::class);
    expect(PayrollRun::query()->count())->toBe(0)->and(Transaction::query()->count())->toBe(0);
})->with(['', '2026-13', '2026-00', '2026-1', '2026-11-01', 'November 2026']);

it('snapshot dan posting payroll tetap setelah karyawan diubah atau dihapus', function () {
    $by = User::factory()->create();
    $employee = savePayrollEmployee($by);
    $run = app(RunPayroll::class)->handle('2026-11', $by);
    $snapshot = $run->details;
    savePayrollEmployee($by, ['name' => 'Nama Baru', 'monthly_salary' => 4500000], $employee);
    $next = app(RunPayroll::class)->handle('2026-12', $by);
    app(DeleteEmployee::class)->handle($employee, $by);

    expect($run->fresh()->details)->toEqual($snapshot)
        ->and($run->transactions()->sole()->amount)->toBe(3500000)
        ->and($next->details[0]['name'])->toBe('Nama Baru')
        ->and($next->transactions()->sole()->amount)->toBe(4500000)
        ->and(Employee::query()->count())->toBe(0)
        ->and(PayrollRun::query()->count())->toBe(2);
});

it('gagal menulis buku besar membatalkan payroll dan log dalam satu transaksi', function () {
    $by = User::factory()->create();
    savePayrollEmployee($by);
    $before = Activity::query()->count();
    Transaction::creating(fn () => throw new RuntimeException('Simulasi kegagalan posting'));
    try {
        expect(fn () => app(RunPayroll::class)->handle('2026-11', $by))->toThrow(RuntimeException::class, 'Simulasi kegagalan posting');
    } finally {
        Transaction::flushEventListeners();
        Transaction::clearBootedModels();
    }
    expect(PayrollRun::query()->count())->toBe(0)->and(Transaction::query()->count())->toBe(0)
        ->and(Activity::query()->count())->toBe($before);
});

it('manager mengelola karyawan, melihat total aktif, menjalankan dan melihat riwayat payroll', function () {
    $by = User::factory()->withRole('manager')->create();
    $data = ['name' => 'Dinda', 'position' => 'Admin', 'monthly_salary' => 3500000, 'start_date' => '2026-06-01', 'is_active' => true];
    $this->actingAs($by)->post(route('employees.store'), $data)->assertSessionHasNoErrors();
    $employee = Employee::query()->sole();
    savePayrollEmployee($by, ['name' => 'Nonaktif', 'is_active' => false]);
    $this->get(route('employees.index'))->assertInertia(fn (Assert $page) => $page->component('employees/Index')
        ->has('employees', 2)->where('summary', ['active_count' => 1, 'total_salary' => 3500000])
        ->where('can.manage', true)->where('can.runPayroll', true)->where('defaults.period', '2026-11'));
    $this->put(route('employees.update', $employee), array_merge($data, ['monthly_salary' => 4500000]))->assertSessionHasNoErrors();
    $this->post(route('payroll.store'), ['period' => '2026-11'])->assertSessionHasNoErrors();
    $this->post(route('payroll.store'), ['period' => '2026-11'])->assertSessionHasErrors('period');
    $this->get(route('employees.index'))->assertInertia(fn (Assert $page) => $page
        ->has('payrollRuns', 1)->where('payrollRuns.0.period', '2026-11')
        ->where('payrollRuns.0.total_amount', 4500000)->where('payrollRuns.0.posted_by', $by->name)
        ->where('payrollRuns.0.posted_on', '2026-11-11')
        ->where('payrollRuns.0.details.0.salary', 4500000));
    $this->delete(route('employees.destroy', $employee))->assertSessionHasNoErrors();
    expect(PayrollRun::query()->count())->toBe(1)->and(Transaction::query()->count())->toBe(1);
});

it('kasir investor dan coach ditolak dari data gaji dan semua mutasi', function (string $role) {
    $employee = savePayrollEmployee(User::factory()->create());
    $this->actingAs(User::factory()->withRole($role)->create());
    $this->get(route('employees.index'))->assertForbidden();
    $this->post(route('employees.store'), [])->assertForbidden();
    $this->put(route('employees.update', $employee), [])->assertForbidden();
    $this->delete(route('employees.destroy', $employee))->assertForbidden();
    $this->post(route('payroll.store'), ['period' => '2026-11'])->assertForbidden();
})->with(['cashier', 'investor', 'coach']);

it('izin granular berlaku tanpa pengecekan nama peran', function () {
    savePayrollEmployee(User::factory()->create());
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('employee.view');
    $this->actingAs($viewer)->get(route('employees.index'))->assertInertia(fn (Assert $page) => $page
        ->where('can.manage', false)->where('can.runPayroll', false));
    $this->post(route('payroll.store'), ['period' => '2026-11'])->assertForbidden();
    $this->post(route('employees.store'), [])->assertForbidden();
    $poster = User::factory()->create();
    $poster->givePermissionTo('payroll.run');
    $this->actingAs($poster)->post(route('payroll.store'), ['period' => '2026-11'])->assertSessionHasNoErrors();
    $this->get(route('employees.index'))->assertForbidden();
});

it('owner tetap harus mengikuti validasi periode dan total nol', function () {
    $this->actingAs(User::factory()->withRole('owner')->create());
    $this->post(route('payroll.store'), ['period' => '2026-13'])->assertSessionHasErrors('period');
    $this->post(route('payroll.store'), ['period' => '2026-11'])->assertSessionHasErrors('period');
    expect(PayrollRun::query()->count())->toBe(0);
});

it('pengeluaran payroll tampil dengan sumbernya dan tidak bisa diubah dari Keuangan (BR-37)', function () {
    $by = User::factory()->withRole('owner')->create();
    savePayrollEmployee($by);
    $run = app(RunPayroll::class)->handle('2026-11', $by);
    $entry = $run->transactions()->sole();
    $this->actingAs($by)->get(route('finance.index', ['kind' => 'expenses']))
        ->assertInertia(fn (Assert $page) => $page->where('transactions.data.0.source_label', 'Payroll 2026-11')
            ->where('transactions.data.0.automatic', true));
    $this->put(route('finance.update', ['kind' => 'expenses', 'transaction' => $entry]), [])->assertSessionHasErrors('transaction');
    $this->delete(route('finance.destroy', ['kind' => 'expenses', 'transaction' => $entry]))->assertSessionHasErrors('transaction');
    expect($entry->fresh()->amount)->toBe(3500000)->and(PayrollRun::query()->count())->toBe(1);
});

it('menolak gaji pecahan negatif dan tanggal salah tanpa menyimpan karyawan', function (array $data) {
    $by = User::factory()->create();
    expect(fn () => savePayrollEmployee($by, $data))->toThrow(ValidationException::class);
    expect(Employee::query()->count())->toBe(0);
})->with([
    [['monthly_salary' => -1]], [['monthly_salary' => 10.5]], [['start_date' => '2026-02-30']], [['name' => '']],
]);
