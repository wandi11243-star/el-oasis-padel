<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('community_plays', function (Blueprint $table): void {
            $table->foreignId('court_id')->nullable()->constrained()->nullOnDelete();
            $table->string('booker_phone', 30)->nullable();
        });
        Schema::table('reservations', function (Blueprint $table): void {
            $table->foreignId('community_id')->nullable()->constrained()->nullOnDelete();
            $table->index(['community_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::table('community_plays', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('court_id');
            $table->dropColumn('booker_phone');
        });
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropForeign(['community_id']);
            $table->dropIndex(['community_id', 'date']);
            $table->dropColumn('community_id');
        });
    }
};
