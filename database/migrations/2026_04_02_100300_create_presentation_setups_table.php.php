<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presentation_setups', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('created_by');

            $table->date('presentation_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->time('day_start_time')->nullable();
            $table->time('day_end_time')->nullable();
            $table->unsignedInteger('duration_per_group')->nullable();

            $table->unsignedTinyInteger('max_members_per_group');
            $table->boolean('requires_technical_adviser')->default(false);
            $table->string('registration_status')->default('open');
            $table->string('schedule_status')->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presentation_setups');
    }
};