<?php

declare(strict_types=1);

use App\Actions\Academy\AcademyOperations;
use App\Actions\Events\ReconcileEventFinance;
use App\Actions\Events\RecordEventFinance;
use App\Actions\Events\SaveClubEvent;
use App\Actions\Reports\RequestExcelReport;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademyRequest;
use App\Models\AcademyStudent;
use App\Models\ClubEvent;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\Finance\FinancePostingService;
use App\Services\Finance\PostingEntry;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

function operationalEvent(array $overrides = []): array
{
    return array_replace(['name' => 'Event operasional', 'type' => 'tournament', 'start_date' => '2026-11-16', 'end_date' => '2026-11-17', 'target_participants' => 20, 'registered_count' => 10, 'registration_fee' => 100000, 'budget' => 500000, 'actual_cost' => 0, 'status' => 'planned', 'court_ids' => [Court::query()->firstOrFail()->id], 'start_hour' => 8, 'end_hour' => 10, 'audience' => 'general'], $overrides);
}
function actualEntry(array $overrides = []): array
{
    return array_replace(['type' => 'income', 'amount' => 123456, 'date' => today()->toDateString(), 'description' => 'Pembayaran peserta Andi', 'method' => 'cash', 'token' => (string) Str::uuid()], $overrides);
}

it('event beberapa hari memblokir lapangan dan pembatalan membuka slot tanpa blokir ganda', function () {
    $by = User::factory()->withRole('owner')->create();
    $data = operationalEvent();
    $event = app(SaveClubEvent::class)->handle($data, $by);
    expect(CourtBlock::query()->where('club_event_id', $event->id)->count())->toBe(2);
    expect(app(AvailabilityService::class)->hasCourtConflict(CarbonImmutable::parse('2026-11-16'), $data['court_ids'][0], 8, 1))->toBeTrue();
    app(SaveClubEvent::class)->handle($data, $by, $event);
    expect(CourtBlock::query()->count())->toBe(2);
    app(SaveClubEvent::class)->handle(array_replace($data, ['status' => 'cancelled']), $by, $event);
    expect(CourtBlock::query()->count())->toBe(0);
});
it('konflik pada hari terakhir rollback seluruh event dan blokir', function () {
    $by = User::factory()->withRole('owner')->create();
    $data = operationalEvent();
    CourtBlock::query()->create(['court_id' => $data['court_ids'][0], 'date' => '2026-11-17', 'start_hour' => 9, 'end_hour' => 10, 'reason' => 'Blok lain']);
    expect(fn () => app(SaveClubEvent::class)->handle($data, $by))->toThrow(ValidationException::class);
    expect(ClubEvent::query()->count())->toBe(0)->and(CourtBlock::query()->count())->toBe(1);
});
it('transaksi aktual idempoten dan perubahan estimasi tidak mengganti uang aktual', function () {
    $by = User::factory()->withRole('owner')->create();
    $event = ClubEvent::factory()->create();
    $data = actualEntry();
    $service = app(RecordEventFinance::class);
    $service->handle($event, $data, $by);
    $service->handle($event, $data, $by);
    expect(Transaction::query()->sum('amount'))->toBe('123456')->and($event->financeEntries()->count())->toBe(1);
    expect(fn () => $service->handle($event, array_replace($data, ['amount' => 1]), $by))->toThrow(ValidationException::class);
});
it('posting lama hanya diganti dengan rekonsiliasi eksplisit dan tidak menghilangkan jejak koreksi', function () {
    $by = User::factory()->withRole('owner')->create();
    $event = ClubEvent::factory()->create();
    app(FinancePostingService::class)->sync($event, [PostingEntry::income('event_registration', today(), 'Estimasi lama', 900000)]);
    expect(fn () => app(RecordEventFinance::class)->handle($event, actualEntry(), $by))->toThrow(ValidationException::class);
    expect(fn () => app(ReconcileEventFinance::class)->handle($event, ['confirmed' => false, 'opening_income' => 100000, 'opening_expense' => 0, 'date' => today()->toDateString()], $by))->toThrow(ValidationException::class);
    expect(Transaction::query()->sum('amount'))->toBe('900000');
    app(ReconcileEventFinance::class)->handle($event, ['confirmed' => true, 'opening_income' => 100000, 'opening_expense' => 0, 'date' => today()->toDateString()], $by);
    expect($event->transactions()->count())->toBe(0)->and(Transaction::query()->sum('amount'))->toBe('100000');
    $this->assertDatabaseHas('activity_log', ['event' => 'finance_reconciled', 'subject_id' => $event->id]);
});
it('nomor wali bersama membuat profil kedua hanya setelah konfirmasi admin', function () {
    $by = User::factory()->withRole('owner')->create();
    $program = AcademyProgram::query()->where('is_active', true)->firstOrFail();
    $package = AcademyPackage::query()->where('program_id', $program->id)->firstOrFail();
    AcademyStudent::query()->create(['name' => 'Kakak', 'phone' => '081234567890', 'program_id' => $program->id, 'starting_level' => $program->slug, 'joined_on' => '2026-11-01', 'side' => 'both', 'is_active' => true]);
    $request = AcademyRequest::query()->create(['type' => 'prospect', 'status' => 'pending', 'name' => 'Adik', 'phone' => '081234567890', 'package_id' => $package->id]);
    $data = ['id' => $request->id, 'status' => 'approved', 'response' => 'Setuju', 'name' => 'Adik', 'phone' => '081234567890', 'package_id' => $package->id, 'program_id' => $program->id, 'start_date' => today()->toDateString()];
    expect(fn () => app(AcademyOperations::class)->handle('resolve-request', $data, $by))->toThrow(ValidationException::class);
    app(AcademyOperations::class)->handle('resolve-request', $data + ['allow_shared_phone' => true], $by);
    expect(AcademyStudent::query()->count())->toBe(2)->and(AcademyStudent::query()->where('name', 'Kakak')->count())->toBe(1);
});
it('permintaan lama tetap ditemukan melalui daftar berpaginasi dan filter', function () {
    $by = User::factory()->withRole('owner')->create();
    $old = AcademyRequest::query()->create(['type' => 'prospect', 'status' => 'pending', 'name' => 'Calon lama', 'phone' => '081234567890']);
    for ($i = 0; $i < 25; $i++) {
        AcademyRequest::query()->create(['type' => 'prospect', 'status' => 'approved', 'name' => 'Baru '.$i]);
    }
    $this->actingAs($by)->get('https://academy.eloasispadel.com/academy?section=requests&request_status=pending')->assertInertia(fn (Assert $p) => $p->has('requestsPage.data', 1)->where('requestsPage.data.0.id', $old->id));
    $this->get('https://academy.eloasispadel.com/academy?section=requests')->assertInertia(fn (Assert $p) => $p->where('requestsPage.total', 26)->has('requestsPage.data', 20));
});
it('scheduler operasional kosong sesuai pilihan pengguna', function () {
    expect(app(Schedule::class)->events())->toHaveCount(0);
});

it('pencatatan aktual memerlukan permission tersendiri melalui HTTP', function () {
    $event = ClubEvent::factory()->create();
    $user = User::factory()->create();
    $user->givePermissionTo('event.view');
    $this->actingAs($user)->post(route('events.record-finance', $event), actualEntry())->assertForbidden();
    expect($event->financeEntries()->count())->toBe(0)->and(Transaction::query()->count())->toBe(0);
});
it('memindahkan event ke waktu bentrok mempertahankan blokir semula', function () {
    $by = User::factory()->withRole('owner')->create();
    $data = operationalEvent(['end_date' => '2026-11-16']);
    $event = app(SaveClubEvent::class)->handle($data, $by);
    CourtBlock::query()->create(['court_id' => $data['court_ids'][0], 'date' => '2026-11-16', 'start_hour' => 12, 'end_hour' => 13, 'reason' => 'Blok lain']);
    expect(fn () => app(SaveClubEvent::class)->handle(array_replace($data, ['start_hour' => 12, 'end_hour' => 14]), $by, $event))->toThrow(ValidationException::class);
    expect($event->fresh()->start_hour)->toBe(8)->and(CourtBlock::query()->where('club_event_id', $event->id)->count())->toBe(1);
    expect(app(AvailabilityService::class)->hasCourtConflict(CarbonImmutable::parse('2026-11-16'), $data['court_ids'][0], 8, 1))->toBeTrue();
});
it('lapangan nonaktif dan jam di luar operasional ditolak tanpa blokir', function () {
    $by = User::factory()->withRole('owner')->create();
    $court = Court::query()->firstOrFail();
    $court->update(['is_active' => false]);
    expect(fn () => app(SaveClubEvent::class)->handle(operationalEvent(), $by))->toThrow(ValidationException::class);
    $court->update(['is_active' => true]);
    expect(fn () => app(SaveClubEvent::class)->handle(operationalEvent(['start_hour' => 0, 'end_hour' => 1]), $by))->toThrow(ValidationException::class);
    expect(ClubEvent::query()->count())->toBe(0)->and(CourtBlock::query()->count())->toBe(0);
});
it('ekspor yang diminta selesai tanpa queue worker', function () {
    Storage::fake('local');
    $by = User::factory()->withRole('owner')->create();
    $before = DB::table('jobs')->count();
    $report = app(RequestExcelReport::class)->execute('2026-11-01', '2026-11-30', $by);
    expect($report->status)->toBe('ready')->and(DB::table('jobs')->count())->toBe($before);
    Storage::disk('local')->assertExists($report->path);
});
