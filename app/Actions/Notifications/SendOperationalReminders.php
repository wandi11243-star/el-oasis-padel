<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Enums\ReservationStatus;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\MemberExpiring;
use App\Notifications\ReservationUnpaid;
use App\Services\Notifications\ReminderAudience;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

final class SendOperationalReminders
{
    public function __construct(private readonly ReminderAudience $audience) {}

    /** @return array{member:int,reservation:int,duplicate:int} */
    public function handle(CarbonImmutable $date): array
    {
        $counts = ['member' => 0, 'reservation' => 0, 'duplicate' => 0];
        User::query()->where('is_active', true)->chunkById(100, function ($users) use ($date, &$counts): void {
            foreach ($users as $user) {
                if ($this->audience->member($user)) {
                    foreach (Member::query()->whereDate('end_date', $date->addDays(3)->toDateString())->cursor() as $member) {
                        $sent = $this->send($user, new MemberExpiring($member->id, $member->end_date->toDateString()), 'member:'.$member->id.':'.$member->end_date->toDateString());
                        $counts[$sent ? 'member' : 'duplicate']++;
                    }
                }
                if ($this->audience->reservation($user)) {
                    foreach (Reservation::query()->whereDate('date', $date->toDateString())->where('status', '!=', ReservationStatus::Cancelled)->whereColumn('paid_amount', '<', 'total_amount')->cursor() as $reservation) {
                        $sent = $this->send($user, new ReservationUnpaid($reservation->id, $reservation->date->toDateString()), 'reservation:'.$reservation->id.':'.$reservation->date->toDateString());
                        $counts[$sent ? 'reservation' : 'duplicate']++;
                    }
                }
            }
        });
        if ($counts['member'] + $counts['reservation'] > 0) {
            activity('notification')->event('reminders_sent')->withProperties(['date' => $date->toDateString(), ...$counts])->log('Membuat pengingat operasional');
        }

        return $counts;
    }

    private function send(User $user, Notification $notification, string $cycle): bool
    {
        $notification->id = Uuid::uuid5(Uuid::NAMESPACE_URL, 'el-oasis:'.$user->id.':'.$cycle)->toString();
        try {
            DB::transaction(fn () => $user->notifyNow($notification));
        } catch (UniqueConstraintViolationException $e) {
            if ($user->notifications()->whereKey($notification->id)->exists()) {
                return false;
            }
            throw $e;
        }

        return true;
    }
}
