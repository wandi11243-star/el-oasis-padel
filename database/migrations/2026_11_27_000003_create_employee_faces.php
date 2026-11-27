<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HRIS H3 (docs/25 §5.1, §8): sidik wajah terdaftar per karyawan.
 * descriptors terenkripsi (APP_KEY); foto di disk privat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_faces', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('model', 40);
            $table->text('descriptors');
            $table->string('photo_path')->nullable();
            $table->timestamp('consent_at');
            $table->string('status', 10)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reset_at')->nullable();
            $table->foreignId('reset_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_faces');
    }
};
