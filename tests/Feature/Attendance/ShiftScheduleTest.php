<?php

declare(strict_types=1);

use App\Models\Employee;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

// HRIS H2 — master shift dan jadwal mingguan (docs/25 §6, BR-121).

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 26)->setTime(10, 0)); // Kamis; minggu 23–29 Nov
    $this->manager = User::factory()->withRole('manager')->create();
});

function cell(Employee $e, string $date, string $value): array
{
    return ['employee_id' => $e->id, 'date' => $date, 'value' => $value];
}

it('menambah shift biasa dan shift lewat tengah malam', function () {
    $this->actingAs($this->manager)->post(route('attendance.shifts.store'), [
        'name' => 'Malam', 'start_time' => '22:00', 'end_time' => '06:00', 'color' => '#9B59B6', 'is_active' => true,
    ])->assertSessionHasNoErrors();

    $s = Shift::query()->sole();
    expect($s->start_time)->toBe('22:00:00')->and($s->color)->toBe('#9b59b6')
        ->and($s->crossesMidnight())->toBeTrue()->and($s->durationMinutes())->toBe(480);
    expect(Shift::factory()->make(['start_time' => '07:00:00', 'end_time' => '15:30:00'])->durationMinutes())->toBe(510);
});

it('menolak shift tidak valid', function (array $data, string $field) {
    Shift::factory()->create(['name' => 'Pagi']);
    $valid = ['name' => 'Sore', 'start_time' => '15:00', 'end_time' => '23:00', 'color' => '#2ecc71', 'is_active' => true];
    $this->actingAs($this->manager)->post(route('attendance.shifts.store'), array_merge($valid, $data))->assertSessionHasErrors($field);
})->with([
    [['name' => 'Pagi'], 'name'], [['start_time' => '25:00'], 'start_time'],
    [['end_time' => '15:00'], 'end_time'], [['color' => 'merah'], 'color'],
]);

it('shift yang sudah dipakai tidak bisa dihapus', function () {
    $shift = Shift::factory()->create();
    $unused = Shift::factory()->create(['name' => 'Cadangan']);
    ShiftAssignment::query()->create(['employee_id' => Employee::factory()->create()->id, 'date' => '2026-11-23', 'shift_id' => $shift->id]);

    $this->actingAs($this->manager)->delete(route('attendance.shifts.destroy', $shift))->assertSessionHasErrors('shift');
    $this->actingAs($this->manager)->delete(route('attendance.shifts.destroy', $unused))->assertSessionHasNoErrors();
    expect(Shift::query()->pluck('id')->all())->toBe([$shift->id]);
});

it('menyimpan, mengganti, dan mengosongkan sel jadwal satu minggu', function () {
    $pagi = Shift::factory()->create();
    $e = Employee::factory()->create();
    $route = route('attendance.schedule.save');

    $this->actingAs($this->manager)->put($route, ['week' => '2026-11-23', 'cells' => [
        cell($e, '2026-11-23', (string) $pagi->id), cell($e, '2026-11-24', 'off'), cell($e, '2026-11-25', ''),
    ]])->assertSessionHasNoErrors();
    expect(ShiftAssignment::query()->orderBy('date')->get()->map(fn ($a) => [$a->date->toDateString(), $a->shift_id, $a->is_day_off])->all())
        ->toBe([['2026-11-23', $pagi->id, false], ['2026-11-24', null, true]]);

    $this->actingAs($this->manager)->put($route, ['week' => '2026-11-23', 'cells' => [
        cell($e, '2026-11-23', 'off'), cell($e, '2026-11-24', ''),
    ]])->assertSessionHasNoErrors();
    expect(ShiftAssignment::query()->sole()->is_day_off)->toBeTrue();
});

it('menolak tanggal di luar minggu, minggu bukan Senin, dan shift nonaktif yang baru dipilih', function () {
    $off = Shift::factory()->create(['name' => 'Lama', 'is_active' => false]);
    $e = Employee::factory()->create();
    $route = route('attendance.schedule.save');

    $this->actingAs($this->manager)->put($route, ['week' => '2026-11-23', 'cells' => [cell($e, '2026-11-30', 'off')]])->assertSessionHasErrors('cells.0.date');
    $this->actingAs($this->manager)->put($route, ['week' => '2026-11-24', 'cells' => [cell($e, '2026-11-24', 'off')]])->assertSessionHasErrors('week');
    $this->actingAs($this->manager)->put($route, ['week' => '2026-11-23', 'cells' => [cell($e, '2026-11-23', (string) $off->id)]])->assertSessionHasErrors('cells.0.value');
    $this->actingAs($this->manager)->put($route, ['week' => '2026-11-23', 'cells' => [cell($e, '2026-11-23', '999')]])->assertSessionHasErrors('cells.0.value');
    expect(ShiftAssignment::query()->count())->toBe(0);

    // Sel yang sudah memakai shift nonaktif boleh tetap disimpan.
    ShiftAssignment::query()->create(['employee_id' => $e->id, 'date' => '2026-11-23', 'shift_id' => $off->id]);
    $this->actingAs($this->manager)->put($route, ['week' => '2026-11-23', 'cells' => [cell($e, '2026-11-23', (string) $off->id)]])->assertSessionHasNoErrors();
});

it('salin minggu lalu hanya mengisi sel kosong dan melewati shift nonaktif', function () {
    $pagi = Shift::factory()->create();
    $lama = Shift::factory()->create(['name' => 'Lama', 'is_active' => false]);
    [$a, $b] = Employee::factory()->count(2)->create();
    $inactive = Employee::factory()->create(['is_active' => false]);
    foreach ([[$a, '2026-11-16', $pagi->id, false], [$a, '2026-11-17', null, true], [$b, '2026-11-16', $pagi->id, false],
        [$b, '2026-11-18', $lama->id, false], [$inactive, '2026-11-16', $pagi->id, false]] as [$e, $d, $s, $off]) {
        ShiftAssignment::query()->create(['employee_id' => $e->id, 'date' => $d, 'shift_id' => $s, 'is_day_off' => $off]);
    }
    ShiftAssignment::query()->create(['employee_id' => $b->id, 'date' => '2026-11-23', 'is_day_off' => true]); // sudah terisi

    $this->actingAs($this->manager)->post(route('attendance.schedule.copy'), ['week' => '2026-11-23'])->assertSessionHasNoErrors();

    $week = ShiftAssignment::query()->whereBetween('date', ['2026-11-23', '2026-11-29'])->get()
        ->map(fn ($r) => [$r->employee_id, $r->date->toDateString(), $r->shift_id, $r->is_day_off])->sortBy(fn ($r) => $r[0].$r[1])->values()->all();
    expect($week)->toBe([
        [$a->id, '2026-11-23', $pagi->id, false], [$a->id, '2026-11-24', null, true], [$b->id, '2026-11-23', null, true],
    ]);
});

it('halaman memuat grid minggu berjalan dan izin', function () {
    $pagi = Shift::factory()->create();
    $e = Employee::factory()->create(['name' => 'Rani']);
    Employee::factory()->create(['is_active' => false, 'name' => 'Lama']);
    ShiftAssignment::query()->create(['employee_id' => $e->id, 'date' => '2026-11-27', 'shift_id' => $pagi->id]);

    $this->actingAs($this->manager)->get(route('attendance.index', ['tab' => 'schedule']))
        ->assertInertia(fn (Assert $page) => $page->where('tab', 'schedule')
            ->where('schedule.week', '2026-11-23')->where('schedule.prev', '2026-11-16')->has('schedule.days', 7)
            ->has('schedule.employees', 1)->where("schedule.cells.{$e->id}|2026-11-27", (string) $pagi->id)
            ->where('shifts.0.in_use', true));

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('attendance.view');
    $this->actingAs($viewer)->get(route('attendance.index', ['week' => '2026-11-30']))
        ->assertInertia(fn (Assert $page) => $page->where('schedule.week', '2026-11-30')->where('canManage', false));
    $this->actingAs($viewer)->post(route('attendance.shifts.store'), [])->assertForbidden();
    $this->actingAs($viewer)->put(route('attendance.schedule.save'), [])->assertForbidden();
    $this->actingAs($viewer)->post(route('attendance.schedule.copy'), [])->assertForbidden();
});
