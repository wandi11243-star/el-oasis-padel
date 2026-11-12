<?php

declare(strict_types=1);
use App\Actions\Members\DeleteMember;
use App\Actions\Members\RegisterMember;
use App\Actions\Members\RenewMember;
use App\Actions\Notifications\SendOperationalReminders;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Actions\Reservations\DeleteReservation;
use App\Actions\Reservations\RecordReservationPayment;
use App\Actions\Reservations\UpdateReservation;
use App\Enums\PaymentMethod;
use App\Models\Court;
use App\Models\Member;
use App\Models\ReportExport;
use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\MemberExpiring;
use App\Notifications\ReportReady;
use App\Services\Notifications\NotificationInbox;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 12)->setTime(10, 0));
});

function reminderMember(User $by, string $end = '2026-11-15'): Member
{
    return app(RegisterMember::class)->handle(['customer_name' => 'Nadia', 'start_date' => '2026-11-01', 'end_date' => $end, 'monthly_fee' => 1500000], $by);
}
function reminderBooking(User $by, array $override = []): Reservation
{
    return app(CreateReservation::class)->handle(array_merge(['date' => '2026-11-12', 'court_id' => Court::query()->ordered()->firstOrFail()->id, 'start_hour' => 8, 'duration_hours' => 1, 'customer_name' => 'Budi', 'source' => 'whatsapp', 'payment_mode' => 'dp', 'payment_amount' => 0], $override), $by);
}
function sendReminderDay(string $date = '2026-11-12'): array
{
    return app(SendOperationalReminders::class)->handle(CarbonImmutable::parse($date));
}

it('penerima mengikuti permission lihat dan bertindak serta akun aktif (BR-95)', function () {
    $owner = User::factory()->withRole('owner')->create();
    $cashier = User::factory()->withRole('cashier')->create();
    $investor = User::factory()->withRole('investor')->create();
    $viewer = User::factory()->create();
    $viewer->givePermissionTo(['member.view', 'reservation.view']);
    $renewOnly = User::factory()->create();
    $renewOnly->givePermissionTo('member.renew');
    $inactive = User::factory()->withRole('owner')->create(['is_active' => false]);
    reminderMember($owner);
    reminderBooking($owner);
    $before = Transaction::query()->orderBy('id')->get()->toArray();
    expect(sendReminderDay())->toBe(['member' => 2, 'reservation' => 2, 'duplicate' => 0]);
    expect($owner->notifications()->count())->toBe(2)->and($cashier->notifications()->count())->toBe(2);
    foreach ([$investor, $viewer, $renewOnly, $inactive] as $user) {
        expect($user->notifications()->count())->toBe(0);
    }
    expect(Transaction::query()->orderBy('id')->get()->toArray())->toBe($before);
});

it('member tepat H-3 dan booking nonbatal belum lunas di hari main saja (BR-95)', function () {
    $by = User::factory()->withRole('owner')->create();
    reminderMember($by, '2026-11-14');
    reminderMember($by, '2026-11-15');
    reminderMember($by, '2026-11-16');
    reminderBooking($by);
    reminderBooking($by, ['start_hour' => 9, 'payment_mode' => 'full']);
    $cancelled = reminderBooking($by, ['start_hour' => 10]);
    app(CancelReservation::class)->handle($cancelled, 'Batal', 0, $by);
    $deleted = reminderBooking($by, ['start_hour' => 11]);
    app(DeleteReservation::class)->handle($deleted, $by);
    reminderBooking($by, ['date' => '2026-11-13']);
    expect(sendReminderDay())->toBe(['member' => 1, 'reservation' => 1, 'duplicate' => 0]);
    expect($by->notifications()->where('type', MemberExpiring::class)->sole()->data['date'])->toBe('2026-11-15');
});

it('pemrosesan ulang dan setelah dibaca tidak menghasilkan notifikasi ganda (BR-95)', function () {
    $by = User::factory()->withRole('owner')->create();
    reminderMember($by);
    reminderBooking($by);
    sendReminderDay();
    $id = $by->notifications()->firstOrFail()->id;
    $this->actingAs($by)->post(route('notifications.read', $id))->assertRedirect();
    expect(sendReminderDay())->toBe(['member' => 0, 'reservation' => 0, 'duplicate' => 2])->and($by->notifications()->count())->toBe(2);
});

it('perpanjangan menyembunyikan pesan lama dan masa berlaku baru dapat menerima H-3', function () {
    $by = User::factory()->withRole('owner')->create();
    $member = reminderMember($by);
    sendReminderDay();
    app(RenewMember::class)->handle($member, $by);
    expect(app(NotificationInbox::class)->summary($by)['unread_count'])->toBe(0);
    sendReminderDay('2026-12-12');
    expect($by->notifications()->count())->toBe(2)->and(app(NotificationInbox::class)->summary($by)['unread_count'])->toBe(1);
});

it('booking lunas batal dihapus atau pindah tanggal disembunyikan (BR-95)', function (string $change) {
    $by = User::factory()->withRole('owner')->create();
    $reservation = reminderBooking($by);
    sendReminderDay();
    match ($change) {
        'paid' => app(RecordReservationPayment::class)->handle($reservation, $reservation->total_amount, PaymentMethod::Cash, $by),
        'cancelled' => app(CancelReservation::class)->handle($reservation, 'Batal', 0, $by),
        'deleted' => app(DeleteReservation::class)->handle($reservation, $by),
        'moved' => app(UpdateReservation::class)->handle($reservation, ['date' => '2026-11-13', 'court_id' => $reservation->court_id, 'start_hour' => 8, 'duration_hours' => 1, 'customer_name' => 'Budi', 'source' => 'whatsapp', 'racket_qty' => 0, 'discount_amount' => 0], $by),
    };
    $this->actingAs($by)->getJson(route('notifications.index'))->assertOk()->assertExactJson(['unread_count' => 0, 'items' => []]);
})->with(['paid', 'cancelled', 'deleted', 'moved']);

it('pembayaran sebagian tetap relevan tanpa menggandakan pengingat', function () {
    $by = User::factory()->withRole('owner')->create();
    $reservation = reminderBooking($by);
    sendReminderDay();
    app(RecordReservationPayment::class)->handle($reservation, 10000, PaymentMethod::Cash, $by);
    expect(app(NotificationInbox::class)->summary($by)['unread_count'])->toBe(1)->and(sendReminderDay()['duplicate'])->toBe(1);
});

it('pesan member dihapus dan permission yang dicabut tidak bocor ke daftar atau hitungan', function () {
    $owner = User::factory()->withRole('owner')->create();
    $user = User::factory()->create();
    $user->givePermissionTo(['member.view', 'member.renew']);
    $member = reminderMember($owner);
    sendReminderDay();
    $this->actingAs($user)->getJson(route('notifications.index'))->assertJsonPath('unread_count', 1);
    $id = $user->notifications()->sole()->id;
    $user->revokePermissionTo('member.renew');
    $this->getJson(route('notifications.index'))->assertExactJson(['unread_count' => 0, 'items' => []]);
    $this->post(route('notifications.read', $id))->assertNotFound();
    app(DeleteMember::class)->handle($member, $owner);
    expect(app(NotificationInbox::class)->summary($owner)['items'])->toBe([]);
});

it('akun lain termasuk Owner tidak dapat membaca notifikasi atau menandainya (BR-95)', function () {
    $owner = User::factory()->withRole('owner')->create();
    $cashier = User::factory()->withRole('cashier')->create();
    reminderMember($owner);
    sendReminderDay();
    $id = $cashier->notifications()->sole()->id;
    $this->actingAs($owner)->post(route('notifications.read', $id))->assertNotFound();
    expect($cashier->notifications()->sole()->read_at)->toBeNull();
    $this->post(route('notifications.read-all'))->assertRedirect();
    expect($owner->notifications()->sole()->read_at)->not->toBeNull();
    expect($cashier->notifications()->sole()->read_at)->toBeNull();
});

it('investor dapat membaca laporan dan menandai notifikasi pribadinya saja', function () {
    $user = User::factory()->withRole('investor')->create();
    $report = ReportExport::factory()->create(['user_id' => $user->id, 'status' => 'ready', 'path' => 'reports/test.xlsx', 'sheets' => ['Pendapatan']]);
    $user->notify(new ReportReady($report));
    $this->actingAs($user)->getJson(route('notifications.index'))->assertJsonPath('unread_count', 1)->assertJsonPath('items.0.url', route('reports.download', $report));
    $this->post(route('notifications.read', $user->notifications()->sole()->id))->assertRedirect();
    $this->getJson(route('notifications.index'))->assertJsonPath('unread_count', 0)->assertJsonPath('items.0.read', true);
    $report->update(['sheets' => ['Member']]);
    $this->getJson(route('notifications.index'))->assertExactJson(['unread_count' => 0, 'items' => []]);
});

it('data report_id milik orang lain dan URL palsu tidak diekspos', function () {
    $user = User::factory()->withRole('owner')->create();
    $report = ReportExport::factory()->create(['status' => 'ready', 'path' => 'reports/foreign.xlsx']);
    $user->notify(new ReportReady($report));
    expect(app(NotificationInbox::class)->summary($user)['items'])->toBe([]);
    $report->update(['user_id' => $user->id]);
    $notification = $user->notifications()->sole();
    $notification->update(['data' => ['report_id' => $report->id, 'url' => 'https://evil.example']]);
    expect(app(NotificationInbox::class)->summary($user)['items'][0]['url'])->toBe(route('reports.download', $report));
});

it('penerima baru mendapat pengingat tanpa mengirim ulang ke penerima lama', function () {
    $by = User::factory()->withRole('owner')->create();
    reminderMember($by);
    sendReminderDay();
    $user = User::factory()->create();
    $user->givePermissionTo(['member.view', 'member.renew']);
    expect(sendReminderDay())->toBe(['member' => 1, 'reservation' => 0, 'duplicate' => 1]);
});

it('inbox dibatasi dua puluh tetapi hitungan belum dibaca mencakup semua pesan relevan', function () {
    $by = User::factory()->withRole('owner')->create();
    $report = ReportExport::factory()->create(['user_id' => $by->id, 'status' => 'ready', 'path' => 'reports/test.xlsx']);
    for ($i = 0; $i < 23; $i++) {
        $by->notify(new ReportReady($report));
    }
    $result = app(NotificationInbox::class)->summary($by);
    expect($result['items'])->toHaveCount(20)->and($result['unread_count'])->toBe(23);
    $this->actingAs($by)->post(route('notifications.read-all'))->assertRedirect();
    expect(app(NotificationInbox::class)->summary($by)['unread_count'])->toBe(0);
});

it('tamu tidak dapat melihat atau mengubah inbox', function () {
    $this->get(route('notifications.index'))->assertRedirect(route('login'));
    $this->post(route('notifications.read-all'))->assertRedirect(route('login'));
});

it('perintah validasi tanggal dan scheduler tiap jam untuk menangkap data baru', function () {
    $this->artisan('eloasis:send-reminders', ['--date' => '2026-02-30'])->assertFailed();
    $this->artisan('eloasis:send-reminders', ['--date' => '2026-11-12'])->expectsOutputToContain('Pengingat member: 0')->assertSuccessful();
    $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command ?? '', 'eloasis:send-reminders'));
    expect($event->expression)->toBe('0 * * * *')->and($event->timezone)->toBe('Asia/Jakarta')->and($event->withoutOverlapping)->toBeTrue();
});

it('pindah tanggal memberi siklus baru tanpa menghidupkan notifikasi lama', function () {
    $by = User::factory()->withRole('owner')->create();
    $reservation = reminderBooking($by);
    sendReminderDay();
    app(UpdateReservation::class)->handle($reservation, ['date' => '2026-11-13', 'court_id' => $reservation->court_id, 'start_hour' => 8, 'duration_hours' => 1, 'customer_name' => 'Budi', 'source' => 'whatsapp', 'racket_qty' => 0, 'discount_amount' => 0], $by);
    expect(sendReminderDay('2026-11-13'))->toBe(['member' => 0, 'reservation' => 1, 'duplicate' => 0]);
    expect($by->notifications()->count())->toBe(2)->and(app(NotificationInbox::class)->summary($by)['unread_count'])->toBe(1);
});

it('jenis notifikasi tak dikenal tidak menampilkan payload mentah', function () {
    $user = User::factory()->withRole('owner')->create();
    $user->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'UnknownNotification', 'data' => ['message' => 'secret', 'url' => 'https://evil.example'], 'read_at' => null]);
    expect(app(NotificationInbox::class)->summary($user))->toBe(['unread_count' => 0, 'items' => []]);
});
