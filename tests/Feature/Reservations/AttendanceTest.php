<?php

declare(strict_types=1);

use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\DeleteReservation;
use App\Actions\Reservations\SetAttendance;
use App\Enums\Attendance;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

function attendanceBooking(User $by, array $overrides = []): Reservation
{
    return app(CreateReservation::class)->handle(array_merge([
        'date' => '2026-11-11', 'court_id' => Court::query()->ordered()->firstOrFail()->id,
        'start_hour' => 8, 'duration_hours' => 1, 'customer_name' => 'Nadia',
        'source' => 'walk_in', 'payment_mode' => 'full',
    ], $overrides), $by);
}

it('kehadiran dapat berubah hadir tidak hadir dan direset dengan log aktor dan nilai lama', function () {
    $by = User::factory()->create();
    $booking = attendanceBooking($by);
    $action = app(SetAttendance::class);
    expect($action->handle($booking, Attendance::CheckedIn, $by)->attendance)->toBe(Attendance::CheckedIn);
    expect($action->handle($booking, Attendance::NoShow, $by)->attendance)->toBe(Attendance::NoShow);
    expect($action->handle($booking, null, $by)->attendance)->toBeNull();
    $logs = Activity::query()->where('event', 'attendance_updated')->orderBy('id')->get();
    expect($logs)->toHaveCount(3)->and((int) $logs[0]->causer_id)->toBe($by->id)
        ->and($logs[0]->subject_type)->toBe('reservation')
        ->and($logs[1]->properties->get('old'))->toBe(['attendance' => 'checked_in'])
        ->and($logs[1]->properties->get('attributes'))->toBe(['attendance' => 'no_show'])
        ->and($logs[2]->properties->get('attributes'))->toBe(['attendance' => null]);
});

it('perubahan kehadiran tidak mengubah slot pembayaran status atau posting keuangan', function (string $paymentMode) {
    $by = User::factory()->create();
    $booking = attendanceBooking($by, ['payment_mode' => $paymentMode, 'payment_amount' => 50000, 'racket_qty' => 1]);
    $booking = $booking->fresh();
    $original = $booking->getAttributes();
    $slots = $booking->slots()->get()->map->getAttributes()->all();
    $payments = $booking->payments()->get()->map->getAttributes()->all();
    $entries = $booking->transactions()->get()->map->getAttributes()->all();
    app(SetAttendance::class)->handle($booking, Attendance::NoShow, $by);
    $updated = $booking->fresh()->getAttributes();
    unset($original['attendance'], $original['updated_at'], $updated['attendance'], $updated['updated_at']);
    expect($updated)->toBe($original)
        ->and($booking->slots()->get()->map->getAttributes()->all())->toBe($slots)
        ->and($booking->payments()->get()->map->getAttributes()->all())->toBe($payments)
        ->and($booking->transactions()->get()->map->getAttributes()->all())->toBe($entries);
})->with(['full', 'dp']);

it('permintaan dengan nilai sama bersifat idempoten tanpa log duplikat', function () {
    $by = User::factory()->create();
    $booking = attendanceBooking($by);
    $action = app(SetAttendance::class);
    $action->handle($booking, null, $by);
    $action->handle($booking, Attendance::NoShow, $by);
    $action->handle($booking, Attendance::NoShow, $by);
    expect(Activity::query()->where('event', 'attendance_updated')->count())->toBe(1);
});

it('Action membaca status terkini dan menolak reservasi batal termasuk reset', function (?Attendance $value) {
    $by = User::factory()->create();
    $booking = attendanceBooking($by);
    app(SetAttendance::class)->handle($booking, Attendance::NoShow, $by);
    app(CancelReservation::class)->handle($booking, 'Dibatalkan', $booking->paid_amount, $by);
    $entries = Transaction::query()->get()->map->getAttributes()->all();
    expect(fn () => app(SetAttendance::class)->handle($booking, $value, $by))->toThrow(ValidationException::class);
    expect($booking->fresh()->attendance)->toBe(Attendance::NoShow)
        ->and(Transaction::query()->get()->map->getAttributes()->all())->toBe($entries)
        ->and(Activity::query()->where('event', 'attendance_updated')->count())->toBe(1);
})->with([Attendance::CheckedIn, Attendance::NoShow, null]);

it('kasir menandai kehadiran dan status dikirim di daftar serta jadwal', function () {
    $by = User::factory()->withRole('cashier')->create();
    $booking = attendanceBooking($by);
    $this->actingAs($by)->post(route('reservations.attendance', $booking), ['attendance' => 'checked_in'])
        ->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');
    $this->get(route('reservations.index', ['mode' => 'all']))->assertInertia(fn (Assert $page) => $page
        ->where('reservations.data.0.attendance', 'checked_in')->where('can.update', true));
    $this->get(route('reservations.schedule', ['date' => '2026-11-11']))->assertInertia(fn (Assert $page) => $page
        ->where('reservations.0.attendance', 'checked_in'));
    $this->post(route('reservations.attendance', $booking), ['attendance' => 'no_show'])->assertSessionHasNoErrors();
    $this->post(route('reservations.attendance', $booking), ['attendance' => null])->assertSessionHasNoErrors();
    expect($booking->fresh()->attendance)->toBeNull();
});

it('server memvalidasi enum dan field wajib hadir agar reset tidak terjadi tanpa sengaja', function (array $payload) {
    $by = User::factory()->withRole('cashier')->create();
    $booking = attendanceBooking($by);
    app(SetAttendance::class)->handle($booking, Attendance::CheckedIn, $by);
    $this->actingAs($by)->post(route('reservations.attendance', $booking), $payload)->assertSessionHasErrors('attendance');
    expect($booking->fresh()->attendance)->toBe(Attendance::CheckedIn);
})->with([[[]], [['attendance' => 'paid']], [['attendance' => 1]], [['attendance' => ['no_show']]]]);

it('owner tetap tidak boleh mengubah kehadiran booking batal', function () {
    $by = User::factory()->withRole('owner')->create();
    $booking = attendanceBooking($by);
    app(CancelReservation::class)->handle($booking, 'Batal', $booking->paid_amount, $by);
    $this->actingAs($by)->post(route('reservations.attendance', $booking), ['attendance' => 'no_show'])->assertSessionHasErrors('attendance');
    expect($booking->fresh()->attendance)->toBeNull();
});

it('reservasi yang dihapus tidak bisa diubah kehadirannya', function () {
    $by = User::factory()->withRole('owner')->create();
    $booking = attendanceBooking($by);
    app(DeleteReservation::class)->handle($booking, $by);
    $this->actingAs($by)->post(route('reservations.attendance', $booking), ['attendance' => 'no_show'])->assertNotFound();
});

it('investor dan coach tidak boleh mengubah kehadiran', function (string $role) {
    $booking = attendanceBooking(User::factory()->create());
    $this->actingAs(User::factory()->withRole($role)->create())->post(route('reservations.attendance', $booking), ['attendance' => 'no_show'])->assertForbidden();
    expect($booking->fresh()->attendance)->toBeNull();
})->with(['investor', 'coach']);

it('permission update granular berlaku dan view saja tidak cukup', function () {
    $booking = attendanceBooking(User::factory()->create());
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('reservation.view');
    $this->actingAs($viewer)->post(route('reservations.attendance', $booking), ['attendance' => 'no_show'])->assertForbidden();
    $editor = User::factory()->create();
    $editor->givePermissionTo('reservation.update');
    $this->actingAs($editor)->post(route('reservations.attendance', $booking), ['attendance' => 'no_show'])->assertSessionHasNoErrors();
    expect($booking->fresh()->attendance)->toBe(Attendance::NoShow);
});

it('jumlah no-show pelanggan mengecualikan hadir batal terhapus dan pelanggan lain', function () {
    $by = User::factory()->withRole('cashier')->create();
    $customer = Customer::factory()->create(['name' => 'Nadia']);
    $other = Customer::factory()->create(['name' => 'Raka']);
    $cancelled = attendanceBooking($by, ['customer_id' => $customer->id, 'start_hour' => 8]);
    $deleted = attendanceBooking($by, ['customer_id' => $customer->id, 'start_hour' => 10]);
    $active = attendanceBooking($by, ['customer_id' => $customer->id, 'start_hour' => 12]);
    $present = attendanceBooking($by, ['customer_id' => $customer->id, 'start_hour' => 14]);
    $otherBooking = attendanceBooking($by, ['customer_id' => $other->id, 'start_hour' => 16]);
    foreach ([$cancelled, $deleted, $active, $otherBooking] as $booking) {
        app(SetAttendance::class)->handle($booking, Attendance::NoShow, $by);
    }
    app(SetAttendance::class)->handle($present, Attendance::CheckedIn, $by);
    app(CancelReservation::class)->handle($cancelled, 'Batal', $cancelled->paid_amount, $by);
    app(DeleteReservation::class)->handle($deleted, $by);
    expect($cancelled->fresh()->attendance)->toBe(Attendance::NoShow);
    $this->actingAs($by)->get(route('customers.index', ['q' => 'Nadia']))->assertInertia(fn (Assert $page) => $page
        ->has('customers.data', 1)->where('customers.data.0.id', $customer->id)->where('customers.data.0.no_show_count', 1));
    app(SetAttendance::class)->handle($active, Attendance::CheckedIn, $by);
    $this->get(route('customers.index', ['q' => 'Nadia']))->assertInertia(fn (Assert $page) => $page
        ->where('customers.data.0.no_show_count', 0));
});
