<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\AcademyAssessment;
use App\Models\AcademyAttendance;
use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademyMatch;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademyRequest;
use App\Models\AcademySession;
use App\Models\AcademySetting;
use App\Models\AcademyStudent;
use App\Models\AcademyTournament;
use App\Models\ClubEvent;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\Community;
use App\Models\Competitor;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\EventFinanceEntry;
use App\Models\Holiday;
use App\Models\InventoryItem;
use App\Models\LegacyImportRun;
use App\Models\Member;
use App\Models\MembershipPeriod;
use App\Models\Partnership;
use App\Models\PayrollRun;
use App\Models\Permission;
use App\Models\PriceSlot;
use App\Models\ReportExport;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Shift;
use App\Models\Transaction;
use App\Models\TransactionCategory;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureAuthLogging();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::preventLazyLoading(! app()->isProduction());

        // Nama pendek & stabil untuk kolom polimorfik (transactions.source_type,
        // payments.payable_type, activity_log.subject_type, model_has_roles.model_type).
        // Model baru yang dicatat activity log / diposting ke keuangan WAJIB didaftarkan.
        Relation::enforceMorphMap([
            'academy_setting' => AcademySetting::class,
            'academy_program' => AcademyProgram::class,
            'academy_package' => AcademyPackage::class,
            'academy_student' => AcademyStudent::class,
            'academy_class' => AcademyClass::class,
            'academy_session' => AcademySession::class,
            'academy_enrollment' => AcademyEnrollment::class,
            'academy_attendance' => AcademyAttendance::class,
            'academy_assessment' => AcademyAssessment::class,
            'academy_tournament' => AcademyTournament::class,
            'academy_match' => AcademyMatch::class,
            'academy_request' => AcademyRequest::class,
            'inventory_item' => InventoryItem::class,
            'user' => User::class,
            'role' => Role::class,
            'permission' => Permission::class,
            'court' => Court::class,
            'court_block' => CourtBlock::class,
            'price_slot' => PriceSlot::class,
            'holiday' => Holiday::class,
            'customer' => Customer::class,
            'community' => Community::class,
            'transaction_category' => TransactionCategory::class,
            'transaction' => Transaction::class,
            'reservation' => Reservation::class,
            'coach' => Coach::class,
            'coach_session' => CoachSession::class,
            'club_event' => ClubEvent::class,
            'event_finance_entry' => EventFinanceEntry::class,
            'partnership' => Partnership::class,
            'competitor' => Competitor::class,
            'member' => Member::class,
            'membership_period' => MembershipPeriod::class,
            'employee' => Employee::class,
            'shift' => Shift::class,
            'payroll_run' => PayrollRun::class,
            'report_export' => ReportExport::class,
            'legacy_import_run' => LegacyImportRun::class,
        ]);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Owner selalu boleh semua (docs/02). Ini satu-satunya pengecekan nama
     * peran di kode — selain itu selalu cek permission (ADR-014).
     */
    protected function configureAuthorization(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            if ($user->isOwner()) {
                return true;
            }

            // BR-130: izin peran yang dicabut khusus untuk akun ini.
            return in_array($ability, $user->deniedPermissions(), true) ? false : null;
        });
    }

    /**
     * Catat login/logout ke activity log & simpan waktu login terakhir.
     */
    protected function configureAuthLogging(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();

            activity('auth')->causedBy($event->user)->event('login')->log('Masuk ke sistem');
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            activity('auth')->causedBy($event->user)->event('logout')->log('Keluar dari sistem');
        });
    }
}
