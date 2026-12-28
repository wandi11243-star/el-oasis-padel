<?php

declare(strict_types=1);

namespace App\Actions\Legacy;

use App\Actions\Coaching\SaveCoachSession;
use App\Actions\Partnerships\PostPartnershipFinance;
use App\Actions\Reservations\ImportLegacyReservation;
use App\Actions\Settings\UpdatePriceSlots;
use App\Enums\BookingSource;
use App\Enums\CoachLevel;
use App\Enums\CoachSessionStatus;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\PartnershipStatus;
use App\Enums\PartnershipType;
use App\Enums\TransactionType;
use App\Models\ClubEvent;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LegacyImportRun;
use App\Models\Member;
use App\Models\MembershipPeriod;
use App\Models\Partnership;
use App\Models\Payment;
use App\Models\PayrollRun;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use App\Services\Finance\PostingEntry;
use App\Services\Legacy\LegacyBackupReader;
use App\Settings\ClubSettings;
use Brick\Math\BigInteger;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelSettings\Support\SettingsCacheFactory;
use Throwable;

final class ImportLegacyBackup
{
    public const PERMISSIONS = ['settings.operational', 'settings.investment', 'reservation.create', 'coach.manage', 'coach-session.manage', 'event.manage', 'event.post-finance', 'partnership.manage', 'partnership.post-finance', 'member.manage', 'employee.manage', 'income.manage', 'expense.manage'];

    public function __construct(private readonly LegacyBackupReader $reader, private readonly ClubSettings $settings) {}

    /** @return array{counts:array<string,int>,old_revenue:int,new_revenue:int,difference:int,ignored_linked:int} */
    public function handle(string $path, User $by, bool $dryRun = false): array
    {
        if (! $by->is_active) {
            throw new AuthorizationException('Akun pelaksana tidak aktif.');
        }
        foreach (self::PERMISSIONS as $permission) {
            if (! $by->can($permission)) {
                throw new AuthorizationException('Izin diperlukan: '.$permission);
            }
        }
        $data = $this->reader->read($path);
        $lock = Cache::lock('el-oasis:legacy-import', 3600);
        if (! $lock->get()) {
            $this->reader->fail('import', 'Impor lain sedang berjalan.');
        }
        $previous = Auth::user();
        Auth::setUser($by);
        $level = DB::transactionLevel();
        try {
            DB::beginTransaction();
            if (LegacyImportRun::query()->exists()) {
                $this->reader->fail('import', 'Impor prototype sudah pernah dilakukan.');
            }
            foreach ([Coach::class, Customer::class, Employee::class, CoachSession::class, Member::class, MembershipPeriod::class, PayrollRun::class, Transaction::class, Payment::class, CourtBlock::class, ReservationSlot::class, ClubEvent::class, Partnership::class, Holiday::class] as $model) {
                if ($model::query()->exists()) {
                    $this->reader->fail('import', 'Database operasional harus kosong: '.(new $model)->getTable());
                }
            }
            if (Reservation::withTrashed()->exists()) {
                $this->reader->fail('import', 'Database operasional harus kosong: reservations.');
            }
            $run = LegacyImportRun::query()->create(['source' => 'prototype', 'sha256' => (string) $data['_import_sha256'], 'user_id' => $by->id, 'summary' => []]);
            $summary = $this->apply($data, $by);
            $run->update(['summary' => $summary]);
            activity('legacy_import')->performedOn($run)->causedBy($by)->event('imported')->withProperties($summary)->log('Mengimpor backup JSON prototype');
            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }

            return $summary;
        } catch (Throwable $e) {
            if (DB::transactionLevel() > $level) {
                DB::rollBack();
            }
            throw $e;
        } finally {
            try {
                $cache = app(SettingsCacheFactory::class)->build(ClubSettings::repository());
                if ($cache->isEnabled()) {
                    $cache->clear();
                }
                $this->settings->refresh();
            } finally {
                if ($previous instanceof User) {
                    Auth::setUser($previous);
                } else {
                    Auth::forgetUser();
                }
                $lock->release();
            }
        }
    }

    /** @param array<string,mixed> $data
     * @return array{counts:array<string,int>,old_revenue:int,new_revenue:int,difference:int,ignored_linked:int} */
    private function apply(array $data, User $by): array
    {
        /** @var array<string,mixed> $raw */
        $raw = $data['settings'];
        $map = ['open' => 'open_hour', 'close' => 'close_hour', 'racket' => 'racket_price', 'invest' => 'investment_amount', 'targetOm' => 'target_monthly_revenue', 'targetPr' => 'target_monthly_profit'];
        foreach ($map as $old => $new) {
            $this->settings->{$new} = (int) $raw[$old];
        }
        $this->settings->operation_start_date = (string) $raw['startOp'];
        $this->settings->save();
        $slots = array_map(fn (array $r) => ['name' => (string) $r['name'], 'start_hour' => (int) $r['from'], 'end_hour' => (int) $r['to'], 'weekday_price' => (int) $r['wd'], 'weekend_price' => (int) $r['we']], $this->reader->rows($data, 'tarif'));
        app(UpdatePriceSlots::class)->handle($slots, $by);
        $courts = [];
        $existing = Court::query()->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get();
        $courtCount = (int) $raw['courts'];
        for ($i = 1; $i <= max($courtCount, $existing->count()); $i++) {
            $court = $existing->get($i - 1) ?? new Court(['name' => 'Lapangan '.$i, 'sort_order' => $i]);
            $court->is_active = $i <= $courtCount;
            $court->save();
            if ($court->is_active) {
                $courts[$i] = $court;
            }
        }
        $coaches = [];
        $active = [];
        foreach ($this->reader->rows($data, 'coaches') as $r) {
            $coach = Coach::query()->create(['name' => (string) $r['nama'], 'specialization' => (string) ($r['spec'] ?? ''), 'level' => $this->enum(CoachLevel::class, (string) $r['level']), 'phone' => (string) ($r['phone'] ?? ''), 'rate_per_hour' => (int) $r['tarif'], 'fee_per_hour' => (int) $r['fee'], 'available_days' => (string) ($r['days'] ?? ''), 'available_hours' => (string) ($r['hours'] ?? ''), 'bio' => (string) ($r['bio'] ?? ''), 'is_active' => true]);
            $coaches[(string) $r['id']] = $coach;
            $active[$coach->id] = $r['status'] === 'Aktif';
        }
        $links = [];
        foreach (['coachBookings' => 'cb', 'events' => 'ev', 'promos' => 'pr'] as $section => $prefix) {
            foreach ($this->reader->rows($data, $section) as $r) {
                $links[$prefix.(string) $r['id']] = false;
            }
        }
        $ignored = 0;
        foreach (['income', 'expense'] as $section) {
            foreach ($this->reader->rows($data, $section) as $r) {
                if (! empty($r['link'])) {
                    $link = (string) $r['link'];
                    if (! array_key_exists($link, $links)) {
                        $this->reader->fail($section.'.'.$r['id'].'.link', 'Link tidak memiliki sumber: '.$link);
                    } $links[$link] = true;
                    $ignored++;
                }
            }
        }
        foreach ($this->reader->rows($data, 'resv') as $r) {
            $this->context('resv.'.(string) $r['id'], function () use ($r, $courts, $by): void {
                app(ImportLegacyReservation::class)->handle($r, $this->court($courts, (int) $r['court']), $this->customer((string) $r['nama']), BookingSource::from($this->enum(BookingSource::class, (string) $r['src'])), $by);
            });
        }
        foreach ($this->reader->rows($data, 'coachBookings') as $r) {
            $this->context('coachBookings.'.(string) $r['id'], function () use ($r, $coaches, $courts, $by): void {
                $coach = $coaches[(string) $r['coachId']] ?? null;
                if (! $coach) {
                    $this->reader->fail('coachId', 'Coach tidak ditemukan.');
                }
                $minutes = match ((string) $r['dur']) {
                    '1' => 60,'1.5' => 90,'2' => 120,'3' => 180,default => 0
                };
                if ((int) $r['tarif'] > intdiv(PHP_INT_MAX, 180) || (int) $r['fee'] > intdiv(PHP_INT_MAX, 180)) {
                    $this->reader->fail('tarif', 'Snapshot tarif terlalu besar.');
                }
                $customer = $this->customer((string) $r['cust']);
                $session = app(SaveCoachSession::class)->handle(null, ['date' => (string) $r['date'], 'start_hour' => (int) $r['start'], 'duration_minutes' => $minutes, 'coach_id' => $coach->id, 'customer_id' => $customer->id, 'court_id' => (int) $r['court'] > 0 ? $this->court($courts, (int) $r['court'])->id : null, 'status' => $this->enum(CoachSessionStatus::class, (string) $r['status']), 'notes' => 'Impor prototype #'.(string) $r['id']], $by);
                $session->update(['rate_snapshot' => (int) $r['tarif'], 'fee_snapshot' => (int) $r['fee']]);
                app(SaveCoachSession::class)->post($session);
            });
        }
        foreach ($coaches as $coach) {
            $coach->update(['is_active' => $active[$coach->id]]);
        }
        foreach ($this->reader->rows($data, 'events') as $r) {
            $this->context('events.'.(string) $r['id'], function () use ($r, $links, $by): void {
                if ((int) $r['reg'] > 0 && (int) $r['harga'] > intdiv(PHP_INT_MAX, (int) $r['reg'])) {
                    $this->reader->fail('harga', 'Proyeksi event terlalu besar.');
                }
                $event = ClubEvent::query()->create(['name' => (string) $r['nama'], 'type' => $this->enum(EventType::class, (string) $r['jenis']), 'start_date' => (string) $r['start'], 'end_date' => (string) $r['end'], 'target_participants' => (int) $r['target'], 'registration_fee' => (int) $r['harga'], 'registered_count' => (int) $r['reg'], 'budget' => (int) $r['budget'], 'actual_cost' => (int) $r['real'], 'sponsor' => (string) ($r['sponsor'] ?? ''), 'description' => (string) ($r['desc'] ?? ''), 'status' => $this->enum(EventStatus::class, (string) $r['status']), 'created_by' => $by->id]);
                if ($links['ev'.(string) $r['id']]) {
                    // Preserve the prototype posting as legacy, never label its estimate as a verified receipt.
                    $entries = [];
                    if ($event->projectedIncome() > 0) {
                        $entries[] = PostingEntry::income(TransactionCategory::EVENT_REGISTRATION, $event->start_date, $event->name, $event->projectedIncome());
                    }
                    $legacyCost = $event->actual_cost > 0 ? $event->actual_cost : $event->budget;
                    if ($legacyCost > 0) {
                        $entries[] = PostingEntry::expense(TransactionCategory::EVENT_COST, $event->start_date, $event->name, $legacyCost);
                    }
                    app(FinancePostingService::class)->sync($event, $entries);
                }
            });
        }
        foreach ($this->reader->rows($data, 'promos') as $r) {
            $this->context('promos.'.(string) $r['id'], function () use ($r, $links, $by): void {
                $partner = Partnership::query()->create(['name' => (string) $r['nama'], 'type' => $this->enum(PartnershipType::class, (string) $r['tipe']), 'partner_name' => (string) ($r['partner'] ?? ''), 'start_date' => (string) $r['start'], 'end_date' => ! empty($r['end']) ? (string) $r['end'] : null, 'contract_value' => (int) $r['nilai'], 'cost' => (int) $r['biaya'], 'description' => (string) ($r['desc'] ?? ''), 'status' => $this->enum(PartnershipStatus::class, (string) $r['status']), 'created_by' => $by->id]);
                if ($links['pr'.(string) $r['id']]) {
                    app(PostPartnershipFinance::class)->handle($partner, $by);
                }
            });
        }
        foreach ($this->reader->rows($data, 'members') as $r) {
            $this->context('members.'.(string) $r['id'], function () use ($r, $by): void {
                $customer = $this->customer((string) $r['nama'], (string) ($r['phone'] ?? ''));
                // Iuran bulanan lama: periode tanpa jam paket, tidak diposting (BR-141).
                $member = Member::query()->create(['customer_id' => $customer->id, 'start_date' => (string) $r['mulai'], 'end_date' => (string) $r['end'], 'created_by' => $by->id]);
                $member->periods()->create(['period_start' => (string) $r['mulai'], 'period_end' => (string) $r['end'], 'amount' => (int) $r['fee'],
                    'hours' => 0, 'kind' => 'registration', 'is_paid' => false, 'created_by' => $by->id]);
            });
        }
        foreach ($this->reader->rows($data, 'employees') as $r) {
            Employee::query()->create(['name' => (string) $r['nama'], 'position' => (string) ($r['pos'] ?? ''), 'monthly_salary' => (int) $r['gaji'], 'start_date' => (string) $r['mulai'], 'is_active' => $r['status'] === 'Aktif']);
        }
        foreach (['income' => TransactionType::Income, 'expense' => TransactionType::Expense] as $section => $type) {
            foreach ($this->reader->rows($data, $section) as $r) {
                if (! empty($r['link'])) {
                    continue;
                }
                $name = (string) $r['kat'];
                $category = TransactionCategory::query()->where('type', $type)->where('name', $name)->first() ?? TransactionCategory::query()->create(['type' => $type, 'name' => $name, 'slug' => 'legacy-'.$type->value.'-'.substr(hash('sha256', mb_strtolower($name)), 0, 20), 'is_system' => false]);
                app(FinancePostingService::class)->importManual($type, $category, CarbonImmutable::parse((string) $r['date']), (string) $r['desc'], (int) $r['amt'], $by);
            }
        }
        $old = BigInteger::zero();
        foreach ($this->reader->rows($data, 'resv') as $r) {
            if ($r['status'] !== 'Batal') {
                $old = $old->plus((int) $r['total']);
            }
        }
        foreach ($this->reader->rows($data, 'income') as $r) {
            $old = $old->plus((int) $r['amt']);
        }
        $new = BigInteger::of((string) Transaction::query()->income()->sum('amount'));
        $counts = [];
        foreach (LegacyBackupReader::SECTIONS as $section) {
            $counts[$section] = count($this->reader->rows($data, $section));
        }
        $counts['customers'] = Customer::query()->count();
        $counts['reservations_total'] = Reservation::query()->count();

        return ['counts' => $counts, 'old_revenue' => $old->toInt(), 'new_revenue' => $new->toInt(), 'difference' => $new->minus($old)->toInt(), 'ignored_linked' => $ignored];
    }

    private function customer(string $name, string $phone = ''): Customer
    {
        $name = trim($name);
        $customer = Customer::query()->where('name', $name)->first();
        $normalized = Customer::normalizePhone($phone);
        if ($normalized !== null) {
            $phoneOwner = Customer::query()->where('phone', $normalized)->first();
            if (($phoneOwner && $phoneOwner->id !== $customer?->id) || ($customer?->phone !== null && $customer->phone !== $normalized)) {
                $this->reader->fail('customer.phone', 'Nama/nomor HP pelanggan ambigu. Perbaiki backup dahulu.');
            }
        }
        if ($customer) {
            if ($normalized !== null && $customer->phone === null) {
                $customer->update(['phone' => $normalized]);
            }

            return $customer;
        }

        return Customer::query()->create(['name' => $name, 'phone' => $normalized]);
    }

    /** @param array<int,Court> $courts */
    private function court(array $courts, int $number): Court
    {
        return $courts[$number] ?? $this->reader->fail('court', 'Nomor lapangan tidak ditemukan: '.$number);
    }

    /** @param class-string<BookingSource|CoachLevel|CoachSessionStatus|EventType|EventStatus|PartnershipType|PartnershipStatus> $class */
    private function enum(string $class, string $label): string
    {
        foreach ($class::cases() as $case) {
            if ($case->label() === $label) {
                return $case->value;
            }
        }
        $this->reader->fail('enum', 'Nilai prototype tidak dikenal: '.$label);
    }

    /** @param Closure():void $callback */
    private function context(string $key, Closure $callback): void
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            $this->reader->fail($key, implode(' ', $e->validator->errors()->all()));
        }
    }
}
