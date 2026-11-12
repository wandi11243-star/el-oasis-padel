<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Models\User;

final class ReportScope
{
    /** @return list<string> */
    public function sheets(User $user): array
    {
        $sheets = ['Reservasi', 'Sesi Coach', 'Event', 'Promo & Partner'];
        if ($user->can('member.view')) {
            $sheets[] = 'Member';
        }
        array_push($sheets, 'Pendapatan', 'Pengeluaran');
        if ($user->can('employee.view')) {
            $sheets[] = 'Karyawan';
        }
        $sheets[] = 'Ringkasan Bulanan';

        return $sheets;
    }
}
