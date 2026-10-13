<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'scheduled_start_at', 'scheduled_end_at']);
            $table->index(['student_id', 'scheduled_start_at', 'scheduled_end_at']);
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['student_id', 'scheduled_start_at', 'scheduled_end_at']);
            $table->unique(['student_id', 'scheduled_start_at', 'scheduled_end_at']);
        });
    }
};
