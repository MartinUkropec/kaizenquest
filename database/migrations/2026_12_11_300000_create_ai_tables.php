<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Observability: one row per provider call, including failed and fallback attempts.
        Schema::create('llm_calls', function (Blueprint $table) {
            $table->id();
            $table->string('feature', 32);
            $table->string('model', 64);
            $table->string('status', 16); // ok | refused | error
            $table->string('stop_reason', 32)->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('cache_read_tokens')->default(0);
            $table->unsignedInteger('cache_write_tokens')->default(0);
            $table->decimal('cost_usd', 10, 6)->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->string('error', 500)->nullable();
            $table->timestamps();

            $table->index(['created_at', 'feature']);
        });

        Schema::create('tutor_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->string('role', 16); // user | assistant
            $table->text('content');
            $table->timestamps();

            $table->index(['module_id', 'id']);
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('pending'); // pending | ready | failed
            $table->string('notes_hash', 64);
            $table->string('error')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->json('options');
            $table->unsignedTinyInteger('correct_index');
            $table->text('explanation');
            $table->unsignedTinyInteger('answered_index')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();
        });

        // Spaced repetition queue for questions answered wrong.
        Schema::create('review_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_question_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('step')->default(0);
            $table->date('due_on')->nullable();
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamp('mastered_at')->nullable();
            $table->timestamps();

            $table->index('due_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_items');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('quizzes');
        Schema::dropIfExists('tutor_messages');
        Schema::dropIfExists('llm_calls');
    }
};
