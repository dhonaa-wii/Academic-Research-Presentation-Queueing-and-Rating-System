<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('research_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('panelist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->decimal('total_score', 8, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->dateTime('evaluated_at')->nullable();
            $table->timestamps();

            $table->unique(['research_group_id', 'panelist_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};