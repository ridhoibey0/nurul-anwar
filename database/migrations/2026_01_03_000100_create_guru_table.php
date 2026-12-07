<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar guru dulu ditulis di config/konten.php, jadi tiap perubahan nama atau
 * foto harus lewat programmer. Kini dikelola dari Panel Admin > Guru.
 *
 * Enam guru yang sebelumnya ada di config langsung dimasukkan di sini, bukan
 * lewat seeder, supaya server yang sudah berjalan tetap menampilkan guru yang
 * sama begitu "php artisan migrate" dijalankan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guru', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 120);
            $table->string('peran', 80);
            $table->string('foto')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('tampil')->default(true);
            $table->timestamps();

            $table->index(['tampil', 'urutan']);
        });

        $sekarang = now();

        DB::table('guru')->insert(array_map(
            fn (array $guru, int $i): array => $guru + [
                'foto' => null,
                'urutan' => $i + 1,
                'tampil' => true,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ],
            $awal = [
                ['nama' => 'Yani Dewi Fatimah, S.Pd.', 'peran' => 'Kepala RA'],
                ['nama' => 'Mela Siti Maryam, S.Pd.', 'peran' => 'Guru'],
                ['nama' => 'Deti Kushendiani, S.Pd.', 'peran' => 'Guru'],
                ['nama' => 'Ida Komalasari', 'peran' => 'Guru'],
                ['nama' => 'Pipit Sopiah', 'peran' => 'Guru'],
                ['nama' => 'Iis Setiawati, S.Pd.I.', 'peran' => 'Guru'],
            ],
            array_keys($awal),
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('guru');
    }
};
