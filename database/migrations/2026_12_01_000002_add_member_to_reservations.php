<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Booking yang memakai jatah main gratis membership (BR-125).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->foreignId('member_id')->nullable()->after('community_id')->constrained('members')->nullOnDelete();
            $table->index(['member_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropIndex(['member_id', 'date']);
            $table->dropConstrainedForeignId('member_id');
        });
    }
};
