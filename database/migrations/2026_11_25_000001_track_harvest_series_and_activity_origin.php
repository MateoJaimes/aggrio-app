<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('harvest_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedBigInteger('last_number');
        });

        Schema::table('actividades', function (Blueprint $table) {
            $table->string('origen', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('harvest_sequences');
        Schema::table('actividades', fn (Blueprint $table) => $table->dropColumn('origen'));
    }
};
