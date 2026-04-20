<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('presentation_setup_id')->constrained()->cascadeOnDelete();
            $table->string('room_name');
            $table->string('room_status')->default('available');
            $table->unsignedInteger('display_order')->default(1);
            $table->timestamps();

            $table->unique(['presentation_setup_id', 'room_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};