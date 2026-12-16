<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Daftar enum yang dikirim ke frontend lewat shared prop `enums`
 * (lihat HandleInertiaRequests). Frontend memakai `useEnums()` untuk
 * opsi select & label/warna badge, jadi label tidak diduplikasi di TS.
 */
final class EnumRegistry
{
    /**
     * @var array<string, class-string>
     */
    public const array ENUMS = [
        'reservationStatus' => ReservationStatus::class,
        'bookingSource' => BookingSource::class,
        'attendance' => Attendance::class,
        'paymentMethod' => PaymentMethod::class,
        'paymentKind' => PaymentKind::class,
        'paymentState' => PaymentState::class,
        'revenueRecognition' => RevenueRecognition::class,
        'coachLevel' => CoachLevel::class,
        'coachSessionStatus' => CoachSessionStatus::class,
        'eventType' => EventType::class,
        'eventStatus' => EventStatus::class,
        'eventVisibility' => EventVisibility::class,
        'partnershipType' => PartnershipType::class,
        'partnershipStatus' => PartnershipStatus::class,
        'transactionType' => TransactionType::class,
    ];

    /**
     * @return array<string, list<array{value: string, label: string, color: string}>>
     */
    public static function all(): array
    {
        $out = [];

        foreach (self::ENUMS as $key => $enum) {
            /** @var list<array{value: string, label: string, color: string}> $options */
            $options = $enum::options();
            $out[$key] = $options;
        }

        return $out;
    }
}
