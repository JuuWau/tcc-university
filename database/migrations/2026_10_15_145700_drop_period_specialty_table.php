<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('period_specialty');
    }

    public function down(): void
    {
        Schema::create('period_specialty', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('specialty_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->unique(['period_id', 'specialty_id']);
            $table->timestamps();
            $table->softDeletes();
        });
    }
};
