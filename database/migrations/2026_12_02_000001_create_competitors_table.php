<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pendataan kompetitor padel di sekitar El Oasis (BR-127). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitors', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('status', 20)->default('operating');
            $table->string('area', 100)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->decimal('distance_km', 5, 1)->nullable();
            $table->unsignedSmallInteger('courts_count')->nullable();
            $table->string('court_type', 20)->nullable();
            $table->string('open_time', 5)->nullable();
            $table->string('close_time', 5)->nullable();
            $table->unsignedInteger('offpeak_price')->nullable();
            $table->unsignedInteger('peak_price')->nullable();
            $table->json('facilities')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('instagram', 150)->nullable();
            $table->string('website', 255)->nullable();
            $table->date('opened_on')->nullable();
            $table->date('checked_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitors');
    }
};
