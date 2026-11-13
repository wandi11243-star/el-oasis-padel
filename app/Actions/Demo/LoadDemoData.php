<?php

declare(strict_types=1);

namespace App\Actions\Demo;

use App\Actions\Coaching\SaveCoachSession;
use App\Actions\Employees\SaveEmployee;
use App\Actions\Events\RecordEventFinance;
use App\Actions\Members\RegisterMember;
use App\Actions\Partnerships\PostPartnershipFinance;
use App\Actions\Payroll\RunPayroll;
use App\Actions\Reservations\CancelReservation;
use App\Actions\Reservations\CreateReservation;
use App\Enums\BookingSource;
use App\Enums\CoachLevel;
use App\Enums\RevenueRecognition;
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
use App\Models\PriceSlot;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use App\Services\Finance\FinancePostingService;
use App\Settings\ClubSettings;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

final class LoadDemoData
{
    public const SEED = 20260601;

    public function handle(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Data contoh tidak boleh dimuat di production.');
        }
        $lock = Cache::lock('el-oasis:demo-data', 3600);
        if (! $lock->get()) {
            throw new RuntimeException('Pemuatan data contoh lain sedang berjalan.');
        }
        $previous = Auth::user();
        try {
            DB::transaction(function (): void {
                $this->ensureEmpty();
                $settings = app(ClubSettings::class);
                if ($settings->open_hour !== 6 || $settings->close_hour !== 23 || $settings->racket_price !== 35000 || $settings->default_member_fee !== 1500000 || $settings->revenue_recognition !== RevenueRecognition::Full) {
                    throw new RuntimeException('Data contoh memerlukan pengaturan operasional awal dan mode omset full; pengaturan tidak ditimpa.');
                }
                $expected = [[6, 10, 150000, 200000], [10, 15, 120000, 150000], [15, 18, 180000, 250000], [18, 23, 250000, 300000]];
                $actual = PriceSlot::query()->orderBy('start_hour')->get()->map(fn (PriceSlot $slot) => [$slot->start_hour, $slot->end_hour, $slot->weekday_price, $slot->weekend_price])->all();
                $courts = Court::query()->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get();
                if ($actual !== $expected || $courts->count() !== 3 || $courts->where('is_active', true)->count() !== 3) {
                    throw new RuntimeException('Data contoh memerlukan tiga lapangan aktif dan tarif awal; master tidak ditimpa.');
                }
                $by = User::query()->where('email', 'owner@eloasis.test')->first();
                $coachUser = User::query()->where('email', 'coach@eloasis.test')->first();
                if (! $by || ! $coachUser || ! $by->is_active || ! $by->can('reservation.create') || ! $by->can('income.manage') || ! $by->can('expense.manage')) {
                    throw new RuntimeException('Siapkan akun demo aktif melalui DemoUsersSeeder dahulu.');
                }
                foreach (['customer.manage', 'coach.manage', 'coach-session.manage', 'reservation.cancel', 'member.manage', 'employee.manage', 'payroll.run', 'event.manage', 'event.post-finance', 'partnership.manage', 'partnership.post-finance'] as $permission) {
                    if (! $by->can($permission)) {
                        throw new RuntimeException('Akun pelaksana demo tidak memiliki izin: '.$permission);
                    }
                }
                $rafa = Coach::query()->where('user_id', $coachUser->id)->where('name', 'Coach Rafa')->first();
                if (Coach::query()->when($rafa, fn ($query) => $query->whereKeyNot($rafa->id))->exists()) {
                    throw new RuntimeException('Profil coach non-demo sudah ada; gunakan database contoh terpisah.');
                }
                Auth::setUser($by);
                $random = new Randomizer(new Mt19937(self::SEED));
                $this->at('2026-06-01', function () use ($by, $coachUser, $rafa, $courts, $random): void {
                    $coaches = [];
                    foreach ([['Coach Rafa', 'Teknik dasar & footwork', 'beginner', 300000, 200000], ['Coach Dimas', 'Intermediate & rally', 'intermediate', 400000, 280000], ['Coach Miguel', 'Advanced & kompetisi', 'advanced', 500000, 350000]] as $i => $definition) {
                        $coach = $i === 0 ? ($rafa ?? new Coach) : new Coach;
                        $coach->fill(['name' => $definition[0], 'specialization' => $definition[1], 'level' => CoachLevel::from($definition[2]), 'rate_per_hour' => $definition[3], 'fee_per_hour' => $definition[4], 'available_days' => 'Senin–Minggu', 'available_hours' => '06:00–23:00', 'is_active' => true]);
                        if ($i === 0) {
                            $coach->user_id = $coachUser->id;
                        }
                        $coach->save();
                        $coaches[] = $coach;
                    }
                    $customers = [];
                    foreach (['Nadia', 'Budi', 'Sinta', 'Dewi', 'Rizky', 'Ayu', 'Arif', 'Maya', 'Dimas', 'Putri', 'Bayu', 'Rina', 'Fajar', 'Dian', 'Andre', 'Citra', 'Rafi', 'Nina', 'Yoga', 'Vina', 'Rian', 'Tia', 'Reza', 'Lina', 'Adit', 'Sari', 'Fahri', 'Intan', 'Hadi', 'Novi', 'Irwan', 'Tari', 'Doni', 'Rani', 'Kevin', 'Alia', 'Dika', 'Laras', 'Gilang', 'Mira'] as $i => $name) {
                        $customers[] = Customer::query()->create(['name' => $name.' Contoh', 'phone' => '08120000'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)]);
                    }
                    foreach ([['Rina', 'Club Manager', 8000000], ['Adit', 'Admin / Kasir', 4500000], ['Sinta', 'Admin / Kasir', 4500000], ['Joko', 'Operasional', 3500000], ['Wawan', 'Operasional', 3500000]] as [$name,$position,$salary]) {
                        app(SaveEmployee::class)->handle(null, ['name' => $name, 'position' => $position, 'monthly_salary' => $salary, 'start_date' => '2026-05-15', 'is_active' => true], $by);
                    }
                    foreach (['2026-06-01', '2026-07-01'] as $date) {
                        $this->at($date, function () use ($date, $by): void {
                            app(RunPayroll::class)->handle(substr($date, 0, 7), $by);
                            foreach ([['land_rent', 25000000], ['internet', 1500000], ['utilities', 10000000]] as [$slug,$amount]) {
                                $this->manual($by, TransactionType::Expense, $slug, $date, 'Biaya tetap bulanan contoh', $amount);
                            }
                        });
                    }
                    for ($date = CarbonImmutable::parse('2026-06-01'); $date->lte('2026-07-16'); $date = $date->addDay()) {
                        $day = $date->toDateString();
                        $this->at($day, function () use ($date, $day, $by, $coaches, $customers, $courts, $random): void {
                            // Sesi memakai 06–08 agar tidak bentrok dengan booking acak 08–23.
                            if ($random->getInt(0, 99) < 55) {
                                for ($q = 0,$sessions = $random->getInt(1, 2); $q < $sessions; $q++) {
                                    $customer = $customers[$random->getInt(0, 39)];
                                    app(SaveCoachSession::class)->handle(null, ['date' => $day, 'start_hour' => 6, 'duration_minutes' => $random->getInt(1, 2) * 60, 'coach_id' => $coaches[($date->dayOfYear + $q) % 3]->id, 'court_id' => $courts[$q]->id, 'customer_id' => $customer->id, 'status' => $day < '2026-07-16' ? 'completed' : 'scheduled', 'notes' => 'Data contoh'], $by);
                                }
                            }
                            $used = [];
                            $target = $date->isWeekend() ? $random->getInt(14, 20) : $random->getInt(9, 14);
                            for ($made = 0,$tries = 0; $made < $target && $tries < 300; $tries++) {
                                $court = $random->getInt(0, 2);
                                $hour = $random->getInt(8, 21);
                                $duration = $random->getInt(1, 5) <= 3 ? 1 : 2;
                                if (isset($used[$court][$hour]) || ($duration === 2 && isset($used[$court][$hour + 1]))) {
                                    continue;
                                }
                                for ($h = $hour; $h < $hour + $duration; $h++) {
                                    $used[$court][$h] = true;
                                }
                                $customer = $customers[$random->getInt(0, 39)];
                                $status = $random->getInt(1, 100);
                                $reservation = app(CreateReservation::class)->handle(['date' => $day, 'court_id' => $courts[$court]->id, 'start_hour' => $hour, 'duration_hours' => $duration, 'customer_id' => $customer->id, 'source' => BookingSource::cases()[$random->getInt(0, 4)]->value, 'racket_qty' => [0, 0, 0, 1, 2, 2, 4][$random->getInt(0, 6)], 'payment_mode' => $status <= 84 ? 'full' : 'dp', 'payment_amount' => 0, 'notes' => 'Data contoh'], $by);
                                if ($status > 96) {
                                    app(CancelReservation::class)->handle($reservation, 'Pembatalan contoh', 0, $by);
                                }
                                $made++;
                            }
                            if ($made !== $target) {
                                throw new RuntimeException('Generator contoh tidak menemukan slot yang cukup.');
                            }
                            $this->manual($by, TransactionType::Income, 'fnb', $day, 'Penjualan kiosk harian contoh', $random->getInt(30, 90) * 10000);
                            if ($random->getInt(0, 99) < 25) {
                                $this->manual($by, TransactionType::Income, 'pro_shop', $day, 'Penjualan pro shop contoh', $random->getInt(15, 55) * 10000);
                            }
                            if ($random->getInt(0, 99) < 18) {
                                $this->manual($by, TransactionType::Expense, 'other_expense', $day, 'Operasional harian contoh', $random->getInt(2, 15) * 50000);
                            }
                            if ($random->getInt(0, 99) < 8) {
                                $this->manual($by, TransactionType::Expense, 'maintenance', $day, 'Perawatan contoh', $random->getInt(5, 30) * 100000);
                            }
                        });
                    }
                    for ($i = 0; $i < 10; $i++) {
                        $start = ['2026-06-01', '2026-06-15', '2026-07-01'][$i % 3];
                        $this->at($start, fn () => app(RegisterMember::class)->handle(['customer_id' => $customers[$i]->id, 'monthly_fee' => 1500000, 'start_date' => $start, 'end_date' => CarbonImmutable::parse($start)->addMonthsNoOverflow(1 + $i % 2)->toDateString(), 'record_first_payment' => true], $by));
                    }
                    $this->events($by);
                    activity('demo')->causedBy($by)->event('seeded')->withProperties(['seed' => self::SEED, 'from' => '2026-06-01', 'to' => '2026-07-16'])->log('Memuat data operasional contoh');
                });
            });
        } finally {
            if ($previous instanceof User) {
                Auth::setUser($previous);
            } else {
                Auth::forgetUser();
            }
            $lock->release();
        }
    }

    private function ensureEmpty(): void
    {
        foreach ([Customer::class, CoachSession::class, CourtBlock::class, Employee::class, Member::class, MembershipPeriod::class, Payment::class, PayrollRun::class, ReservationSlot::class, Transaction::class, ClubEvent::class, Partnership::class, Holiday::class, LegacyImportRun::class] as $model) {
            if ($model::query()->exists()) {
                throw new RuntimeException('Data operasional sudah ada; seeder tidak menghapus atau menggabungkannya.');
            }
        }
        if (Reservation::withTrashed()->exists()) {
            throw new RuntimeException('Reservasi sudah ada; gunakan database contoh terpisah.');
        }
    }

    /** @param Closure():mixed $callback */
    private function at(string $date, Closure $callback): void
    {
        CarbonImmutable::withTestNow(CarbonImmutable::parse($date)->setTime(12, 0), $callback);
    }

    private function manual(User $by, TransactionType $type, string $slug, string $date, string $description, int $amount): void
    {
        $category = TransactionCategory::query()->where('slug', $slug)->firstOrFail();
        app(FinancePostingService::class)->importManual($type, $category, CarbonImmutable::parse($date), $description, $amount, $by);
    }

    private function events(User $by): void
    {
        foreach ([
            ['El Oasis Open Tournament Vol.1', 'tournament', '2026-06-20', '2026-06-21', 24, 1500000, 24, 12000000, 12500000, 'completed', true],
            ['Fun Games & Community Day Juli', 'fun_games', '2026-07-12', '2026-07-12', 60, 300000, 60, 6000000, 6000000, 'completed', true],
            ['El Oasis Open Tournament Vol.2', 'tournament', '2026-08-15', '2026-08-16', 32, 1500000, 11, 15000000, 0, 'registration_open', false],
            ['Coaching Clinic bareng Coach Miguel', 'coaching_clinic', '2026-08-02', '2026-08-02', 20, 500000, 6, 3000000, 0, 'registration_open', false],
        ] as [$name,$type,$start,$end,$target,$fee,$registered,$budget,$actual,$status,$post]) {
            $event = ClubEvent::query()->create(['name' => $name, 'type' => $type, 'start_date' => $start, 'end_date' => $end, 'target_participants' => $target, 'registration_fee' => $fee, 'registered_count' => $registered, 'budget' => $budget, 'actual_cost' => $actual, 'status' => $status, 'created_by' => $by->id]);
            if ($post) {
                // These completed demo events explicitly represent fully received fees and paid expenses.
                foreach (['income' => $registered * $fee, 'expense' => $actual] as $entryType => $amount) {
                    $this->at($start, fn () => app(RecordEventFinance::class)->handle($event, ['type' => $entryType, 'amount' => $amount, 'date' => $start, 'description' => 'Contoh transaksi aktual  -  '.$name, 'method' => 'other', 'token' => (string) Str::uuid()], $by));
                }
            }
        }
        foreach ([
            ['Court Branding Brand X', 'brand_collab', 'Brand X Isotonic', '2026-06-01', '2026-11-30', 60000000, 5000000, 'active', true],
            ['Promo Pagi Hemat 20%', 'discount_promo', null, '2026-07-01', '2026-07-31', 0, 500000, 'active', false],
            ['Endorse Tim Padel Riau', 'endorsement', 'Tim Padel Riau', '2026-08-01', '2027-01-31', 0, 9000000, 'draft', false],
        ] as [$name,$type,$partner,$start,$end,$value,$cost,$status,$post]) {
            $partnership = Partnership::query()->create(['name' => $name, 'type' => $type, 'partner_name' => $partner, 'start_date' => $start, 'end_date' => $end, 'contract_value' => $value, 'cost' => $cost, 'status' => $status, 'created_by' => $by->id]);
            if ($post) {
                app(PostPartnershipFinance::class)->handle($partnership, $by);
            }
        }
    }
}
