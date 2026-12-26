<?php

declare(strict_types=1);

use App\Http\Controllers\AcademyController;
use App\Http\Controllers\AcademyPublicController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Attendance\AttendanceAdminController;
use App\Http\Controllers\Attendance\AttendanceReviewController;
use App\Http\Controllers\Attendance\AttendanceShiftController;
use App\Http\Controllers\Coaching\CoachController;
use App\Http\Controllers\Coaching\CoachSessionController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CommunityPlayController;
use App\Http\Controllers\CompetitorController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerDirectoryController;
use App\Http\Controllers\CustomerSearchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Employees\EmployeeAccountController;
use App\Http\Controllers\Employees\EmployeeController;
use App\Http\Controllers\Employees\PayrollController;
use App\Http\Controllers\Events\ClubEventController;
use App\Http\Controllers\Events\PartnershipController;
use App\Http\Controllers\Finance\TransactionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Hris\HrisController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvestmentController;
use App\Http\Controllers\Members\MemberController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\PublicWebsiteController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\Settings\ClubMasterDataController;
use App\Http\Controllers\Settings\ClubSettingsController;
use App\Http\Controllers\Settings\CourtBlockController;
use App\Http\Controllers\TrialFollowUpController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureAcademyHost;
use App\Http\Middleware\EnsureHrisHost;
use Illuminate\Support\Facades\Route;

/*
| Operasional memerlukan login; pengajuan calon murid Academy bersifat publik.
| Registrasi akun publik tetap dimatikan.
| Setiap route WAJIB punya middleware `can:<permission>` (docs/02, ADR-014).
*/

Route::get('academy/start', [AcademyPublicController::class, 'index'])->middleware(EnsureAcademyHost::class.':public')->name('academy.start');
Route::post('academy/apply', [AcademyPublicController::class, 'store'])->middleware([EnsureAcademyHost::class.':public', 'throttle:5,1'])->name('academy.apply');
Route::post('academy-enquiries', [AcademyPublicController::class, 'store'])->middleware('throttle:5,1')->name('website.apply');
Route::get('/', HomeController::class)->name('home');
Route::get('install', InstallController::class)->name('install');
Route::get('website-preview', PublicWebsiteController::class)->name('website.preview');

Route::middleware([EnsureAcademyHost::class, 'auth', 'can:academy.access'])->prefix('academy')->name('academy.')->group(function () {
    Route::get('/', [AcademyController::class, 'index'])->name('index');
    Route::post('actions/{operation}', [AcademyController::class, 'action'])->middleware('throttle:60,1')->name('action');
    Route::post('{resource}', [AcademyController::class, 'store'])->middleware('can:academy.manage')->name('store');
    Route::put('{resource}/{record}', [AcademyController::class, 'update'])->whereNumber('record')->middleware('can:academy.manage')->name('update');
});

// HRIS (docs/25 §4): hanya host hris.eloasispadel.com; loopback untuk lokal/testing/demo.
Route::middleware([EnsureHrisHost::class, 'auth', 'can:attendance.self'])->prefix('hris')->name('hris.')->group(function () {
    Route::get('/', [HrisController::class, 'home'])->name('home');
    Route::get('face', [HrisController::class, 'showEnrol'])->name('face.create');
    Route::post('face', [HrisController::class, 'enrol'])->name('face.store');
    Route::get('punch/{direction}', [HrisController::class, 'showPunch'])->whereIn('direction', ['in', 'out'])->name('punch.create');
    Route::post('punch/{direction}', [HrisController::class, 'punch'])->whereIn('direction', ['in', 'out'])->name('punch.store');
});

Route::middleware(['auth'])->group(function () {

    Route::get('dashboard', DashboardController::class)
        ->middleware('can:dashboard.view')
        ->name('dashboard');

    // M16 — Investasi
    Route::get('investment', [InvestmentController::class, 'index'])->middleware('can:investment.view')->name('investment.index');

    // M2 — Reservasi
    Route::prefix('reservations')->name('reservations.')->group(function () {
        Route::middleware('can:reservation.view')->group(function () {
            Route::get('schedule', [ReservationController::class, 'schedule'])->name('schedule');
            Route::get('/', [ReservationController::class, 'index'])->name('index');
            Route::get('quote', [ReservationController::class, 'quote'])->name('quote');
            Route::get('trials', [TrialFollowUpController::class, 'index'])->name('trials.index');
            Route::get('{reservation}/payments', [ReservationController::class, 'payments'])->name('payments.index');
            Route::get('{reservation}/bill', [ReservationController::class, 'bill'])->name('bill');
        });
        Route::post('/', [ReservationController::class, 'store'])->middleware('can:reservation.create')->name('store');
        Route::post('recurring', [ReservationController::class, 'storeRecurring'])->middleware('can:reservation.create')->name('recurring.store');
        Route::put('{reservation}', [ReservationController::class, 'update'])->middleware('can:reservation.update')->name('update');
        Route::post('{reservation}/trial-follow-up', [TrialFollowUpController::class, 'mark'])->middleware('can:reservation.update')->name('trials.mark');
        Route::post('{reservation}/attendance', [ReservationController::class, 'attendance'])->middleware('can:reservation.update')->name('attendance');
        Route::post('{reservation}/payments', [ReservationController::class, 'storePayment'])->middleware('can:reservation.update')->name('payments.store');
        Route::post('{reservation}/cancel', [ReservationController::class, 'cancel'])->middleware('can:reservation.cancel')->name('cancel');
        Route::delete('{reservation}', [ReservationController::class, 'destroy'])->middleware('can:reservation.delete')->name('destroy');
    });

    Route::get('inventory', [InventoryController::class, 'index'])->middleware('can:inventory.view')->name('inventory.index');
    Route::post('inventory', [InventoryController::class, 'store'])->middleware('can:inventory.manage')->name('inventory.store');
    Route::put('inventory/{item}', [InventoryController::class, 'update'])->middleware('can:inventory.manage')->name('inventory.update');
    Route::post('inventory/{item}/movements', [InventoryController::class, 'movement'])->middleware('can:inventory.move')->name('inventory.movement');

    // M3 — Pelanggan
    Route::get('customer-directory', CustomerDirectoryController::class)->name('customer-directory.index');
    Route::get('customer-directory/personal/{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->middleware('can:customer.view')->name('customer-directory.personal');
    Route::get('customer-directory/community/{community}', [CommunityController::class, 'show'])->whereNumber('community')->middleware('can:community.view')->name('customer-directory.community');
    Route::put('customer-directory/community/{community}', [CommunityController::class, 'update'])->whereNumber('community')->middleware(['can:community.view', 'can:community.manage'])->name('customer-directory.update-community');
    Route::get('customers/search', CustomerSearchController::class)
        ->middleware('can:customer.view')
        ->name('customers.search');
    Route::get('customers', [CustomerController::class, 'index'])->middleware('can:customer.view')->name('customers.index');
    Route::get('customers/{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->middleware('can:customer.view')->name('customers.show');
    Route::middleware('can:customer.manage')->group(function () {
        Route::post('customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    });

    Route::prefix('communities')->name('communities.')->group(function () {
        Route::get('/', [CommunityController::class, 'index'])->middleware('can:community.view')->name('index');

        Route::middleware('can:community.manage')->group(function () {
            Route::get('create', [CommunityController::class, 'create'])->name('create');
            Route::get('customer-search', CustomerSearchController::class)->name('customer-search');
            Route::post('/', [CommunityController::class, 'store'])->name('store');
            Route::put('{community}', [CommunityController::class, 'update'])->name('update');
            Route::post('{community}/officers', [CommunityController::class, 'officer'])->name('officers.store');
            Route::put('{community}/officers/{officer}', [CommunityController::class, 'officer'])->whereNumber('officer')->name('officers.update');
            Route::post('{community}/members', [CommunityController::class, 'member'])->name('members.store');
            Route::put('{community}/members/{member}', [CommunityController::class, 'member'])->whereNumber('member')->name('members.update');
        });

        Route::middleware('can:community.contact')->group(function () {
            Route::post('{community}/contacts', [CommunityController::class, 'contact'])->name('contacts.store');
            Route::put('{community}/contacts/{contact}', [CommunityController::class, 'contact'])->whereNumber('contact')->name('contacts.update');
            Route::post('{community}/contacts/{contact}/complete', [CommunityController::class, 'completeContact'])->whereNumber('contact')->name('contacts.complete');
        });

        Route::middleware('can:community.delete')->group(function () {
            Route::delete('{community}', [CommunityController::class, 'destroy'])->name('destroy');
            Route::delete('{community}/officers/{officer}', [CommunityController::class, 'removeOfficer'])->whereNumber('officer')->name('officers.destroy');
            Route::delete('{community}/members/{member}', [CommunityController::class, 'removeMember'])->whereNumber('member')->name('members.destroy');
            Route::delete('{community}/contacts/{contact}', [CommunityController::class, 'removeContact'])->whereNumber('contact')->name('contacts.destroy');
        });

        Route::get('analytics', [CommunityPlayController::class, 'analytics'])->middleware('can:community.analytics')->name('analytics');
        Route::get('{community}/plays', [CommunityPlayController::class, 'index'])->whereNumber('community')->middleware('can:community.view')->name('plays.index');
        Route::post('{community}/plays', [CommunityPlayController::class, 'save'])->middleware('can:community.play')->name('plays.store');
        Route::put('{community}/plays/{play}', [CommunityPlayController::class, 'save'])->whereNumber('play')->middleware('can:community.play')->name('plays.update');
        Route::delete('{community}/plays/{play}', [CommunityPlayController::class, 'destroy'])->whereNumber('play')->middleware('can:community.delete')->name('plays.destroy');

        Route::get('{community}', [CommunityController::class, 'show'])->whereNumber('community')->middleware('can:community.view')->name('show');
    });

    // M4 — Coach & sesi coach
    Route::get('coaches', [CoachController::class, 'index'])->middleware('can:coach.view')->name('coaches.index');
    Route::middleware('can:coach.manage')->group(function () {
        Route::post('coaches', [CoachController::class, 'store'])->name('coaches.store');
        Route::put('coaches/{coach}', [CoachController::class, 'update'])->name('coaches.update');
        Route::delete('coaches/{coach}', [CoachController::class, 'destroy'])->name('coaches.destroy');
    });
    Route::get('coach-sessions', [CoachSessionController::class, 'index'])->name('coach-sessions.index'); // view-all | view-own (dicek controller)
    Route::post('coach-sessions/{session}/complete', [CoachSessionController::class, 'complete'])->name('coach-sessions.complete'); // manage | complete-own
    Route::middleware('can:coach-session.manage')->group(function () {
        Route::get('coach-sessions/quote', [CoachSessionController::class, 'quote'])->name('coach-sessions.quote');
        Route::post('coach-sessions', [CoachSessionController::class, 'store'])->name('coach-sessions.store');
        Route::put('coach-sessions/{session}', [CoachSessionController::class, 'update'])->name('coach-sessions.update');
        Route::delete('coach-sessions/{session}', [CoachSessionController::class, 'destroy'])->name('coach-sessions.destroy');
    });

    // M5 — Event & Turnamen
    Route::get('events', [ClubEventController::class, 'index'])->middleware('can:event.view')->name('events.index');
    Route::middleware('can:event.manage')->group(function () {
        Route::post('events', [ClubEventController::class, 'store'])->name('events.store');
        Route::put('events/{event}', [ClubEventController::class, 'update'])->name('events.update');
        Route::delete('events/{event}', [ClubEventController::class, 'destroy'])->name('events.destroy');
    });
    Route::post('events/{event}/post-finance', [ClubEventController::class, 'post'])->middleware('can:event.post-finance')->name('events.post-finance');
    Route::post('events/{event}/finance-entries', [ClubEventController::class, 'recordFinance'])->middleware('can:event.post-finance')->name('events.record-finance');
    Route::post('events/{event}/reconcile-finance', [ClubEventController::class, 'reconcileFinance'])->middleware('can:event.post-finance')->name('events.reconcile-finance');

    // M6 — Promo & Partner
    // Kompetitor padel (BR-127).
    Route::get('competitors', [CompetitorController::class, 'index'])->middleware('can:competitor.view')->name('competitors.index');
    Route::middleware('can:competitor.manage')->group(function () {
        Route::post('competitors', [CompetitorController::class, 'store'])->name('competitors.store');
        Route::put('competitors/{competitor}', [CompetitorController::class, 'update'])->name('competitors.update');
        Route::delete('competitors/{competitor}', [CompetitorController::class, 'destroy'])->name('competitors.destroy');
    });

    Route::get('partnerships', [PartnershipController::class, 'index'])->middleware('can:partnership.view')->name('partnerships.index');
    Route::middleware('can:partnership.manage')->group(function () {
        Route::post('partnerships', [PartnershipController::class, 'store'])->name('partnerships.store');
        Route::put('partnerships/{partnership}', [PartnershipController::class, 'update'])->name('partnerships.update');
        Route::delete('partnerships/{partnership}', [PartnershipController::class, 'destroy'])->name('partnerships.destroy');
    });
    Route::post('partnerships/{partnership}/post-finance', [PartnershipController::class, 'post'])->middleware('can:partnership.post-finance')->name('partnerships.post-finance');

    // M7 — Member
    Route::get('members/customer-search', CustomerSearchController::class)->middleware('can:member.manage')->name('members.customer-search');
    Route::get('members', [MemberController::class, 'index'])->middleware('can:member.view')->name('members.index');
    Route::get('members/export', [MemberController::class, 'export'])->middleware(['verified', 'can:member.view', 'can:report.export'])->name('members.export');
    Route::middleware('can:member.manage')->group(function () {
        Route::post('members', [MemberController::class, 'store'])->name('members.store');
        Route::put('members/{member}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
    });
    Route::post('members/{member}/renew', [MemberController::class, 'renew'])->middleware('can:member.renew')->name('members.renew');

    // M8 — Keuangan (izin dicek TransactionPolicy). {kind}: income | expenses
    Route::prefix('finance/{kind}')->whereIn('kind', ['income', 'expenses'])->name('finance.')->group(function () {
        Route::get('/', [TransactionController::class, 'index'])->name('index');
        Route::post('/', [TransactionController::class, 'store'])->name('store');
        Route::put('{transaction}', [TransactionController::class, 'update'])->name('update');
        Route::delete('{transaction}', [TransactionController::class, 'destroy'])->name('destroy');
    });

    // M9 — Karyawan & Payroll
    // Akun login karyawan (BR-128): attendance.manage atau user.manage, dicek controller.
    Route::put('employees/{employee}/account', [EmployeeAccountController::class, 'link'])->name('employees.account.link');
    Route::post('employees/{employee}/account', [EmployeeAccountController::class, 'create'])->name('employees.account.create');
    Route::delete('employees/{employee}/account', [EmployeeAccountController::class, 'unlink'])->name('employees.account.unlink');
    Route::get('employees', [EmployeeController::class, 'index'])->middleware('can:employee.view')->name('employees.index');
    Route::middleware('can:employee.manage')->group(function () {
        Route::post('employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::put('employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
    });
    Route::post('payroll', [PayrollController::class, 'store'])->middleware('can:payroll.run')->name('payroll.store');

    // HRIS H1 — Absensi (docs/25). Lihat: attendance.view | attendance.manage (dicek controller).
    Route::get('attendance', [AttendanceAdminController::class, 'index'])->name('attendance.index');
    Route::get('attendance/employees/{employee}/face-photo', [AttendanceAdminController::class, 'facePhoto'])->name('attendance.faces.photo');
    Route::get('attendance/punches/{punch}/photo', [AttendanceReviewController::class, 'photo'])->name('attendance.punches.photo');
    Route::middleware('can:attendance.manage')->prefix('attendance')->name('attendance.')->group(function () {
        Route::put('settings', [AttendanceAdminController::class, 'updateSettings'])->name('settings.update');
        Route::delete('employees/{employee}/face', [AttendanceAdminController::class, 'resetFace'])->name('faces.reset');
        Route::post('punches/{punch}/decision', [AttendanceReviewController::class, 'decide'])->name('punches.decide');
        Route::post('punches/manual', [AttendanceReviewController::class, 'manual'])->name('punches.manual');
        Route::post('photos/purge', [AttendanceReviewController::class, 'purge'])->name('photos.purge');
        Route::post('shifts', [AttendanceShiftController::class, 'store'])->name('shifts.store');
        Route::put('shifts/{shift}', [AttendanceShiftController::class, 'update'])->name('shifts.update');
        Route::delete('shifts/{shift}', [AttendanceShiftController::class, 'destroy'])->name('shifts.destroy');
        Route::put('schedule', [AttendanceShiftController::class, 'saveWeek'])->name('schedule.save');
        Route::post('schedule/copy-previous', [AttendanceShiftController::class, 'copyWeek'])->name('schedule.copy');
    });

    // M11 — Pengaturan klub
    Route::get('club-settings', [ClubSettingsController::class, 'show'])->name('club-settings.show');

    Route::middleware('can:settings.operational')->prefix('club-settings')->name('club-settings.')->group(function () {
        Route::put('operational', [ClubSettingsController::class, 'updateOperational'])->name('operational');
        Route::put('price-slots', [ClubSettingsController::class, 'updatePriceSlots'])->name('price-slots');
        Route::put('trial-message', [TrialFollowUpController::class, 'updateTemplate'])->name('trial-message');

        Route::post('courts', [ClubMasterDataController::class, 'storeCourt'])->name('courts.store');
        Route::put('courts/{court}', [ClubMasterDataController::class, 'updateCourt'])->name('courts.update');
        Route::delete('courts/{court}', [ClubMasterDataController::class, 'destroyCourt'])->name('courts.destroy');

        Route::post('court-blocks', [CourtBlockController::class, 'store'])->name('court-blocks.store');
        Route::delete('court-blocks/{block}', [CourtBlockController::class, 'destroy'])->name('court-blocks.destroy');

        Route::post('holidays', [ClubMasterDataController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('holidays/{holiday}', [ClubMasterDataController::class, 'destroyHoliday'])->name('holidays.destroy');

        Route::post('categories', [ClubMasterDataController::class, 'storeCategory'])->name('categories.store');
        Route::put('categories/{category}', [ClubMasterDataController::class, 'updateCategory'])->name('categories.update');
        Route::delete('categories/{category}', [ClubMasterDataController::class, 'destroyCategory'])->name('categories.destroy');
    });

    Route::put('club-settings/investment', [ClubSettingsController::class, 'updateInvestment'])
        ->middleware('can:settings.investment')
        ->name('club-settings.investment');

    // M12 — Kelola User & M12b — Peran & Izin
    Route::middleware('can:user.manage')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('default-password', [UserController::class, 'updateDefaultPassword'])->name('default-password');
        Route::put('{user}', [UserController::class, 'update'])->name('update');
        Route::post('{user}/toggle-active', [UserController::class, 'toggleActive'])->name('toggle-active');
        Route::post('{user}/reset-password', [UserController::class, 'resetPassword'])->name('reset-password');
        Route::delete('{user}', [UserController::class, 'destroy'])->name('destroy');
    });
    Route::middleware('can:role.manage')->prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RoleController::class, 'index'])->name('index');
        Route::post('/', [RoleController::class, 'store'])->name('store');
        Route::put('{role}', [RoleController::class, 'update'])->name('update');
        Route::post('{role}/reset', [RoleController::class, 'reset'])->name('reset');
        Route::delete('{role}', [RoleController::class, 'destroy'])->name('destroy');
    });

    Route::get('activity-log', [ActivityLogController::class, 'index'])
        ->middleware('can:activity-log.view')
        ->name('activity-log.index');
});

require __DIR__.'/settings.php';

Route::middleware(['auth', 'verified'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('read-all', [NotificationController::class, 'readAll'])->name('read-all');
    Route::post('{notification}/read', [NotificationController::class, 'read'])->whereUuid('notification')->name('read');
});

Route::middleware(['auth', 'verified', 'can:report.view'])->group(function () {
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
});
Route::middleware(['auth', 'verified', 'can:report.export'])->group(function () {
    Route::get('reports/excel', [ReportController::class, 'excel'])->name('reports.excel');
    Route::get('reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('reports/{report}/download', [ReportController::class, 'download'])->name('reports.download');
});
