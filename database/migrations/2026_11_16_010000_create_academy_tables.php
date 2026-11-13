<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academy_settings', function (Blueprint $t): void {
            $t->id();
            $t->string('tagline');
            $t->string('address')->nullable();
            $t->string('instagram')->nullable();
            $t->string('whatsapp')->nullable();
            $t->unsignedSmallInteger('leave_cutoff_hours')->default(12);
            $t->json('policies');
            $t->json('rubric');
            $t->timestamps();
        });
        Schema::create('academy_programs', function (Blueprint $t): void {
            $t->id();
            $t->string('slug')->unique();
            $t->string('name', 150);
            $t->string('audience');
            $t->text('focus');
            $t->boolean('is_active')->default(true);
            $t->json('curriculum');
            $t->json('promotion');
            $t->timestamps();
        });
        Schema::create('academy_packages', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('program_id')->nullable()->constrained('academy_programs')->restrictOnDelete();
            $t->string('name', 150);
            $t->string('kind', 50);
            $t->unsignedSmallInteger('sessions');
            $t->unsignedSmallInteger('makeup_quota');
            $t->unsignedBigInteger('price')->nullable();
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('academy_students', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->foreignId('program_id')->constrained('academy_programs')->restrictOnDelete();
            $t->string('name', 150);
            $t->string('phone', 40);
            $t->string('side', 15)->default('both');
            $t->string('starting_level', 30);
            $t->date('joined_on');
            $t->boolean('is_active')->default(true);
            $t->boolean('video_consent')->default(false);
            $t->boolean('partner_opt_in')->default(false);
            $t->boolean('team_candidate')->default(false);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('academy_classes', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('program_id')->constrained('academy_programs')->restrictOnDelete();
            $t->foreignId('coach_user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('court_id')->constrained()->restrictOnDelete();
            $t->string('name', 150);
            $t->string('cycle', 100);
            $t->date('start_date');
            $t->json('days');
            $t->string('start_time', 5);
            $t->unsignedSmallInteger('duration_minutes')->default(90);
            $t->unsignedTinyInteger('weeks')->default(8);
            $t->unsignedTinyInteger('capacity')->default(4);
            $t->string('status', 20)->default('active');
            $t->timestamps();
        });
        Schema::create('academy_sessions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('class_id')->constrained('academy_classes')->restrictOnDelete();
            $t->foreignId('court_block_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('number');
            $t->unsignedTinyInteger('week');
            $t->date('date')->index();
            $t->string('start_time', 5);
            $t->string('theme');
            $t->string('mode', 20);
            $t->json('blocks');
            $t->string('status', 20)->default('scheduled');
            $t->text('summary')->nullable();
            $t->timestamps();
            $t->unique(['class_id', 'number']);
        });
        Schema::create('academy_enrollments', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('student_id')->constrained('academy_students')->restrictOnDelete();
            $t->foreignId('package_id')->constrained('academy_packages')->restrictOnDelete();
            $t->foreignId('class_id')->nullable()->constrained('academy_classes')->restrictOnDelete();
            $t->string('status', 20)->default('active');
            $t->date('start_date');
            $t->unsignedSmallInteger('session_quota');
            $t->unsignedSmallInteger('makeup_quota');
            $t->unsignedBigInteger('price_snapshot')->nullable();
            $t->unsignedBigInteger('paid_amount')->default(0);
            $t->date('paid_on')->nullable();
            $t->string('payment_method', 30)->nullable();
            $t->json('targets');
            $t->timestamps();
        });
        Schema::create('academy_attendances', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('session_id')->constrained('academy_sessions')->restrictOnDelete();
            $t->foreignId('enrollment_id')->constrained('academy_enrollments')->restrictOnDelete();
            $t->string('status', 20)->nullable();
            $t->boolean('is_makeup')->default(false);
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['session_id', 'enrollment_id']);
        });
        Schema::create('academy_assessments', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('student_id')->constrained('academy_students')->restrictOnDelete();
            $t->foreignId('class_id')->constrained('academy_classes')->restrictOnDelete();
            $t->foreignId('coach_user_id')->constrained('users')->restrictOnDelete();
            $t->string('stage', 20);
            $t->date('date');
            $t->json('scores');
            $t->json('tests');
            $t->text('report');
            $t->text('notes')->nullable();
            $t->string('video_url', 1000)->nullable();
            $t->timestamps();
            $t->unique(['student_id', 'class_id', 'stage']);
        });
        Schema::create('academy_tournaments', function (Blueprint $t): void {
            $t->id();
            $t->string('name', 150);
            $t->string('format', 20);
            $t->date('date');
            $t->string('start_time', 5);
            $t->unsignedTinyInteger('courts')->default(1);
            $t->unsignedSmallInteger('points')->default(21);
            $t->unsignedTinyInteger('rounds')->default(5);
            $t->foreignId('program_id')->nullable()->constrained('academy_programs')->restrictOnDelete();
            $t->unsignedBigInteger('fee')->nullable();
            $t->string('status', 20)->default('registration');
            $t->json('registrations');
            $t->json('teams');
            $t->text('description')->nullable();
            $t->timestamps();
        });
        Schema::create('academy_matches', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('tournament_id')->nullable()->constrained('academy_tournaments')->restrictOnDelete();
            $t->date('date');
            $t->unsignedSmallInteger('round')->default(1);
            $t->unsignedTinyInteger('court')->default(1);
            $t->json('team_a');
            $t->json('team_b');
            $t->string('team_a_key')->nullable();
            $t->string('team_b_key')->nullable();
            $t->unsignedSmallInteger('score_a')->nullable();
            $t->unsignedSmallInteger('score_b')->nullable();
            $t->json('stats');
            $t->timestamps();
        });
        Schema::create('academy_requests', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('student_id')->nullable()->constrained('academy_students')->restrictOnDelete();
            $t->foreignId('session_id')->nullable()->constrained('academy_sessions')->restrictOnDelete();
            $t->foreignId('package_id')->nullable()->constrained('academy_packages')->restrictOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 20);
            $t->string('status', 20)->default('pending');
            $t->string('name', 150)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('experience')->nullable();
            $t->text('reason')->nullable();
            $t->text('response')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['requests', 'matches', 'tournaments', 'assessments', 'attendances', 'enrollments', 'sessions', 'classes', 'students', 'packages', 'programs', 'settings'] as $table) {
            Schema::dropIfExists('academy_'.$table);
        }
    }
};
