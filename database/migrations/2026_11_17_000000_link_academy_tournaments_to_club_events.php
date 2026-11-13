<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('club_events', function (Blueprint $table): void {
            $table->unsignedBigInteger('registration_fee')->nullable()->default(0)->change();
        });
        Schema::table('academy_tournaments', function (Blueprint $table): void {
            $table->foreignId('club_event_id')->nullable()->unique()->constrained('club_events')->restrictOnDelete();
        });
        DB::transaction(function (): void {
            foreach (DB::table('academy_tournaments')->orderBy('id')->get() as $tournament) {
                $registrations = json_decode((string) $tournament->registrations, true, 512, JSON_THROW_ON_ERROR);
                $status = match ($tournament->status) {
                    'running' => 'ongoing', 'completed' => 'completed', 'cancelled' => 'cancelled', default => 'registration_open',
                };
                $id = DB::table('club_events')->insertGetId([
                    'name' => $tournament->name, 'type' => 'tournament', 'start_date' => $tournament->date, 'end_date' => $tournament->date,
                    'target_participants' => 0, 'registered_count' => count($registrations), 'registration_fee' => $tournament->fee,
                    'budget' => 0, 'actual_cost' => 0, 'description' => $tournament->description, 'status' => $status,
                    'created_at' => $tournament->created_at, 'updated_at' => $tournament->updated_at,
                ]);
                DB::table('academy_tournaments')->where('id', $tournament->id)->update(['club_event_id' => $id]);
                activity('event')->event('academy-linked')->withProperties(['club_event_id' => $id, 'academy_tournament_id' => $tournament->id])
                    ->log('Menghubungkan turnamen Academy ke data event bersama.');
            }
        });
    }

    public function down(): void
    {
        // Preserve event records and ledger history when removing the link.
        Schema::table('academy_tournaments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('club_event_id');
        });
        DB::table('club_events')->whereNull('registration_fee')->update(['registration_fee' => 0]);
        Schema::table('club_events', function (Blueprint $table): void {
            $table->unsignedBigInteger('registration_fee')->nullable(false)->default(0)->change();
        });
    }
};
