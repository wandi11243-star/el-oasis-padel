<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HRIS H4 (docs/25 §6–8): absen masuk/pulang dengan snapshot shift.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_punches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->string('direction', 3); // in | out
            $table->dateTime('punched_at');
            $table->string('status', 10); // valid | pending | rejected
            $table->string('reason_code', 20)->nullable();
            $table->string('employee_note', 500)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            // Snapshot shift saat absen masuk; tidak berubah bila jadwal diubah.
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->string('shift_name', 50)->nullable();
            $table->dateTime('shift_start')->nullable();
            $table->dateTime('shift_end')->nullable();
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->unsignedSmallInteger('early_leave_minutes')->default(0);
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->unsignedInteger('accuracy_m')->nullable();
            $table->unsignedInteger('distance_m')->nullable();
            $table->string('photo_path')->nullable();
            $table->decimal('face_distance', 5, 4)->nullable();
            $table->boolean('face_matched')->default(false);
            $table->string('face_source', 10)->default('client');
            $table->json('flags')->nullable();
            $table->string('source', 10)->default('self'); // self | manual
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'work_date', 'direction']);
            $table->index(['status', 'work_date']);
            $table->index(['work_date', 'punched_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_punches');
    }
};
