<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('clinical_evaluation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_evaluation_id')
                ->constrained('clinical_evaluations')
                ->cascadeOnDelete();
            $table->foreignId('procedure_id')
                ->constrained('procedures')
                ->restrictOnDelete();
            $table->string('tooth', 2)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinical_evaluation_items');
    }
};
