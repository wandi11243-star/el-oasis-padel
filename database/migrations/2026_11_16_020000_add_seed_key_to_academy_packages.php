<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academy_packages', function (Blueprint $table): void {
            $table->string('seed_key', 50)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('academy_packages', function (Blueprint $table): void {
            $table->dropUnique(['seed_key']);
            $table->dropColumn('seed_key');
        });
    }
};
