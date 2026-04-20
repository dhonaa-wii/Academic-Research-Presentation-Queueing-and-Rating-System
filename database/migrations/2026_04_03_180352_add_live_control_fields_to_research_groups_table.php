<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('research_groups', function (Blueprint $table) {
            $table->dateTime('actual_start_time')->nullable()->after('scheduled_datetime');
            $table->dateTime('actual_end_time')->nullable()->after('actual_start_time');
            $table->dateTime('adjusted_datetime')->nullable()->after('actual_end_time');
            $table->boolean('is_no_show')->default(false)->after('adjusted_datetime');
        });
    }

    public function down(): void
    {
        Schema::table('research_groups', function (Blueprint $table) {
            $table->dropColumn([
                'actual_start_time',
                'actual_end_time',
                'adjusted_datetime',
                'is_no_show',
            ]);
        });
    }
};