<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuruTest extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Halaman depan
    |--------------------------------------------------------------------------
    */

    public function test_migrasi_memindahkan_enam_guru_dari_config(): void
    {
        $this->assertSame(
            ['Yani Dewi Fatimah, S.Pd.', 'Mela Siti Maryam, S.Pd.', 'Deti Kushendiani, S.Pd.', 'Ida Komalasari', 'Pipit Sopiah', 'Iis Setiawati, S.Pd.I.'],
            Guru::query()->urut()->pluck('nama')->all(),
        );
        $this->assertSame('Kepala RA', Guru::query()->urut()->firstOrFail()->peran);
    }

    public function test_beranda_hanya_menampilkan_guru_yang_ditandai_tampil(): void
    {
        Guru::factory()->create(['nama' => 'Bu Guru Tampil']);
        Guru::factory()->disembunyikan()->create(['nama' => 'Bu Guru Tersembunyi']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Bu Guru Tampil')
            ->assertDontSee('Bu Guru Tersembunyi');
    }

    public function test_guru_tanpa_foto_ditampilkan_dengan_inisial(): void
    {
        Guru::query()->delete();
        Guru::factory()->create(['nama' => 'Siti Aminah, S.Pd.']);

        $this->get('/')
            ->assertOk()
            ->assertSee('>SA</span>', false);
    }

    public function test_foto_guru_tampil_di_beranda(): void
    {
        Guru::factory()->create(['nama' => 'Bu Berfoto', 'foto' => 'images/guru/bu-berfoto.jpg']);

        $this->get('/')
            ->assertOk()
            ->assertSee('images/guru/bu-berfoto.jpg', false);
    }

    public function test_jumlah_guru_di_beranda_mengikuti_data(): void
    {
        Guru::query()->delete();
        Guru::factory()->count(3)->create();
        Guru::factory()->disembunyikan()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('3 pendidik yang mendampingi')
            ->assertSee('3 guru');
    }

    public function test_bagian_guru_tersembunyi_bila_daftarnya_kosong(): void
    {
        Guru::query()->delete();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Tim pendidik')
            ->assertDontSee('Guru &amp; Kepala RA', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Panel admin
    |--------------------------------------------------------------------------
    */

    public function test_tamu_tidak_bisa_mengelola_guru(): void
    {
        $guru = Guru::query()->firstOrFail();

        $this->get('/admin/guru')->assertRedirect('/admin/login');
        $this->post('/admin/guru', ['nama' => 'X', 'peran' => 'Guru'])->assertRedirect('/admin/login');
        $this->put('/admin/guru/'.$guru->id, ['nama' => 'Diubah', 'peran' => 'Guru'])->assertRedirect('/admin/login');
        $this->delete('/admin/guru/'.$guru->id)->assertRedirect('/admin/login');

        $this->assertDatabaseCount('guru', 6);
    }

    public function test_halaman_admin_guru_menampilkan_daftar(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/guru')
            ->assertOk()
            ->assertSee('Yani Dewi Fatimah, S.Pd.');
    }

    public function test_panitia_dapat_menambah_guru_dengan_foto(): void
    {
        Storage::fake('guru');

        $this->actingAs(User::factory()->create())
            ->post('/admin/guru', [
                'nama' => 'Siti Aminah, S.Pd.',
                'peran' => 'Guru TPA',
                'foto' => UploadedFile::fake()->image('siti.jpg', 3000, 4000),
            ])
            ->assertRedirect('/admin/guru')
            ->assertSessionHas('sukses');

        $guru = Guru::query()->where('nama', 'Siti Aminah, S.Pd.')->firstOrFail();

        $this->assertSame('Guru TPA', $guru->peran);
        $this->assertTrue($guru->tampil);
        // Masuk paling belakang.
        $this->assertSame($guru->id, Guru::query()->urut()->get()->last()->id);
        $this->assertStringStartsWith('images/guru/siti-aminah-spd-', $guru->foto);

        $berkas = Storage::disk('guru')->path(basename($guru->foto));
        Storage::disk('guru')->assertExists(basename($guru->foto));
        [$lebar, $tinggi] = getimagesize($berkas);
        $this->assertLessThanOrEqual(600, max($lebar, $tinggi));
    }

    public function test_guru_boleh_ditambah_tanpa_foto(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/guru', ['nama' => 'Tanpa Foto', 'peran' => 'Guru'])
            ->assertRedirect('/admin/guru');

        $this->assertNull(Guru::query()->where('nama', 'Tanpa Foto')->firstOrFail()->foto);
    }

    public function test_nama_dan_jabatan_wajib_diisi(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/admin/guru', ['nama' => '', 'peran' => ''])
            ->assertSessionHasErrors(['nama', 'peran']);

        $this->assertDatabaseCount('guru', 6);
    }

    public function test_foto_selain_gambar_ditolak(): void
    {
        Storage::fake('guru');

        $this->actingAs(User::factory()->create())
            ->post('/admin/guru', [
                'nama' => 'Guru Baru',
                'peran' => 'Guru',
                'foto' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('foto');

        $this->assertDatabaseMissing('guru', ['nama' => 'Guru Baru']);
    }

    public function test_galat_ubah_hanya_masuk_ke_kartu_guru_itu(): void
    {
        $guru = Guru::query()->firstOrFail();

        $this->actingAs(User::factory()->create())
            ->put('/admin/guru/'.$guru->id, ['nama' => '', 'peran' => 'Guru'])
            ->assertSessionHasErrorsIn('guru'.$guru->id, 'nama');
    }

    public function test_panitia_dapat_mengubah_nama_jabatan_dan_menyembunyikan_guru(): void
    {
        $guru = Guru::query()->firstOrFail();

        $this->actingAs(User::factory()->create())
            ->put('/admin/guru/'.$guru->id, ['nama' => 'Nama Baru, S.Pd.', 'peran' => 'Kepala Sekolah'])
            ->assertRedirect('/admin/guru');

        $guru->refresh();

        $this->assertSame('Nama Baru, S.Pd.', $guru->nama);
        $this->assertSame('Kepala Sekolah', $guru->peran);
        // Checkbox yang tidak dicentang tidak ikut terkirim browser.
        $this->assertFalse($guru->tampil);
    }

    public function test_mengganti_foto_menghapus_foto_lama(): void
    {
        Storage::fake('guru');
        Storage::disk('guru')->put('lama.jpg', 'isi');
        $guru = Guru::factory()->create(['foto' => 'images/guru/lama.jpg']);

        $this->actingAs(User::factory()->create())
            ->put('/admin/guru/'.$guru->id, [
                'nama' => $guru->nama,
                'peran' => $guru->peran,
                'tampil' => '1',
                'foto' => UploadedFile::fake()->image('baru.jpg', 800, 800),
            ])
            ->assertRedirect('/admin/guru');

        $guru->refresh();

        Storage::disk('guru')->assertMissing('lama.jpg');
        Storage::disk('guru')->assertExists(basename($guru->foto));
        $this->assertNotSame('images/guru/lama.jpg', $guru->foto);
    }

    public function test_foto_bisa_dihapus_dan_kembali_ke_inisial(): void
    {
        Storage::fake('guru');
        Storage::disk('guru')->put('lama.jpg', 'isi');
        $guru = Guru::factory()->create(['foto' => 'images/guru/lama.jpg']);

        $this->actingAs(User::factory()->create())
            ->put('/admin/guru/'.$guru->id, [
                'nama' => $guru->nama,
                'peran' => $guru->peran,
                'tampil' => '1',
                'hapus_foto' => '1',
            ])
            ->assertRedirect('/admin/guru');

        $this->assertNull($guru->refresh()->foto);
        Storage::disk('guru')->assertMissing('lama.jpg');
    }

    public function test_panitia_dapat_menggeser_urutan_guru(): void
    {
        $ids = Guru::query()->urut()->pluck('id')->all();

        $this->actingAs(User::factory()->create())
            ->post('/admin/guru/'.$ids[2].'/geser', ['arah' => 'naik'])
            ->assertRedirect('/admin/guru');

        $this->assertSame(
            [$ids[0], $ids[2], $ids[1], ...array_slice($ids, 3)],
            Guru::query()->urut()->pluck('id')->all(),
        );
    }

    public function test_menghapus_guru_ikut_menghapus_fotonya(): void
    {
        Storage::fake('guru');
        Storage::disk('guru')->put('lama.jpg', 'isi');
        $guru = Guru::factory()->create(['foto' => 'images/guru/lama.jpg']);

        $this->actingAs(User::factory()->create())
            ->delete('/admin/guru/'.$guru->id)
            ->assertRedirect('/admin/guru');

        $this->assertDatabaseMissing('guru', ['id' => $guru->id]);
        Storage::disk('guru')->assertMissing('lama.jpg');
    }

    public function test_posisi_dan_perbesaran_foto_tersimpan(): void
    {
        $guru = Guru::factory()->create(['foto' => 'images/guru/ada.jpg']);

        $this->actingAs(User::factory()->create())
            ->put('/admin/guru/'.$guru->id, [
                'nama' => $guru->nama,
                'peran' => $guru->peran,
                'tampil' => '1',
                'foto_x' => '30',
                'foto_y' => '20',
                'foto_zoom' => '150',
            ])
            ->assertRedirect('/admin/guru');

        $guru->refresh();

        $this->assertSame([30, 20, 150], [$guru->foto_x, $guru->foto_y, $guru->foto_zoom]);
    }

    public function test_posisi_foto_dipakai_di_beranda(): void
    {
        Guru::factory()->create([
            'foto' => 'images/guru/ada.jpg',
            'foto_x' => 30,
            'foto_y' => 20,
            'foto_zoom' => 150,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('object-position: 30% 20%; transform-origin: 30% 20%; transform: scale(1.5);', false);
    }

    public function test_posisi_foto_di_luar_batas_ditolak(): void
    {
        $guru = Guru::factory()->create(['foto' => 'images/guru/ada.jpg']);

        $this->actingAs(User::factory()->create())
            ->put('/admin/guru/'.$guru->id, [
                'nama' => $guru->nama,
                'peran' => $guru->peran,
                'foto_x' => '150',
                'foto_zoom' => '50',
            ])
            ->assertSessionHasErrorsIn('guru'.$guru->id, ['foto_x', 'foto_zoom']);

        $this->assertSame(50, $guru->refresh()->foto_x);
    }

    public function test_menghapus_foto_mengembalikan_posisi_ke_tengah(): void
    {
        Storage::fake('guru');
        $guru = Guru::factory()->create(['foto' => 'images/guru/lama.jpg', 'foto_x' => 10, 'foto_y' => 90, 'foto_zoom' => 200]);

        $this->actingAs(User::factory()->create())
            ->put('/admin/guru/'.$guru->id, [
                'nama' => $guru->nama,
                'peran' => $guru->peran,
                'tampil' => '1',
                'hapus_foto' => '1',
                'foto_x' => '10',
                'foto_y' => '90',
                'foto_zoom' => '200',
            ]);

        $guru->refresh();

        $this->assertSame([null, 50, 50, 100], [$guru->foto, $guru->foto_x, $guru->foto_y, $guru->foto_zoom]);
    }
}
