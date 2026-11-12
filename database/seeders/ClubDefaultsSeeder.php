<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\TransactionType;
use App\Models\Court;
use App\Models\PriceSlot;
use App\Models\TransactionCategory;
use Illuminate\Database\Seeder;

/**
 * Data awal klub dari prototype (docs/00 §Profil klub, docs/03 §transaction_categories).
 * Idempoten & aman di production: kategori disinkronkan per slug; lapangan &
 * slot tarif hanya dibuat bila tabelnya masih kosong (tidak menimpa data Owner).
 */
class ClubDefaultsSeeder extends Seeder
{
    /**
     * slug => [nama, tipe, sistem?]
     *
     * @var array<string, array{0: string, 1: TransactionType, 2: bool}>
     */
    public const array CATEGORIES = [
        TransactionCategory::COURT_RENTAL => ['Sewa Lapangan', TransactionType::Income, true],
        TransactionCategory::RACKET_RENTAL => ['Sewa Raket', TransactionType::Income, true],
        TransactionCategory::FNB => ['F&B / Kiosk', TransactionType::Income, false],
        TransactionCategory::PRO_SHOP => ['Pro Shop', TransactionType::Income, false],
        TransactionCategory::COACH_BOOKING => ['Coach Booking', TransactionType::Income, true],
        TransactionCategory::EVENT_REGISTRATION => ['Event Bulanan', TransactionType::Income, true],
        TransactionCategory::MEMBERSHIP => ['Membership', TransactionType::Income, true],
        TransactionCategory::SPONSORSHIP => ['Sponsorship / Partnership', TransactionType::Income, true],
        TransactionCategory::FORFEITED_DEPOSIT => ['DP Hangus', TransactionType::Income, true],
        'other_income' => ['Lainnya', TransactionType::Income, false],

        TransactionCategory::SALARY => ['Gaji Karyawan', TransactionType::Expense, true],
        'utilities' => ['Listrik & Air', TransactionType::Expense, false],
        'internet' => ['Internet', TransactionType::Expense, false],
        'maintenance' => ['Maintenance', TransactionType::Expense, false],
        TransactionCategory::MARKETING => ['Marketing', TransactionType::Expense, true],
        'land_rent' => ['Sewa Lahan', TransactionType::Expense, false],
        TransactionCategory::COACH_FEE => ['Fee Coach', TransactionType::Expense, true],
        'equipment' => ['Peralatan & Perlengkapan', TransactionType::Expense, false],
        TransactionCategory::EVENT_COST => ['Event (Biaya)', TransactionType::Expense, true],
        'other_expense' => ['Operasional Lain', TransactionType::Expense, false],
    ];

    /**
     * Slot tarif prototype: [nama, mulai, selesai, weekday, weekend].
     *
     * @var list<array{0: string, 1: int, 2: int, 3: int, 4: int}>
     */
    public const array PRICE_SLOTS = [
        ['Pagi', 6, 10, 150000, 200000],
        ['Siang', 10, 15, 120000, 150000],
        ['Sore', 15, 18, 180000, 250000],
        ['Malam', 18, 23, 250000, 300000],
    ];

    public function run(): void
    {
        $order = 0;

        foreach (self::CATEGORIES as $slug => [$name, $type, $isSystem]) {
            $category = TransactionCategory::query()->firstOrNew(['slug' => $slug]);
            $category->fill([
                // Nama kategori non-sistem bisa diubah Owner → jangan ditimpa.
                'name' => $category->exists && ! $isSystem ? $category->name : $name,
                'type' => $type,
                'is_system' => $isSystem,
                'sort_order' => $order++,
            ])->save();
        }

        if (Court::query()->doesntExist()) {
            foreach ([1, 2, 3] as $i) {
                Court::query()->create(['name' => "Lapangan {$i}", 'type' => 'indoor', 'sort_order' => $i]);
            }
        }

        if (PriceSlot::query()->doesntExist()) {
            foreach (self::PRICE_SLOTS as [$name, $start, $end, $weekday, $weekend]) {
                PriceSlot::query()->create([
                    'name' => $name,
                    'start_hour' => $start,
                    'end_hour' => $end,
                    'weekday_price' => $weekday,
                    'weekend_price' => $weekend,
                ]);
            }
        }
    }
}
