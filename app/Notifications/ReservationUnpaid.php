<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Notifications\Notification;

final class ReservationUnpaid extends Notification
{
    public function __construct(private readonly int $sourceId, private readonly string $date) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{reservation_id:int,date:string} */
    public function toArray(object $notifiable): array
    {
        return ['reservation_id' => $this->sourceId, 'date' => $this->date];
    }
}
