<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only XP ledger: revoking XP is a negative row, never an update.
        Schema::create('xp_events', function (Blueprint $table) {
            $table->id();
            $table->integer('amount');
            $table->string('reason');
            $table->nullableMorphs('source');
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index('occurred_at');
        });

        Schema::create('earned_badges', function (Blueprint $table) {
            $table->id();
            $table->string('badge_key')->unique();
            $table->timestamp('earned_at');
            $table->timestamps();
        });

        Schema::create('retrospectives', function (Blueprint $table) {
            $table->id();
            $table->date('week_start')->unique();
            $table->text('went_well');
            $table->text('went_badly');
            $table->text('next_week');
            $table->unsignedTinyInteger('energy')->nullable();
            $table->longText('ai_feedback')->nullable();
            $table->timestamp('ai_feedback_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retrospectives');
        Schema::dropIfExists('earned_badges');
        Schema::dropIfExists('xp_events');
    }
};
