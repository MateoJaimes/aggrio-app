<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('upload_tickets', fn (Blueprint $table) => $table->string('nombre_original')->nullable());
        Schema::table('archivos_multimedia', function (Blueprint $table) {
            $table->string('nombre_original')->nullable();
            $table->string('tipo_documental', 32)->nullable();
            $table->string('sha256', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('upload_tickets', fn (Blueprint $table) => $table->dropColumn('nombre_original'));
        Schema::table('archivos_multimedia', fn (Blueprint $table) => $table->dropColumn(['nombre_original', 'tipo_documental', 'sha256']));
    }
};
