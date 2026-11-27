<?php

declare(strict_types=1);

use App\Authorization\Permissions;
use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\EmployeeFace;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\User;
use App\Settings\AttendanceSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

// HRIS H4 — absen masuk/pulang (docs/25 §5.2, §6–7, BR-123).

const VENUE = [0.5070677, 101.4477793];

function punchVector(int $person, int $shot = 0): array
{
    mt_srand($person * 104729);
    $v = array_map(fn () => mt_rand(-1000, 1000) / 1000, range(1, 128));
    if ($shot > 0) {
        mt_srand($person * 104729 + $shot);
        $v = array_map(fn ($x) => $x + 0.05 * mt_rand(-1000, 1000) / 1000, $v);
    }
    $n = sqrt(array_sum(array_map(fn ($x) => $x * $x, $v)));

    return array_map(fn ($x) => $x / $n, $v);
}

beforeEach(function () {
    Storage::fake('local');
    $settings = app(AttendanceSettings::class);
    $settings->venue_lat = VENUE[0];
    $settings->venue_lng = VENUE[1];
    $settings->save();

    $this->user = User::factory()->withRole(Permissions::STAFF_ROLE)->create();
    $this->employee = Employee::factory()->create(['name' => 'Adit']);
    $this->employee->forceFill(['user_id' => $this->user->id])->save();
    EmployeeFace::query()->create(['employee_id' => $this->employee->id, 'model' => 'sface-2021dec-int8', 'consent_at' => now(),
        'descriptors' => [punchVector(1, 1), punchVector(1, 2), punchVector(1, 3)], 'status' => 'active']);
    $this->pagi = Shift::factory()->create(['name' => 'Pagi', 'start_time' => '07:00:00', 'end_time' => '15:00:00']);
    $this->malam = Shift::factory()->create(['name' => 'Malam', 'start_time' => '22:00:00', 'end_time' => '06:00:00']);
    RateLimiter::clear('hris-punch:'.$this->user->id);
});

function assign(Employee $e, string $date, ?Shift $shift, bool $off = false): void
{
    ShiftAssignment::query()->create(['employee_id' => $e->id, 'date' => $date, 'shift_id' => $shift?->id, 'is_day_off' => $off]);
}

function punchAt(string $at, string $direction = 'in', array $override = [])
{
    test()->travelTo(Carbon::parse($at, 'Asia/Jakarta'));

    return test()->actingAs(test()->user)->post("http://hris.eloasispadel.com/hris/punch/{$direction}", array_merge([
        'lat' => VENUE[0] + 0.0001, 'lng' => VENUE[1], 'accuracy' => 12,
        'descriptor' => json_encode(punchVector(1, 4)),
        'photo' => UploadedFile::fake()->image('a.jpg', 320, 427),
    ], $override));
}

function lastPunch(): AttendancePunch
{
    return AttendancePunch::query()->latest('id')->firstOrFail();
}

it('masuk tepat waktu sah, toleransi 5 menit, lalu telat dihitung dari jam mulai + toleransi', function () {
    assign($this->employee, '2026-11-27', $this->pagi);
    punchAt('2026-11-27 07:05:00')->assertSessionHasNoErrors()->assertRedirect(route('hris.home'));
    $p = lastPunch();
    expect($p->status)->toBe('valid')->and($p->late_minutes)->toBe(0)->and($p->work_date->toDateString())->toBe('2026-11-27')
        ->and($p->shift_name)->toBe('Pagi')->and($p->shift_start->format('Y-m-d H:i'))->toBe('2026-11-27 07:00')
        ->and($p->face_matched)->toBeTrue()->and($p->distance_m)->toBe(11);
    Storage::disk('local')->assertExists($p->photo_path);

    assign($this->employee, '2026-11-28', $this->pagi);
    punchAt('2026-11-28 07:20:00')->assertSessionHasNoErrors();
    expect(lastPunch()->late_minutes)->toBe(15)->and(lastPunch()->status)->toBe('valid');
});

it('absen masuk kedua di hari kerja yang sama ditolak dan tidak menimpa', function () {
    assign($this->employee, '2026-11-27', $this->pagi);
    punchAt('2026-11-27 06:50:00')->assertSessionHasNoErrors();
    punchAt('2026-11-27 07:30:00')->assertSessionHasErrors('punch');
    expect(AttendancePunch::query()->count())->toBe(1)->and(lastPunch()->punched_at->format('H:i'))->toBe('06:50');
});

it('pulang dipasangkan dengan masuk, pulang awal dicatat, pulang kedua ditolak', function () {
    assign($this->employee, '2026-11-27', $this->pagi);
    punchAt('2026-11-27 07:00:00');
    punchAt('2026-11-27 14:30:00', 'out')->assertSessionHasNoErrors();
    $out = lastPunch();
    expect($out->direction)->toBe('out')->and($out->status)->toBe('valid')->and($out->early_leave_minutes)->toBe(30)
        ->and($out->work_date->toDateString())->toBe('2026-11-27')->and($out->shift_name)->toBe('Pagi');
    punchAt('2026-11-27 15:10:00', 'out')->assertSessionHasErrors('punch');
});

it('shift malam: masuk 21.50 lalu pulang 06.10 besoknya tetap satu hari kerja (23.30 dan 00.30 WIB)', function () {
    assign($this->employee, '2026-11-27', $this->malam);
    punchAt('2026-11-27 21:50:00')->assertSessionHasNoErrors();
    expect(lastPunch()->work_date->toDateString())->toBe('2026-11-27')->and(lastPunch()->shift_end->format('Y-m-d H:i'))->toBe('2026-11-28 06:00');
    punchAt('2026-11-28 06:10:00', 'out')->assertSessionHasNoErrors();
    expect(lastPunch()->work_date->toDateString())->toBe('2026-11-27')->and(lastPunch()->status)->toBe('valid');

    // Datang 00.30 untuk shift malam kemarin: telat, tetap hari kerja kemarin.
    assign($this->employee, '2026-11-28', $this->malam);
    punchAt('2026-11-29 00:30:00')->assertSessionHasNoErrors();
    expect(lastPunch()->work_date->toDateString())->toBe('2026-11-28')->and(lastPunch()->late_minutes)->toBe(145);

    // 23.30 pada hari dengan shift malam: masuk sah, belum telat dihitung dari 22.05.
    assign($this->employee, '2026-11-29', $this->malam);
    punchAt('2026-11-29 23:30:00')->assertSessionHasNoErrors();
    expect(lastPunch()->work_date->toDateString())->toBe('2026-11-29')->and(lastPunch()->late_minutes)->toBe(85);
});

it('alasan menunggu persetujuan dan wajib tulis alasan', function (Closure $setup, string $at, string $direction, array $override, string $reason) {
    $setup($this->employee);
    punchAt($at, $direction, $override)->assertSessionHasErrors('note');
    expect(AttendancePunch::query()->where('direction', $direction)->count())->toBe(0);

    punchAt($at, $direction, $override + ['note' => 'GPS lemah di ruang ganti'])->assertSessionHasNoErrors();
    $p = lastPunch();
    expect($p->status)->toBe('pending')->and($p->reason_code)->toBe($reason)->and($p->employee_note)->toBe('GPS lemah di ruang ganti');
})->with([
    'di luar radius' => [fn ($e) => assign($e, '2026-11-27', test()->pagi), '2026-11-27 07:00:00', 'in', ['lat' => VENUE[0] + 0.001], 'outside_area'],
    'akurasi buruk' => [fn ($e) => assign($e, '2026-11-27', test()->pagi), '2026-11-27 07:00:00', 'in', ['accuracy' => 150], 'outside_area'],
    'tanpa lokasi' => [fn ($e) => assign($e, '2026-11-27', test()->pagi), '2026-11-27 07:00:00', 'in', ['lat' => null, 'lng' => null, 'accuracy' => null], 'outside_area'],
    'wajah tidak cocok' => [fn ($e) => assign($e, '2026-11-27', test()->pagi), '2026-11-27 07:00:00', 'in', ['descriptor' => json_encode(punchVector(2))], 'face_mismatch'],
    'pulang tanpa masuk' => [fn ($e) => assign($e, '2026-11-27', test()->pagi), '2026-11-27 15:00:00', 'out', [], 'no_clock_in'],
    'tidak ada jadwal' => [fn ($e) => null, '2026-11-27 07:00:00', 'in', [], 'no_shift'],
    'jadwal libur' => [fn ($e) => assign($e, '2026-11-27', null, true), '2026-11-27 07:00:00', 'in', [], 'day_off'],
    'terlalu awal' => [fn ($e) => assign($e, '2026-11-27', test()->pagi), '2026-11-27 03:59:00', 'in', [], 'outside_shift'],
    'setelah shift selesai' => [fn ($e) => assign($e, '2026-11-27', test()->pagi), '2026-11-27 15:01:00', 'in', [], 'outside_shift'],
]);

it('urutan prioritas: di luar area mengalahkan wajah tidak cocok dan tidak ada jadwal', function () {
    punchAt('2026-11-27 07:00:00', 'in', ['lat' => VENUE[0] + 0.01, 'descriptor' => json_encode(punchVector(2)), 'note' => 'x'])->assertSessionHasNoErrors();
    expect(lastPunch()->reason_code)->toBe('outside_area')->and(lastPunch()->face_matched)->toBeFalse();
});

it('pulang lewat batas setelah shift menunggu persetujuan', function () {
    assign($this->employee, '2026-11-27', $this->pagi);
    punchAt('2026-11-27 07:00:00');
    punchAt('2026-11-27 18:01:00', 'out', ['note' => 'lupa'])->assertSessionHasNoErrors();
    expect(lastPunch()->reason_code)->toBe('outside_shift')->and(lastPunch()->early_leave_minutes)->toBe(0);
});

it('lokasi klub belum diatur: jarak tidak diperiksa', function () {
    $s = app(AttendanceSettings::class);
    $s->venue_lat = null;
    $s->venue_lng = null;
    $s->save();
    assign($this->employee, '2026-11-27', $this->pagi);
    punchAt('2026-11-27 07:00:00', 'in', ['lat' => 1.5, 'lng' => 100])->assertSessionHasNoErrors();
    expect(lastPunch()->status)->toBe('valid')->and(lastPunch()->distance_m)->toBeNull();
});

it('menolak tanpa wajah terdaftar, karyawan nonaktif, dan data tidak valid', function () {
    assign($this->employee, '2026-11-27', $this->pagi);
    punchAt('2026-11-27 07:00:00', 'in', ['descriptor' => json_encode(array_fill(0, 128, 1))])->assertSessionHasErrors('descriptor');
    punchAt('2026-11-27 07:00:00', 'in', ['photo' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')])->assertSessionHasErrors('photo');
    punchAt('2026-11-27 07:00:00', 'in', ['lat' => 120])->assertSessionHasErrors('lat');

    EmployeeFace::query()->update(['status' => 'reset']);
    punchAt('2026-11-27 07:00:00')->assertSessionHasErrors('punch');

    EmployeeFace::query()->update(['status' => 'active']);
    $this->employee->update(['is_active' => false]);
    punchAt('2026-11-27 07:00:00')->assertSessionHasErrors('punch');
    expect(AttendancePunch::query()->count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('waktu selalu dari server, bukan kiriman HP', function () {
    assign($this->employee, '2026-11-27', $this->pagi);
    punchAt('2026-11-27 07:00:00', 'in', ['punched_at' => '2026-11-27 06:00:00', 'work_date' => '2026-01-01', 'status' => 'valid', 'employee_id' => 999])
        ->assertSessionHasNoErrors();
    expect(lastPunch()->punched_at->format('Y-m-d H:i'))->toBe('2026-11-27 07:00')->and(lastPunch()->employee_id)->toBe($this->employee->id);
});

it('penanda curiga hanya mencatat, tidak mengubah status', function () {
    assign($this->employee, '2026-11-27', $this->pagi);
    punchAt('2026-11-27 07:00:00', 'in', ['lat' => VENUE[0], 'lng' => VENUE[1], 'accuracy' => 1])->assertSessionHasNoErrors();
    expect(lastPunch()->status)->toBe('valid')->and(lastPunch()->flags)->toBe(['exact_venue', 'odd_accuracy']);
    punchAt('2026-11-27 14:00:00', 'out', ['lat' => VENUE[0], 'lng' => VENUE[1], 'accuracy' => 100])->assertSessionHasNoErrors();
    expect(lastPunch()->flags)->toBe(['same_as_previous', 'exact_venue', 'odd_accuracy']);
});

it('beranda menampilkan shift hari ini, status, tombol berikutnya, dan riwayat', function () {
    assign($this->employee, '2026-11-27', $this->pagi);
    $this->travelTo(Carbon::parse('2026-11-27 06:30:00', 'Asia/Jakarta'));
    $this->actingAs($this->user)->get('http://hris.eloasispadel.com/hris')->assertInertia(fn (Assert $page) => $page
        ->where('today.shift', ['name' => 'Pagi', 'start' => '07:00', 'end' => '15:00'])->where('today.next', 'in')->where('history', []));
    punchAt('2026-11-27 07:12:00');
    $this->actingAs($this->user)->get('http://hris.eloasispadel.com/hris')->assertInertia(fn (Assert $page) => $page
        ->where('today.in.time', '07:12')->where('today.in.late_minutes', 7)->where('today.next', 'out')->has('history', 1)
        ->missing('history.0.lat')->missing('history.0.photo_path'));
    $this->actingAs($this->user)->get('http://hris.eloasispadel.com/hris/punch/out')->assertInertia(fn (Assert $page) => $page->component('hris/Punch')->where('venueSet', true));
    $this->actingAs($this->user)->get('http://hris.eloasispadel.com/hris/punch/lain')->assertNotFound();
});

it('percobaan absen dibatasi 10 per 5 menit', function () {
    assign($this->employee, '2026-11-27', $this->pagi);
    for ($i = 0; $i < 10; $i++) {
        punchAt('2026-11-27 07:00:00', 'in', ['descriptor' => '[1]']);
    }
    punchAt('2026-11-27 07:00:00')->assertSessionHasErrors('punch');
    expect(AttendancePunch::query()->count())->toBe(0);
});
