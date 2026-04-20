<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('research_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('presentation_setup_id')->constrained()->cascadeOnDelete();
            $table->string('project_title');
            $table->string('technical_adviser_name')->nullable();
            $table->foreignId('assigned_room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->unsignedInteger('queue_number')->nullable();
            $table->dateTime('scheduled_datetime')->nullable();
            $table->string('presentation_status')->default('pending');
            $table->dateTime('registered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('research_groups');
    }
};