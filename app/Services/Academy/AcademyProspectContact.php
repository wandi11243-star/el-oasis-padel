<?php

declare(strict_types=1);

namespace App\Services\Academy;

use App\Models\AcademyPackage;
use App\Models\AcademyRequest;
use App\Models\Customer;
use App\Models\User;

final class AcademyProspectContact
{
    /** @return array{url: string|null, hint: string|null}|null */
    public function for(User $by, AcademyRequest $request, ?AcademyPackage $package): ?array
    {
        if (! $by->can('academy.manage') || $request->type !== 'prospect' || $request->status !== 'pending') {
            return null;
        }

        $phone = Customer::normalizePhone($request->phone);
        if ($phone === null || ! preg_match('/^08[0-9]{8,11}$/D', $phone)) {
            return ['url' => null, 'hint' => 'Nomor WhatsApp calon murid belum tersedia atau tidak valid.'];
        }

        $name = trim($request->name ?? '') ?: 'Kak';
        $message = "Halo {$name}, kami dari El Oasis Academy. Terima kasih sudah mengajukan minat melalui website kami.";
        if ($package !== null && $package->is_active) {
            $message .= "\n\nKami ingin menindaklanjuti minat Anda pada paket {$package->name}.";
            if ($package->price !== null) {
                $message .= "\nBiaya paket: Rp ".number_format($package->price, 0, ',', '.').'.';
            }
            if ($package->sessions > 0) {
                $message .= "\nJumlah sesi: {$package->sessions}.";
            }
        } else {
            $message .= "\n\nKami ingin membantu memilih program dan paket latihan yang sesuai untuk Anda.";
        }
        $message .= "\n\nApakah kami boleh membantu menjelaskan pilihan latihan dan mengatur jadwal penilaian awal? Silakan beri tahu waktu yang nyaman untuk dihubungi. Terima kasih.";

        return ['url' => 'https://wa.me/62'.substr($phone, 1).'?text='.rawurlencode($message), 'hint' => null];
    }
}
