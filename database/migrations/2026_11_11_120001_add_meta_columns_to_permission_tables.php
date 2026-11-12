<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Metadata untuk halaman Peran & Izin (docs/03 §Peran & izin, ADR-014).
 */
return new class extends Migration
{
    public function up(): void
    {
        /** @var array{roles: string, permissions: string} $tables */
        $tables = config('permission.table_names');

        Schema::table($tables['roles'], function (Blueprint $table): void {
            $table->string('label')->nullable()->after('name');
            $table->string('description')->nullable()->after('label');
            $table->boolean('is_system')->default(false)->after('description');
        });

        Schema::table($tables['permissions'], function (Blueprint $table): void {
            $table->string('group')->nullable()->after('name');
            $table->string('label')->nullable()->after('group');
        });
    }

    public function down(): void
    {
        /** @var array{roles: string, permissions: string} $tables */
        $tables = config('permission.table_names');

        Schema::table($tables['roles'], function (Blueprint $table): void {
            $table->dropColumn(['label', 'description', 'is_system']);
        });

        Schema::table($tables['permissions'], function (Blueprint $table): void {
            $table->dropColumn(['group', 'label']);
        });
    }
};
