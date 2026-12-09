<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuruRequest;
use App\Models\Guru;
use App\Support\Gambar;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GuruController extends Controller
{
    /** Folder di dalam public/, jadi tidak perlu "php artisan storage:link". */
    private const FOLDER = 'images/guru';

    public function index(): View
    {
        return view('admin.guru.index', [
            'daftar' => Guru::query()->urut()->get(),
        ]);
    }

    public function store(GuruRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['nama', 'peran']);

        if ($berkas = $request->file('foto')) {
            $foto = $this->simpan($berkas, $data['nama']);

            if ($foto === null) {
                return back()->withInput()->withErrors([
                    'foto' => 'Foto gagal diproses. Pastikan ekstensi GD aktif di server.',
                ]);
            }

            $data['foto'] = $foto;
        }

        Guru::create($data + [
            'urutan' => (int) Guru::query()->max('urutan') + 1,
            'tampil' => true,
        ]);

        return redirect()
            ->route('admin.guru.index')
            ->with('sukses', 'Guru ditambahkan.');
    }

    public function update(GuruRequest $request, Guru $guru): RedirectResponse
    {
        $data = $request->safe()->only(['nama', 'peran']);
        $data['tampil'] = $request->boolean('tampil');

        // Posisi foto hanya dikirim bila formulirnya memuat pengatur posisi.
        foreach (['foto_x', 'foto_y', 'foto_zoom'] as $kolom) {
            if ($request->filled($kolom)) {
                $data[$kolom] = $request->integer($kolom);
            }
        }

        if ($berkas = $request->file('foto')) {
            $foto = $this->simpan($berkas, $data['nama']);

            if ($foto === null) {
                return back()->withErrors([
                    'foto' => 'Foto gagal diproses. Pastikan ekstensi GD aktif di server.',
                ]);
            }

            $this->hapusFoto($guru);
            $data['foto'] = $foto;
        } elseif ($request->boolean('hapus_foto')) {
            $this->hapusFoto($guru);
            $data = ['foto' => null, 'foto_x' => 50, 'foto_y' => 50, 'foto_zoom' => 100] + $data;
        }

        $guru->update($data);

        return redirect()
            ->route('admin.guru.index')
            ->with('sukses', 'Data '.$guru->nama.' diperbarui.');
    }

    public function geser(Request $request, Guru $guru): RedirectResponse
    {
        $ids = Guru::query()->urut()->pluck('id')->all();
        $posisi = array_search($guru->id, $ids, true);

        if ($posisi === false) {
            return redirect()->route('admin.guru.index');
        }

        $tujuan = $request->input('arah') === 'naik' ? $posisi - 1 : $posisi + 1;

        if ($tujuan < 0 || $tujuan >= count($ids)) {
            return redirect()->route('admin.guru.index');
        }

        [$ids[$posisi], $ids[$tujuan]] = [$ids[$tujuan], $ids[$posisi]];

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $i => $id) {
                Guru::query()->whereKey($id)->update(['urutan' => $i + 1]);
            }
        });

        return redirect()->route('admin.guru.index');
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        $this->hapusFoto($guru);
        $guru->delete();

        return redirect()
            ->route('admin.guru.index')
            ->with('sukses', 'Guru dihapus.');
    }

    /** @return string|null path relatif dari public/, atau null bila gagal */
    private function simpan(UploadedFile $berkas, string $nama): ?string
    {
        // Nama berkas acak di belakang supaya foto baru tidak tertahan cache
        // peramban yang masih menyimpan foto lama dengan nama sama.
        $berkasBaru = (Str::slug($nama) ?: 'guru').'-'.Str::lower(Str::random(6)).'.jpg';
        $tujuan = Storage::disk('guru')->path($berkasBaru);

        File::ensureDirectoryExists(dirname($tujuan));

        if (Gambar::kecilkan($berkas, $tujuan, Gambar::SISI_GURU)) {
            return self::FOLDER.'/'.$berkasBaru;
        }

        return null;
    }

    private function hapusFoto(Guru $guru): void
    {
        if ($guru->foto) {
            Storage::disk('guru')->delete(basename($guru->foto));
        }
    }
}
