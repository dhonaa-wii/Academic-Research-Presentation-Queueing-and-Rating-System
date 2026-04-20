<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presentation_days', function (Blueprint $table) {
            $table->id();

            $table->foreignId('presentation_setup_id')
                ->constrained('presentation_setups')
                ->onDelete('cascade');

            $table->date('schedule_date');
            $table->time('planned_start_time');
            $table->time('planned_end_time');

            $table->time('actual_start_time')->nullable();
            $table->time('actual_end_time')->nullable();

            $table->enum('day_status', [
                'not_started',
                'ongoing',
                'extended',
                'completed'
            ])->default('not_started');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presentation_days');
    }
};