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
        Schema::table('club_events', function (Blueprint $t): void {
            $t->json('court_ids')->nullable();
            $t->unsignedTinyInteger('start_hour')->nullable();
            $t->unsignedTinyInteger('end_hour')->nullable();
            $t->string('audience', 20)->default('general')->index();
        });
        DB::table('club_events')->whereIn('id', DB::table('academy_tournaments')->whereNotNull('club_event_id')->select('club_event_id'))->update(['audience' => 'academy']);
        Schema::table('court_blocks', fn (Blueprint $t) => $t->foreignId('club_event_id')->nullable()->constrained('club_events')->restrictOnDelete());
        Schema::create('event_finance_entries', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('club_event_id')->constrained('club_events')->restrictOnDelete();
            $t->string('type', 20);
            $t->date('date');
            $t->unsignedBigInteger('amount');
            $t->string('description', 255);
            $t->string('method', 20);
            $t->uuid('token')->unique();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_finance_entries');
        Schema::table('court_blocks', fn (Blueprint $t) => $t->dropConstrainedForeignId('club_event_id'));
        Schema::table('club_events', fn (Blueprint $t) => $t->dropColumn(['court_ids', 'start_hour', 'end_hour', 'audience']));
    }
};
