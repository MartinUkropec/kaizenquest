<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('weekly_hours', 4, 1)->default(10);
            // ISO-8601 weekdays (1 = Monday ... 7 = Sunday) the user studies on.
            $table->json('study_days')->nullable();
            $table->date('start_date')->nullable();
            $table->timestamp('onboarded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['weekly_hours', 'study_days', 'start_date', 'onboarded_at']);
        });
    }
};
