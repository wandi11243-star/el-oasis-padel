<?php

declare(strict_types=1);
use App\Actions\Legacy\ImportLegacyBackup;
use App\Enums\ReservationStatus;
use App\Enums\RevenueRecognition;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Court;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\LegacyImportRun;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PayrollRun;
use App\Models\PriceSlot;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Legacy\LegacyBackupReader;
use App\Settings\ClubSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelSettings\Support\SettingsCacheFactory;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 12)->setTime(10, 0));
    Storage::fake('legacy-fixture');
});

function legacyFixture(bool $empty = false): array
{
    $data = ['settings' => ['courts' => 3, 'open' => 6, 'close' => 23, 'racket' => 77, 'member' => 120, 'invest' => 5000, 'startOp' => '2026-06-01', 'targetOm' => 42, 'targetPr' => 21, 'mgmtPin' => 'old-secret', 'invPin' => '0000'],
        'tarif' => [['name' => 'Semua', 'from' => 6, 'to' => 23, 'wd' => 1000, 'we' => 2000]],
        'employees' => [['id' => 'emp1', 'nama' => 'Staf Lama', 'pos' => 'Admin', 'gaji' => 200, 'mulai' => '2026-06-01', 'status' => 'Aktif']],
        'resv' => [
            ['id' => 'r1', 'date' => '2026-11-11', 'court' => 1, 'start' => 8, 'dur' => 1, 'racket' => 1, 'nama' => 'Nadia', 'src' => 'WhatsApp', 'status' => 'Lunas', 'lap' => 700, 'rk' => 50, 'total' => 750],
            ['id' => 'r2', 'date' => '2026-11-11', 'court' => 1, 'start' => 9, 'dur' => 1, 'racket' => 0, 'nama' => 'Nadia', 'src' => 'Walk-in', 'status' => 'DP', 'lap' => 400, 'rk' => 0, 'total' => 400],
            ['id' => 'r3', 'date' => '2026-11-11', 'court' => 1, 'start' => 8, 'dur' => 1, 'racket' => 0, 'nama' => 'Batal', 'src' => 'Ayo App', 'status' => 'Batal', 'lap' => 500, 'rk' => 0, 'total' => 500]],
        'coaches' => [['id' => 'c1', 'nama' => 'Rafa Lama', 'spec' => 'Dasar', 'level' => 'Beginner', 'phone' => '08111111111', 'tarif' => 300, 'fee' => 100, 'days' => 'Senin', 'hours' => '06-23', 'bio' => 'Bio', 'status' => 'Nonaktif']],
        'coachBookings' => [['id' => 's1', 'coachId' => 'c1', 'date' => '2026-11-12', 'start' => 10, 'dur' => 1.5, 'court' => 0, 'cust' => 'Nadia', 'status' => 'Selesai', 'tarif' => 200, 'fee' => 80]],
        'events' => [['id' => 'e1', 'nama' => 'Turnamen Lama', 'jenis' => 'Turnamen', 'start' => '2026-11-01', 'end' => '2026-11-02', 'target' => 10, 'harga' => 100, 'reg' => 2, 'budget' => 50, 'real' => 0, 'sponsor' => 'Sponsor', 'desc' => 'Event', 'status' => 'Selesai']],
        'promos' => [['id' => 'p1', 'nama' => 'Sponsor Lama', 'tipe' => 'Sponsorship', 'partner' => 'Brand', 'start' => '2026-11-01', 'end' => '', 'nilai' => 500, 'biaya' => 100, 'desc' => 'Program', 'status' => 'Aktif']],
        'members' => [['id' => 'm1', 'nama' => 'Nadia', 'phone' => '081234567890', 'fee' => 120, 'mulai' => '2026-11-01', 'end' => '2026-12-01']],
        'income' => [
            ['id' => 'i1', 'date' => '2026-11-01', 'kat' => 'Event Bulanan', 'desc' => 'stale event', 'amt' => 999, 'link' => 'eve1'],
            ['id' => 'i2', 'date' => '2026-11-12', 'kat' => 'Coach Booking', 'desc' => 'coach', 'amt' => 300, 'link' => 'cbs1'],
            ['id' => 'i3', 'date' => '2026-11-01', 'kat' => 'Membership', 'desc' => 'iuran', 'amt' => 120],
            ['id' => 'i4', 'date' => '2026-11-11', 'kat' => 'F&B / Kiosk', 'desc' => 'minum', 'amt' => 40],
            ['id' => 'i5', 'date' => '2026-11-11', 'kat' => 'Jasa Baru', 'desc' => 'manual', 'amt' => 60]],
        'expense' => [
            ['id' => 'o1', 'date' => '2026-11-01', 'kat' => 'Event (Biaya)', 'desc' => 'event', 'amt' => 50, 'link' => 'eve1'],
            ['id' => 'o2', 'date' => '2026-11-01', 'kat' => 'Marketing', 'desc' => 'promo', 'amt' => 100, 'link' => 'prp1'],
            ['id' => 'o3', 'date' => '2026-11-12', 'kat' => 'Fee Coach', 'desc' => 'coach', 'amt' => 120, 'link' => 'cbs1'],
            ['id' => 'o4', 'date' => '2026-11-11', 'kat' => 'Gaji Karyawan', 'desc' => 'gaji lama', 'amt' => 200]],
        'log' => [['text' => 'old-log-secret']]];
    if ($empty) {
        foreach (LegacyBackupReader::SECTIONS as $section) {
            if ($section !== 'tarif') {
                $data[$section] = [];
            }
        }
    }

    return $data;
}
function legacyPath(array $data): string
{
    Storage::disk('legacy-fixture')->put('backup.json', json_encode($data, JSON_THROW_ON_ERROR));

    return Storage::disk('legacy-fixture')->path('backup.json');
}

it('impor lengkap mempertahankan snapshot status pembayaran pelanggan dan ledger (BR-94)', function () {
    $by = User::factory()->withRole('owner')->create();
    $path = legacyPath(legacyFixture());
    $summary = app(ImportLegacyBackup::class)->handle($path, $by);
    expect($summary['old_revenue'])->toBe(2669)->and($summary['new_revenue'])->toBe(2370)->and($summary['difference'])->toBe(-299)->and($summary['ignored_linked'])->toBe(5);
    $paid = Reservation::query()->where('status', ReservationStatus::Paid)->sole();
    expect($paid->court_amount)->toBe(700)->and($paid->racket_amount)->toBe(50)->and($paid->total_amount)->toBe(750)->and($paid->paid_amount)->toBe(750)
        ->and($paid->payments()->sole()->paid_at->toDateString())->toBe('2026-11-11')->and($paid->payments()->sole()->method->value)->toBe('other');
    expect(Reservation::query()->where('status', 'down_payment')->sole()->paid_amount)->toBe(0)
        ->and(Reservation::query()->where('status', 'cancelled')->sole()->forfeited_amount)->toBe(0)
        ->and(ReservationSlot::count())->toBe(2)->and(Payment::count())->toBe(1)
        ->and(Customer::query()->where('name', 'Nadia')->count())->toBe(1)->and($paid->customer->phone)->toBe('081234567890');
    $session = CoachSession::query()->sole();
    expect($session->rate_snapshot)->toBe(200)->and($session->customerAmount())->toBe(300)->and($session->coachFee())->toBe(120)->and(Coach::sole()->is_active)->toBeFalse();
    expect(Transaction::query()->expense()->sum('amount'))->toBe('470')->and(Member::sole()->periods()->sole()->is_paid)->toBeFalse()->and(PayrollRun::count())->toBe(0)
        ->and(Transaction::query()->whereNull('source_type')->count())->toBe(4)->and(Transaction::query()->where('description', 'stale event')->exists())->toBeFalse();
    expect(TransactionCategory::query()->where('name', 'Jasa Baru')->sole()->is_system)->toBeFalse()
        ->and(LegacyImportRun::count())->toBe(1)->and(Employee::sole()->monthly_salary)->toBe(200);
    $this->assertDatabaseHas('activity_log', ['subject_type' => 'legacy_import_run', 'event' => 'imported', 'causer_id' => $by->id]);
    expect(PriceSlot::sole()->weekday_price)->toBe(1000)->and(app(ClubSettings::class)->racket_price)->toBe(77)
        ->and(Activity::query()->where('description', 'like', '%old-log-secret%')->exists())->toBeFalse();
});

it('dry-run menjalankan simulasi penuh lalu memulihkan database settings log dan auth', function () {
    $by = User::factory()->withRole('owner')->create();
    $settings = app(ClubSettings::class)->toArray();
    $logs = Activity::count();
    $slots = PriceSlot::count();
    $summary = app(ImportLegacyBackup::class)->handle(legacyPath(legacyFixture()), $by, true);
    expect($summary['new_revenue'])->toBe(2370)->and(Reservation::count())->toBe(0)->and(Transaction::count())->toBe(0)->and(Coach::count())->toBe(0)->and(Customer::count())->toBe(0)
        ->and(LegacyImportRun::count())->toBe(0)->and(Activity::count())->toBe($logs)->and(PriceSlot::count())->toBe($slots)->and(app(ClubSettings::class)->toArray())->toBe($settings);
    $this->assertGuest();
    expect(app(ImportLegacyBackup::class)->handle(legacyPath(legacyFixture()), $by)['new_revenue'])->toBe(2370);
});

it('impor ulang ditolak bahkan bila backup pertama tanpa data operasional', function () {
    $by = User::factory()->withRole('owner')->create();
    $path = legacyPath(legacyFixture(true));
    app(ImportLegacyBackup::class)->handle($path, $by);
    expect(fn () => app(ImportLegacyBackup::class)->handle($path, $by))->toThrow(ValidationException::class, 'sudah pernah');
    expect(LegacyImportRun::count())->toBe(1);
});

it('database operasional terisi ditolak tanpa mengubah isinya', function () {
    $by = User::factory()->withRole('owner')->create();
    $coach = Coach::factory()->create();
    expect(fn () => app(ImportLegacyBackup::class)->handle(legacyPath(legacyFixture()), $by))->toThrow(ValidationException::class, 'harus kosong');
    expect(Coach::sole()->id)->toBe($coach->id)->and(LegacyImportRun::count())->toBe(0);
});

it('konflik booking atau sesi coach membatalkan semua data dan pengaturan (BR-11..15/94)', function (string $conflict) {
    $data = legacyFixture();
    $by = User::factory()->withRole('owner')->create();
    $settings = app(ClubSettings::class)->toArray();
    if ($conflict === 'court') {
        $data['resv'][1]['start'] = 8;
    }
    if ($conflict === 'session-court') {
        $data['coachBookings'][0]['date'] = '2026-11-11';
        $data['coachBookings'][0]['start'] = 8;
        $data['coachBookings'][0]['court'] = 1;
    }
    if ($conflict === 'coach') {
        $duplicate = $data['coachBookings'][0];
        $duplicate['id'] = 's2';
        $data['coachBookings'][] = $duplicate;
    }
    expect(fn () => app(ImportLegacyBackup::class)->handle(legacyPath($data), $by))->toThrow(ValidationException::class);
    expect(Reservation::count())->toBe(0)->and(Transaction::count())->toBe(0)->and(LegacyImportRun::count())->toBe(0)->and(app(ClubSettings::class)->toArray())->toBe($settings);
})->with(['court', 'session-court', 'coach']);

it('sesi dengan lapangan membuat reservasi terkait dan melaporkan selisih omset', function () {
    $data = legacyFixture();
    $data['coachBookings'][0]['court'] = 2;
    $summary = app(ImportLegacyBackup::class)->handle(legacyPath($data), User::factory()->withRole('owner')->create());
    $session = CoachSession::sole();
    expect($session->reservation_id)->not->toBeNull()->and($session->reservation->duration_hours)->toBe(2)
        ->and($summary['counts']['reservations_total'])->toBe(4)->and($summary['new_revenue'])->toBe(4370);
});

it('event promo tanpa link tidak otomatis diposting dan link yatim ditolak', function () {
    $by = User::factory()->withRole('owner')->create();
    $data = legacyFixture();
    $data['income'] = array_values(array_filter($data['income'], fn ($r) => ($r['link'] ?? null) !== 'eve1'));
    $data['expense'] = array_values(array_filter($data['expense'], fn ($r) => ! in_array($r['link'] ?? null, ['eve1', 'prp1'])));
    app(ImportLegacyBackup::class)->handle(legacyPath($data), $by);
    expect(Transaction::query()->whereIn('source_type', ['club_event', 'partnership'])->count())->toBe(0);
});

it('data cacat ditolak dan seluruh impor di-rollback (BR-94)', function (string $case) {
    $data = legacyFixture();
    match ($case) {
        'float' => $data['resv'][0]['lap'] = 1.5,
        'negative' => $data['income'][0]['amt'] = -1,
        'string-money' => $data['resv'][0]['total'] = '750',
        'date' => $data['resv'][0]['date'] = '2026-02-30',
        'duplicate' => $data['resv'][1]['id'] = 'r1',
        'unknown-enum' => $data['events'][0]['jenis'] = 'Tidak dikenal',
        'unknown-link' => $data['income'][0]['link'] = 'evmissing',
        'snapshot' => $data['resv'][0]['total'] = 751,
        'unknown-coach' => $data['coachBookings'][0]['coachId'] = 'missing',
        'unknown-court' => $data['resv'][0]['court'] = 50,
        'coverage' => $data['tarif'][0]['to'] = 22,
        'missing-section' => $data['members'] = null,
    };
    expect(fn () => app(ImportLegacyBackup::class)->handle(legacyPath($data), User::factory()->withRole('owner')->create()))->toThrow(ValidationException::class);
    expect(LegacyImportRun::count())->toBe(0)->and(Transaction::count())->toBe(0)->and(Reservation::count())->toBe(0);
})->with(['float', 'negative', 'string-money', 'date', 'duplicate', 'unknown-enum', 'unknown-link', 'snapshot', 'unknown-coach', 'unknown-court', 'coverage', 'missing-section']);

it('file bukan JSON ditolak dengan pesan validasi', function () {
    Storage::disk('legacy-fixture')->put('bad.json', '{broken');
    expect(fn () => app(LegacyBackupReader::class)->read(Storage::disk('legacy-fixture')->path('bad.json')))->toThrow(ValidationException::class, 'JSON tidak valid');
});

it('lock mencegah dua importer berjalan bersamaan', function () {
    $lock = Cache::lock('el-oasis:legacy-import', 3600);
    $lock->get();
    try {
        expect(fn () => app(ImportLegacyBackup::class)->handle(legacyPath(legacyFixture()), User::factory()->withRole('owner')->create()))->toThrow(ValidationException::class, 'sedang berjalan');
    } finally {
        $lock->release();
    }
});

it('perintah wajib memakai aktor aktif dan permission bukan nama peran', function () {
    $path = legacyPath(legacyFixture(true));
    $this->artisan('eloasis:import-legacy', ['path' => $path, '--dry-run' => true])->expectsOutputToContain('Tentukan --user')->assertFailed();
    $cashier = User::factory()->withRole('cashier')->create();
    $this->artisan('eloasis:import-legacy', ['path' => $path, '--user' => $cashier->id])->assertFailed();
    $custom = User::factory()->create();
    $custom->givePermissionTo(ImportLegacyBackup::PERMISSIONS);
    $this->artisan('eloasis:import-legacy', ['path' => $path, '--user' => $custom->id, '--dry-run' => true])->expectsOutputToContain('Simulasi selesai')->expectsOutputToContain('Selisih omset: Rp 0')->assertSuccessful();
    $custom->update(['is_active' => false]);
    expect(fn () => app(ImportLegacyBackup::class)->handle($path, $custom))->toThrow(AuthorizationException::class);
});

it('mode paid tetap berlaku pada tanggal pembayaran historis dan DP nol', function () {
    $settings = app(ClubSettings::class);
    $settings->revenue_recognition = RevenueRecognition::Paid;
    $settings->save();
    app(ImportLegacyBackup::class)->handle(legacyPath(legacyFixture()), User::factory()->withRole('owner')->create());
    expect(Transaction::query()->where('source_type', 'reservation')->sum('amount'))->toBe('750')
        ->and(Transaction::query()->where('source_type', 'reservation')->pluck('date')->map(fn ($d) => $d->toDateString())->unique()->all())->toBe(['2026-11-11']);
});

it('penghitungan snapshot coach tidak kehilangan Rupiah karena float', function () {
    $session = new CoachSession(['rate_snapshot' => 9007199254740993, 'fee_snapshot' => 1001, 'duration_minutes' => 90]);
    expect($session->customerAmount())->toBe(13510798882111490)->and($session->coachFee())->toBe(1502);
});

it('kegagalan posting tak terduga rollback seluruh data dan melepas lock', function () {
    $by = User::factory()->withRole('owner')->create();
    $settings = app(ClubSettings::class)->toArray();
    $fail = true;
    Transaction::creating(function () use (&$fail): void {
        if ($fail) {
            throw new RuntimeException('simulasi gagal posting');
        }
    });
    try {
        expect(fn () => app(ImportLegacyBackup::class)->handle(legacyPath(legacyFixture()), $by))->toThrow(RuntimeException::class, 'simulasi gagal posting');
        expect(Transaction::count())->toBe(0)->and(Reservation::count())->toBe(0)->and(LegacyImportRun::count())->toBe(0)
            ->and(app(ClubSettings::class)->toArray())->toBe($settings);
    } finally {
        $fail = false;
    }
    expect(app(ImportLegacyBackup::class)->handle(legacyPath(legacyFixture()), $by)['new_revenue'])->toBe(2370);
});

it('cache settings juga dipulihkan sesudah dry-run', function () {
    $settings = app(ClubSettings::class)->toArray();
    $config = config('settings');
    $config['cache']['enabled'] = true;
    $config['cache']['store'] = 'array';
    app()->instance(SettingsCacheFactory::class, new SettingsCacheFactory($config));
    app(ImportLegacyBackup::class)->handle(legacyPath(legacyFixture()), User::factory()->withRole('owner')->create(), true);
    expect(app(ClubSettings::class)->toArray())->toBe($settings);
    $cache = app(SettingsCacheFactory::class)->build();
    expect($cache->get(ClubSettings::class))->toBeNull();
});

it('bentrokan identitas pelanggan ditolak tanpa kehilangan nomor HP', function () {
    $data = legacyFixture();
    $member = $data['members'][0];
    $member['id'] = 'm2';
    $member['phone'] = '089999999999';
    $data['members'][] = $member;
    expect(fn () => app(ImportLegacyBackup::class)->handle(legacyPath($data), User::factory()->withRole('owner')->create()))->toThrow(ValidationException::class, 'ambigu');
    expect(Customer::count())->toBe(0);
});

it('jumlah lapangan menyesuaikan pengaturan impor tanpa memakai ID lama', function () {
    $data = legacyFixture(true);
    $data['settings']['courts'] = 5;
    app(ImportLegacyBackup::class)->handle(legacyPath($data), User::factory()->withRole('owner')->create());
    expect(Court::query()->where('is_active', true)->count())->toBe(5);
});

it('entri link nol dari prototype tetap dapat disinkronkan', function () {
    $data = legacyFixture();
    $data['income'][1]['amt'] = 0;
    $data['coachBookings'][0]['tarif'] = 0;
    app(ImportLegacyBackup::class)->handle(legacyPath($data), User::factory()->withRole('owner')->create());
    expect(CoachSession::sole()->transactions()->income()->count())->toBe(0);
});

it('posisi karyawan kosong tetap dipertahankan tanpa mengarang jabatan', function () {
    $data = legacyFixture();
    $data['employees'][0]['pos'] = '';
    app(ImportLegacyBackup::class)->handle(legacyPath($data), User::factory()->withRole('owner')->create());
    expect(Employee::sole()->position)->toBe('');
});
