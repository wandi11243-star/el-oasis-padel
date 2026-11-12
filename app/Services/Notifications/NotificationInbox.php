<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Enums\ReservationStatus;
use App\Models\Member;
use App\Models\ReportExport;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\MemberExpiring;
use App\Notifications\ReportReady;
use App\Notifications\ReservationUnpaid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;

final class NotificationInbox
{
    public function __construct(private readonly ReminderAudience $audience) {}

    /** @return Builder<DatabaseNotification> */
    public function relevant(User $user): Builder
    {
        $query = DatabaseNotification::query()->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', $user->id);
        if (! $user->is_active) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($user): void {
            $query->whereRaw('1 = 0');
            if ($this->audience->member($user)) {
                $query->orWhere(fn (Builder $q) => $q->where('type', MemberExpiring::class)->whereIn('data->member_id', Member::query()->select('id')->whereColumn('end_date', 'notifications.data->date')));
            }
            if ($this->audience->reservation($user)) {
                $query->orWhere(fn (Builder $q) => $q->where('type', ReservationUnpaid::class)->whereIn('data->reservation_id', Reservation::query()->select('id')->whereColumn('date', 'notifications.data->date')->where('status', '!=', ReservationStatus::Cancelled)->whereColumn('paid_amount', '<', 'total_amount')));
            }
            if ($user->can('report.export')) {
                $query->orWhere(fn (Builder $q) => $q->where('type', ReportReady::class)->whereIn('data->report_id', ReportExport::query()->select('id')->where('user_id', $user->id)->where('status', 'ready')->whereNotNull('path'))
                    ->whereNotExists(function (\Illuminate\Database\Query\Builder $sub) use ($user): void {
                        $forbidden = [];
                        if (! $user->can('member.view')) {
                            $forbidden[] = 'Member';
                        }
                        if (! $user->can('employee.view')) {
                            $forbidden[] = 'Karyawan';
                        }
                        $sub->selectRaw('1')->from('report_exports')->whereColumn('report_exports.id', 'notifications.data->report_id')->where(function ($filter) use ($forbidden): void {
                            $filter->whereRaw('1 = 0');
                            foreach ($forbidden as $sheet) {
                                $filter->orWhereJsonContains('sheets', $sheet);
                            }
                        });
                    }));
            }
        });
    }

    /** @return array{unread_count:int,items:list<array{id:string,message:string,url:string,read:bool,created_at:string|null}>} */
    public function summary(User $user): array
    {
        $query = $this->relevant($user);

        return ['unread_count' => (clone $query)->whereNull('read_at')->count(), 'items' => array_values($query->latest()->orderByDesc('id')->limit(20)->get()->map(fn (DatabaseNotification $notification) => $this->item($notification))->all())];
    }

    /** @return array{id:string,message:string,url:string,read:bool,created_at:string|null} */
    private function item(DatabaseNotification $notification): array
    {
        $data = $notification->data;
        if ($notification->type === MemberExpiring::class) {
            $member = Member::query()->with('customer')->findOrFail((int) $data['member_id']);
            $message = 'Masa aktif member '.$member->customer->name.' berakhir '.$member->end_date->format('d/m/Y').'.';
            $url = route('members.index');
        } elseif ($notification->type === ReservationUnpaid::class) {
            $reservation = Reservation::query()->findOrFail((int) $data['reservation_id']);
            $message = 'Reservasi '.$reservation->code.' atas nama '.$reservation->customer_name.' pada '.$reservation->date->format('d/m/Y').' belum lunas.';
            $url = route('reservations.index', ['mode' => 'date', 'date' => $reservation->date->toDateString(), 'q' => $reservation->code]);
        } else {
            $report = ReportExport::query()->findOrFail((int) $data['report_id']);
            $message = 'Laporan Excel '.$report->from->format('d/m/Y').'–'.$report->to->format('d/m/Y').' siap diunduh.';
            $url = route('reports.download', $report);
        }

        return ['id' => $notification->id, 'message' => $message, 'url' => $url, 'read' => $notification->read_at !== null, 'created_at' => $notification->created_at?->toIso8601String()];
    }
}
