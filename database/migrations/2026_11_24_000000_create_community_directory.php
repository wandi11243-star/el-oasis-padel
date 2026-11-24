<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communities', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('city', 100)->default('');
            $table->unique(['name', 'city']);
            foreach (['area', 'type', 'level', 'play_style', 'instagram', 'tiktok', 'booking_channel'] as $field) {
                $table->string($field, 100)->nullable();
            }
            $table->string('status', 20)->index();
            $table->unsignedInteger('member_estimate')->nullable();
            $table->date('active_since')->nullable();
            $table->string('wa_group_url', 500)->nullable();
            $table->string('other_url', 500)->nullable();
            $table->json('routine_days')->nullable();
            $table->time('routine_time')->nullable();
            $table->unsignedSmallInteger('routine_minutes')->nullable();
            $table->json('usual_venues')->nullable();
            $table->json('needs')->nullable();
            $table->text('character_notes')->nullable();
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('community_officers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('role', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('instagram', 100)->nullable();
            $table->foreignId('leader_of')->nullable()->unique()->constrained('communities')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('community_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->unique(['community_id', 'customer_id']);
            $table->date('joined_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('community_contacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('community_id')->constrained()->cascadeOnDelete();
            $table->date('contacted_on');
            $table->string('channel', 20);
            $table->foreignId('contacted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('summary');
            $table->string('next_action')->nullable();
            $table->date('next_action_on')->nullable();
            $table->boolean('next_action_done')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_contacts');
        Schema::dropIfExists('community_members');
        Schema::dropIfExists('community_officers');
        Schema::dropIfExists('communities');
    }
};
