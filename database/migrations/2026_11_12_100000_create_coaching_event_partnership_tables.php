<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2: Coach & sesi (M4), Event (M5), Partnership (M6) — docs/03.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coaches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('specialization')->nullable();
            $table->string('level', 20);
            $table->string('phone', 20)->nullable();
            $table->unsignedBigInteger('rate_per_hour');
            $table->unsignedBigInteger('fee_per_hour');
            $table->string('available_days')->nullable();
            $table->string('available_hours')->nullable();
            $table->text('bio')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('coach_sessions', function (Blueprint $table): void {
            $table->id();
            $table->date('date')->index();
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedSmallInteger('duration_minutes');
            $table->foreignId('coach_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->foreignId('court_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->unsignedBigInteger('rate_snapshot');
            $table->unsignedBigInteger('fee_snapshot');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['coach_id', 'date']);
        });

        Schema::create('club_events', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('type', 30);
            $table->date('start_date')->index();
            $table->date('end_date');
            $table->unsignedInteger('target_participants')->default(0);
            $table->unsignedBigInteger('registration_fee')->default(0);
            $table->unsignedInteger('registered_count')->default(0);
            $table->unsignedBigInteger('budget')->default(0);
            $table->unsignedBigInteger('actual_cost')->default(0);
            $table->string('sponsor')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 30);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('partnerships', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('type', 30);
            $table->string('partner_name')->nullable();
            $table->date('start_date')->index();
            $table->date('end_date')->nullable();
            $table->unsignedBigInteger('contract_value')->default(0);
            $table->unsignedBigInteger('cost')->default(0);
            $table->text('description')->nullable();
            $table->string('status', 20);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partnerships');
        Schema::dropIfExists('club_events');
        Schema::dropIfExists('coach_sessions');
        Schema::dropIfExists('coaches');
    }
};
