<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phases', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('month_from')->default(0);
            $table->unsignedTinyInteger('month_to')->default(0);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phase_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('code', 16)->nullable();
            $table->string('title');
            $table->text('goal')->nullable();
            $table->text('definition_of_done')->nullable();
            $table->json('resources')->nullable();
            $table->boolean('is_milestone')->default(false);
            // How much of the module the user already knows (0-100), reduces planned hours.
            $table->unsignedTinyInteger('known_percent')->default(0);
            $table->date('planned_start_on')->nullable();
            $table->date('planned_end_on')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_custom')->default(false);
            $table->timestamps();

            $table->index(['phase_id', 'position']);
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->nullable()->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type', 16);
            $table->unsignedTinyInteger('difficulty')->default(2);
            $table->decimal('estimated_hours', 5, 1)->default(1);
            $table->string('status', 16)->default('not_started');
            $table->text('skip_reason')->nullable();
            $table->string('proof_url', 2048)->nullable();
            $table->longText('notes')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_custom')->default(false);
            $table->timestamps();

            $table->index(['module_id', 'position']);
            $table->index('status');
        });

        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->dateTime('started_at');
            // NULL while the start/stop timer is running.
            $table->dateTime('ended_at')->nullable();
            $table->unsignedInteger('minutes')->default(0);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_entries');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('modules');
        Schema::dropIfExists('phases');
    }
};
