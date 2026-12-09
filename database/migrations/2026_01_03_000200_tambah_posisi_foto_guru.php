<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto guru tampil di dalam lingkaran. Supaya wajah bisa diatur pas di
 * tengah tanpa harus memotong foto di ponsel dulu, panitia menggeser dan
 * memperbesar fotonya dari Panel Admin > Guru.
 *
 * foto_x / foto_y : titik fokus dalam persen (0-100), 50 berarti di tengah.
 * foto_zoom       : perbesaran dalam persen, 100 berarti tidak diperbesar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guru', function (Blueprint $table): void {
            $table->unsignedTinyInteger('foto_x')->default(50)->after('foto');
            $table->unsignedTinyInteger('foto_y')->default(50)->after('foto_x');
            $table->unsignedSmallInteger('foto_zoom')->default(100)->after('foto_y');
        });
    }

    public function down(): void
    {
        Schema::table('guru', function (Blueprint $table): void {
            $table->dropColumn(['foto_x', 'foto_y', 'foto_zoom']);
        });
    }
};
