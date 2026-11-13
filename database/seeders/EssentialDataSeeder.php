<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Data wajib di SEMUA environment, termasuk test & production (idempoten):
 * peran & izin, kategori transaksi, lapangan & slot tarif awal.
 */
class EssentialDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            ClubDefaultsSeeder::class,
            AcademyDefaultsSeeder::class,
        ]);
    }
}
