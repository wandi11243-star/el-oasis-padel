<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_plays', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_id')->constrained()->cascadeOnDelete();
            $table->date('played_on')->index();
            $table->unique(['community_id', 'played_on']);
            $table->string('origin', 20)->default('manual');
            $table->time('start_hour')->nullable();
            $table->unsignedSmallInteger('play_minutes');
            $table->unsignedInteger('court_minutes');
            $table->unsignedSmallInteger('courts_count');
            $table->unsignedSmallInteger('player_count')->nullable();
            $table->string('booker_name', 120)->nullable();
            $table->foreignId('booker_customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('booking_channel', 100)->nullable();
            $table->boolean('has_promo')->default(false);
            $table->foreignId('partnership_id')->nullable()->constrained()->nullOnDelete();
            $table->string('promo_label')->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('community_play_attendees', function (Blueprint $table): void {
            $table->foreignId('play_id')->constrained('community_plays')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->primary(['play_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_play_attendees');
        Schema::dropIfExists('community_plays');
    }
};
