<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membership paket jam dibayar di muka dan promo otomatis (BR-141, BR-142).
 * Iuran bulanan member diganti harga paket per periode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_periods', function (Blueprint $table): void {
            $table->unsignedSmallInteger('hours')->default(0)->after('amount');
            $table->unsignedTinyInteger('discount_percent')->default(0)->after('hours');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->foreignId('membership_period_id')->nullable()->after('member_id')
                ->constrained('membership_periods')->nullOnDelete();
            $table->unsignedInteger('promo_amount')->default(0)->after('racket_amount');
        });

        Schema::table('members', function (Blueprint $table): void {
            $table->dropColumn('monthly_fee');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table): void {
            $table->unsignedInteger('monthly_fee')->default(0)->after('customer_id');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('membership_period_id');
            $table->dropColumn('promo_amount');
        });

        Schema::table('membership_periods', function (Blueprint $table): void {
            $table->dropColumn(['hours', 'discount_percent']);
        });
    }
};
