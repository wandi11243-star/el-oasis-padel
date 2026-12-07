<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Coach membership kompetitor menjadi daftar {name, price_per_session} (integer Rupiah, boleh kosong).
 * Isian teks lama dipecah per koma/baris menjadi coach tanpa harga.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitors', function (Blueprint $table): void {
            $table->json('membership_coach_list')->nullable()->after('membership_coaches');
        });

        foreach (DB::table('competitors')->whereNotNull('membership_coaches')->get(['id', 'membership_coaches']) as $row) {
            $names = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', (string) $row->membership_coaches) ?: [])));
            $list = array_map(fn (string $name): array => ['name' => mb_substr($name, 0, 100), 'price_per_session' => null], $names);
            DB::table('competitors')->where('id', $row->id)->update(['membership_coach_list' => $list === [] ? null : json_encode($list)]);
        }

        Schema::table('competitors', function (Blueprint $table): void {
            $table->dropColumn('membership_coaches');
        });
        Schema::table('competitors', function (Blueprint $table): void {
            $table->renameColumn('membership_coach_list', 'membership_coaches');
        });
    }

    public function down(): void
    {
        Schema::table('competitors', function (Blueprint $table): void {
            $table->string('membership_coach_text', 500)->nullable();
        });
        foreach (DB::table('competitors')->whereNotNull('membership_coaches')->get(['id', 'membership_coaches']) as $row) {
            $names = array_column(json_decode((string) $row->membership_coaches, true) ?: [], 'name');
            DB::table('competitors')->where('id', $row->id)->update(['membership_coach_text' => mb_substr(implode(', ', $names), 0, 500) ?: null]);
        }
        Schema::table('competitors', function (Blueprint $table): void {
            $table->dropColumn('membership_coaches');
        });
        Schema::table('competitors', function (Blueprint $table): void {
            $table->renameColumn('membership_coach_text', 'membership_coaches');
        });
    }
};
