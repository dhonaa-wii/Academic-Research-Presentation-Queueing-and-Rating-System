<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_panelists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('panelist_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['room_id', 'panelist_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_panelists');
    }
};