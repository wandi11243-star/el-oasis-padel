<?php

declare(strict_types=1);

use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\ShiftAssignment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

// HRIS H5 — persetujuan, hari ini, rekap, koreksi, foto (docs/25 §9, BR-124).

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-27 10:00:00', 'Asia/Jakarta'));
    $this->manager = User::factory()->withRole('manager')->create();
    $this->pagi = Shift::factory()->create(['name' => 'Pagi', 'start_time' => '07:00:00', 'end_time' => '15:00:00']);
});

function makePunch(Employee $e, array $attrs = []): AttendancePunch
{
    $date = $attrs['work_date'] ?? '2026-11-27';

    return AttendancePunch::query()->create($attrs + [
        'employee_id' => $e->id, 'work_date' => $date, 'direction' => 'in', 'punched_at' => "{$date} 07:00:00",
        'status' => 'valid', 'shift_name' => 'Pagi', 'shift_start' => "{$date} 07:00:00", 'shift_end' => "{$date} 15:00:00",
    ]);
}

it('menyetujui dan menolak absen menunggu; tolak wajib catatan; keputusan final', function () {
    $e = Employee::factory()->create(['name' => 'Rani']);
    $p = makePunch($e, ['status' => 'pending', 'reason_code' => 'outside_area', 'employee_note' => 'GPS lemah']);
    $route = route('attendance.punches.decide', $p);

    $this->actingAs($this->manager)->post($route, ['decision' => 'reject'])->assertSessionHasErrors('note');
    $this->actingAs($this->manager)->post($route, ['decision' => 'approve', 'note' => 'Sudah dicek CCTV'])->assertSessionHasNoErrors();
    $p->refresh();
    expect($p->status)->toBe('valid')->and($p->decided_by)->toBe($this->manager->id)->and($p->decision_note)->toBe('Sudah dicek CCTV');
    $this->actingAs($this->manager)->post($route, ['decision' => 'reject', 'note' => 'x'])->assertSessionHasErrors('note');
    expect(Activity::query()->where('event', 'punch_approved')->count())->toBe(1);

    $q = makePunch($e, ['work_date' => '2026-11-26', 'status' => 'pending', 'reason_code' => 'face_mismatch']);
    $this->actingAs($this->manager)->post(route('attendance.punches.decide', $q), ['decision' => 'reject', 'note' => 'Bukan orangnya'])->assertSessionHasNoErrors();
    expect($q->fresh()->status)->toBe('rejected');
});

it('antrean persetujuan memuat data pemeriksaan tanpa sidik, paling lama di atas', function () {
    $e = Employee::factory()->create(['name' => 'Rani']);
    makePunch($e, ['work_date' => '2026-11-26', 'punched_at' => '2026-11-26 07:20:00', 'status' => 'pending', 'reason_code' => 'outside_area',
        'distance_m' => 85, 'accuracy_m' => 30, 'face_distance' => 0.31, 'face_matched' => true, 'flags' => ['odd_accuracy'], 'lat' => 0.5, 'lng' => 101.4, 'photo_path' => 'x.jpg']);
    makePunch($e, ['status' => 'pending', 'reason_code' => 'no_shift']);
    makePunch(Employee::factory()->create(), ['status' => 'valid']);

    $this->actingAs($this->manager)->get(route('attendance.index', ['tab' => 'approvals']))->assertInertia(fn (Assert $page) => $page
        ->where('pendingCount', 2)->has('approvals', 2)
        ->where('approvals.0.reason', 'Di luar area klub atau akurasi lokasi buruk')->where('approvals.0.distance_m', 85)
        ->where('approvals.0.flags', ['Akurasi GPS janggal'])->where('approvals.0.has_photo', true)
        ->where('approvals.0.map', 'https://www.google.com/maps?q=0.5000000,101.4000000')
        ->missing('approvals.0.descriptors')->missing('today'));
});

it('data tab dimuat hanya saat dibuka (partial reload)', function () {
    $response = $this->actingAs($this->manager)->get(route('attendance.index', ['tab' => 'accounts']));
    $response->assertInertia(fn (Assert $page) => $page->missing('today')->missing('approvals')->missing('recap')->has('pendingCount'));
    $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $response->inertiaPage()['version'],
        'X-Inertia-Partial-Component' => 'attendance/Index', 'X-Inertia-Partial-Data' => 'recap'])
        ->get(route('attendance.index', ['tab' => 'recap', 'month' => '2026-10']))->assertJsonPath('props.recap.month', '2026-10');
});

it('hari ini menghitung hadir, terlambat, belum masuk, libur, dan menunggu', function () {
    [$hadir, $telat, $belum, $libur, $selesai] = Employee::factory()->count(5)->sequence(
        ['name' => 'A Hadir'], ['name' => 'B Telat'], ['name' => 'C Belum'], ['name' => 'D Libur'], ['name' => 'E Selesai'],
    )->create();
    foreach ([$hadir, $telat, $belum, $selesai] as $e) {
        ShiftAssignment::query()->create(['employee_id' => $e->id, 'date' => '2026-11-27', 'shift_id' => $this->pagi->id]);
    }
    ShiftAssignment::query()->create(['employee_id' => $libur->id, 'date' => '2026-11-27', 'is_day_off' => true]);
    makePunch($hadir);
    makePunch($telat, ['late_minutes' => 12, 'status' => 'pending', 'reason_code' => 'outside_area']);
    makePunch($selesai);
    makePunch($selesai, ['direction' => 'out', 'punched_at' => '2026-11-27 09:00:00', 'early_leave_minutes' => 360]);

    $this->actingAs($this->manager)->get(route('attendance.index'))->assertInertia(fn (Assert $page) => $page
        ->where('tab', 'today')->where('today.date', '2026-11-27')
        ->where('today.counts', ['present' => 1, 'late' => 1, 'missing' => 1, 'done' => 1, 'off' => 1, 'pending' => 1])
        ->where('today.rows.0.state', 'present')->where('today.rows.1.state', 'late')->where('today.rows.2.state', 'missing')
        ->where('today.rows.3.state', 'off')->where('today.rows.4.state', 'done')->where('today.rows.4.out.early_leave_minutes', 360)
        ->where('today.rows.0.shift', 'Pagi 07:00–15:00'));
});

it('rekap bulanan tidak menghitung absen ditolak dan menandai lupa pulang', function () {
    $e = Employee::factory()->create();
    makePunch($e, ['work_date' => '2026-11-03', 'late_minutes' => 10]);
    makePunch($e, ['work_date' => '2026-11-03', 'direction' => 'out', 'punched_at' => '2026-11-03 14:00:00', 'early_leave_minutes' => 60]);
    makePunch($e, ['work_date' => '2026-11-04']); // lupa pulang
    makePunch($e, ['work_date' => '2026-11-05', 'status' => 'rejected']);
    makePunch($e, ['work_date' => '2026-11-27', 'status' => 'pending', 'reason_code' => 'no_shift']); // belum 18 jam
    makePunch($e, ['work_date' => '2026-10-31']);

    $this->actingAs($this->manager)->get(route('attendance.index', ['tab' => 'recap', 'month' => '2026-11']))->assertInertia(fn (Assert $page) => $page
        ->where('recap.month', '2026-11')
        ->where('recap.rows.0', fn ($r) => $r['days'] === 3 && $r['late_count'] === 1 && $r['late_minutes'] === 10
            && $r['early_count'] === 1 && $r['early_minutes'] === 60 && $r['forgot_out'] === 1 && $r['pending'] === 1));
});

it('catat manual membuat absen sah dengan snapshot jadwal; koreksi menyimpan nilai lama', function () {
    $e = Employee::factory()->create(['name' => 'Rani']);
    ShiftAssignment::query()->create(['employee_id' => $e->id, 'date' => '2026-11-27', 'shift_id' => $this->pagi->id]);
    $route = route('attendance.punches.manual');
    $base = ['employee_id' => $e->id, 'work_date' => '2026-11-27', 'direction' => 'in', 'time' => '2026-11-27T07:30', 'reason' => 'HP rusak'];

    $this->actingAs($this->manager)->post($route, array_merge($base, ['reason' => '']))->assertSessionHasErrors('reason');
    $this->actingAs($this->manager)->post($route, $base)->assertSessionHasNoErrors();
    $p = AttendancePunch::query()->sole();
    expect($p->status)->toBe('valid')->and($p->source)->toBe('manual')->and($p->shift_name)->toBe('Pagi')
        ->and($p->late_minutes)->toBe(25)->and($p->decision_note)->toBe('HP rusak');

    $this->actingAs($this->manager)->post($route, array_merge($base, ['time' => '2026-11-27T07:02', 'reason' => 'Salah ketik']))->assertSessionHasNoErrors();
    expect(AttendancePunch::query()->count())->toBe(1)->and($p->fresh()->late_minutes)->toBe(0);
    $log = Activity::query()->where('event', 'punch_corrected')->sole();
    expect($log->properties['old']['late_minutes'])->toBe(25)->and($log->properties['reason'])->toBe('Salah ketik');

    // Pulang shift malam boleh di hari berikutnya, tapi tidak di masa depan atau di luar tanggal kerja.
    $this->actingAs($this->manager)->post($route, array_merge($base, ['direction' => 'out', 'time' => '2026-11-27T09:00']))->assertSessionHasNoErrors();
    expect(AttendancePunch::query()->where('direction', 'out')->sole()->early_leave_minutes)->toBe(360);
    $this->actingAs($this->manager)->post($route, array_merge($base, ['time' => '2026-11-28T10:00']))->assertSessionHasErrors('time');
    $this->actingAs($this->manager)->post($route, array_merge($base, ['time' => '2026-11-25T10:00']))->assertSessionHasErrors('time');
});

it('koreksi absen yang ditolak menjadi sah', function () {
    $e = Employee::factory()->create();
    $p = makePunch($e, ['status' => 'rejected', 'reason_code' => 'face_mismatch']);
    $this->actingAs($this->manager)->post(route('attendance.punches.manual'), [
        'employee_id' => $e->id, 'work_date' => '2026-11-27', 'direction' => 'in', 'time' => '2026-11-27T07:00', 'reason' => 'Dicek ulang',
    ])->assertSessionHasNoErrors();
    expect($p->fresh()->status)->toBe('valid')->and($p->fresh()->source)->toBe('manual');
});

it('foto absen hanya untuk izin absensi dan tanpa cache', function () {
    $e = Employee::factory()->create();
    Storage::disk('local')->put('hris/punches/1/a.jpg', 'jpg');
    $p = makePunch($e, ['photo_path' => 'hris/punches/1/a.jpg']);

    $this->actingAs($this->manager)->get(route('attendance.punches.photo', $p))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('attendance.view');
    $this->actingAs($viewer)->get(route('attendance.punches.photo', $p))->assertOk();
    $this->actingAs(User::factory()->withRole('cashier')->create())->get(route('attendance.punches.photo', $p))->assertForbidden();
});

it('izin: lihat saja tidak bisa memutuskan, mencatat manual, atau menghapus foto', function () {
    $e = Employee::factory()->create();
    $p = makePunch($e, ['status' => 'pending', 'reason_code' => 'no_shift']);
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('attendance.view');
    $this->actingAs($viewer)->get(route('attendance.index', ['tab' => 'approvals']))->assertOk();
    $this->actingAs($viewer)->post(route('attendance.punches.decide', $p), ['decision' => 'approve'])->assertForbidden();
    $this->actingAs($viewer)->post(route('attendance.punches.manual'), [])->assertForbidden();
    $this->actingAs($viewer)->post(route('attendance.photos.purge'), ['months' => 6])->assertForbidden();
});

it('hapus foto lebih lama dari N bulan, catatan tetap ada', function () {
    $e = Employee::factory()->create();
    foreach (['2026-04-01' => 'old.jpg', '2026-09-01' => 'mid.jpg', '2026-11-26' => 'new.jpg'] as $date => $file) {
        Storage::disk('local')->put("hris/punches/{$file}", 'x');
        makePunch($e, ['work_date' => $date, 'punched_at' => "{$date} 07:00:00", 'photo_path' => "hris/punches/{$file}"]);
    }

    $this->actingAs($this->manager)->get(route('attendance.index', ['tab' => 'settings']))
        ->assertInertia(fn (Assert $page) => $page->where('photoRetention', ['6' => 1, '12' => 0, '24' => 0]));
    $this->actingAs($this->manager)->post(route('attendance.photos.purge'), ['months' => 3])->assertSessionHasErrors('months');
    $this->actingAs($this->manager)->post(route('attendance.photos.purge'), ['months' => 6])->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing('hris/punches/old.jpg');
    Storage::disk('local')->assertExists('hris/punches/mid.jpg');
    expect(AttendancePunch::query()->count())->toBe(3)->and(AttendancePunch::query()->whereNull('photo_path')->count())->toBe(1);
    expect(Activity::query()->where('event', 'photos_purged')->sole()->properties['count'])->toBe(1);
});
