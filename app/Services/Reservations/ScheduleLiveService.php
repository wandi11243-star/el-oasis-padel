<?php

declare(strict_types=1);

namespace App\Services\Reservations;

use App\Enums\ReservationStatus;
use App\Models\Customer;
use App\Models\Reservation;
use Carbon\CarbonImmutable;

final class ScheduleLiveService
{
    /** @param iterable<Reservation> $reservations
     * @return array<string, mixed>
     */
    public function snapshot(iterable $reservations, CarbonImmutable $date, bool $canFollowUp): array
    {
        $now = CarbonImmutable::now('Asia/Jakarta');
        $day = CarbonImmutable::parse($date->toDateString(), 'Asia/Jakarta')->startOfDay();
        $bookings = [];
        foreach ($reservations as $reservation) {
            if ($reservation->status !== ReservationStatus::Cancelled && ! $reservation->trashed()) {
                $bookings[$reservation->id] = $this->timing($reservation, $canFollowUp);
            }
        }

        return ['server_now' => $now->getTimestampMs(), 'day_start' => $day->getTimestampMs(),
            'day_end' => $day->addDay()->getTimestampMs(), 'bookings' => $bookings];
    }

    /** @return array<string, mixed> */
    private function timing(Reservation $reservation, bool $canFollowUp): array
    {
        $start = CarbonImmutable::parse($reservation->date->toDateString(), 'Asia/Jakarta')->startOfDay()->addHours($reservation->start_hour);
        $end = $start->addHours($reservation->duration_hours);
        $soon = $start->subMinutes(15)->getTimestampMs();
        $ending = $end->subMinutes(15)->getTimestampMs();
        $startMs = $start->getTimestampMs();
        $endMs = $end->getTimestampMs();
        $phone = Customer::normalizePhone($reservation->customer?->phone);
        $number = $phone !== null && preg_match('/^08[0-9]{8,11}$/D', $phone) ? '62'.substr($phone, 1) : null;
        $detail = "Halo {$reservation->customer_name}, reservasi {$reservation->code} di El Oasis Padel, {$reservation->court->name}, ".$start->format('d/m/Y').', pukul '.$start->format('H:i').'–'.$end->format('H:i').' WIB.';
        $startMessage = $detail.' Kami mengingatkan jadwal bermain Anda. Mohon konfirmasi kedatangannya. Terima kasih.';
        $endMessage = $detail.' Kami mengingatkan waktu bermain Anda akan berakhir pukul '.$end->format('H:i').' WIB. Terima kasih.';
        $contact = static fn (string $message): ?array => ! $canFollowUp ? null : [
            'url' => $number === null ? null : 'https://wa.me/'.$number.'?text='.rawurlencode($message),
            'hint' => $number === null ? 'Nomor WhatsApp pelanggan belum tersedia atau tidak valid.' : null,
        ];

        return ['starts_at' => $startMs, 'ends_at' => $endMs, 'phases' => [
            ['key' => 'scheduled', 'label' => 'Terjadwal', 'from' => null, 'until' => $soon, 'countdown_to' => $startMs, 'countdown_label' => 'Mulai dalam', 'contact' => $contact($startMessage)],
            ['key' => 'starting_soon', 'label' => 'Segera mulai', 'from' => $soon, 'until' => $startMs, 'countdown_to' => $startMs, 'countdown_label' => 'Mulai dalam', 'contact' => $contact($startMessage)],
            ['key' => 'ongoing', 'label' => 'Berlangsung', 'from' => $startMs, 'until' => $ending, 'countdown_to' => $endMs, 'countdown_label' => 'Sisa waktu', 'contact' => $contact($endMessage)],
            ['key' => 'ending_soon', 'label' => 'Segera selesai', 'from' => $ending, 'until' => $endMs, 'countdown_to' => $endMs, 'countdown_label' => 'Sisa waktu', 'contact' => $contact($endMessage)],
            ['key' => 'finished', 'label' => 'Selesai', 'from' => $endMs, 'until' => null, 'countdown_to' => null, 'countdown_label' => null, 'contact' => null],
        ]];
    }
}
