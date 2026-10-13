<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropUnique(['cpf']);
            $table->dropUnique(['code']);

            $table->unique(['university_id', 'cpf']);
            $table->unique(['university_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropUnique(['university_id', 'cpf']);
            $table->dropUnique(['university_id', 'code']);

            $table->unique('cpf');
            $table->unique('code');
        });
    }
};
