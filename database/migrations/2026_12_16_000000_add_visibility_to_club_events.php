<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Event internal dan private klien (BR-139). Event lama tetap umum. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('club_events', function (Blueprint $table): void {
            $table->string('visibility', 20)->default('public')->index();
            $table->string('client_name', 150)->nullable();
            $table->string('client_phone', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('club_events', function (Blueprint $table): void {
            $table->dropIndex(['visibility']);
            $table->dropColumn(['visibility', 'client_name', 'client_phone']);
        });
    }
};
