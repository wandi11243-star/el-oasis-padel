<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coaches', function (Blueprint $table): void {
            $table->unsignedBigInteger('rate_per_participant_session')->nullable();
        });
        Schema::table('coach_sessions', function (Blueprint $table): void {
            $table->boolean('booking_managed')->default(false);
            $table->unsignedSmallInteger('participant_count')->default(1);
            $table->unsignedBigInteger('participant_rate_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('coach_sessions', fn (Blueprint $table) => $table->dropColumn(['booking_managed', 'participant_count', 'participant_rate_snapshot']));
        Schema::table('coaches', fn (Blueprint $table) => $table->dropColumn('rate_per_participant_session'));
    }
};
