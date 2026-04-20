<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE rooms MODIFY room_status VARCHAR(255) NOT NULL DEFAULT 'not_started'");
        DB::table('rooms')
            ->where('room_status', 'available')
            ->update(['room_status' => 'not_started']);
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE rooms MODIFY room_status VARCHAR(255) NOT NULL DEFAULT 'available'");
        DB::table('rooms')
            ->where('room_status', 'not_started')
            ->update(['room_status' => 'available']);
    }
};