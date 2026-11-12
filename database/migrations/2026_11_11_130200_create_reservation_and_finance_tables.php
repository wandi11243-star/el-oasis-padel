<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reservasi, slot anti double-booking, pembayaran, dan buku besar
 * (docs/03 §Operasional & §Keuangan, ADR-003, ADR-004).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->nullable()->unique();
            $table->date('date');
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('duration_hours');
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('source', 20);
            $table->unsignedTinyInteger('racket_qty')->default(0);
            $table->unsignedBigInteger('court_amount');
            $table->unsignedBigInteger('racket_amount')->default(0);
            $table->unsignedBigInteger('discount_amount')->default(0);
            $table->unsignedBigInteger('total_amount');
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->unsignedBigInteger('forfeited_amount')->default(0);
            $table->string('status', 20);
            $table->string('attendance', 20)->nullable();
            $table->string('cancelled_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->uuid('recurring_group')->nullable()->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['date', 'court_id']);
            $table->index(['date', 'status']);
        });

        // Kunci anti double-booking: satu baris per jam yang dipakai (BR-12).
        Schema::create('reservation_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('court_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('hour');

            $table->unique(['court_id', 'date', 'hour']);
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->morphs('payable');
            $table->string('kind', 10);
            $table->bigInteger('amount');
            $table->string('method', 20);
            $table->dateTime('paid_at');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 10);
            $table->date('date');
            $table->foreignId('category_id')->constrained('transaction_categories')->restrictOnDelete();
            $table->string('description');
            $table->unsignedBigInteger('amount');
            $table->nullableMorphs('source');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'date']);
            $table->index(['category_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('reservation_slots');
        Schema::dropIfExists('reservations');
    }
};
