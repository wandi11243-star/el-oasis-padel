<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Booking trial pemain baru dan catatan follow-up WhatsApp-nya (BR-140).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->boolean('is_trial')->default(false)->after('member_id')->index();
            $table->timestamp('trial_followed_up_at')->nullable()->after('is_trial');
            $table->foreignId('trial_followed_up_by')->nullable()->after('trial_followed_up_at')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('trial_followed_up_by');
            $table->dropColumn(['is_trial', 'trial_followed_up_at']);
        });
    }
};
