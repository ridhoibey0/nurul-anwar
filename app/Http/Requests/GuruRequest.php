<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GuruRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Rute sudah berada di belakang middleware auth.
        return true;
    }

    /**
     * Tiap kartu guru punya formulirnya sendiri dengan nama kolom yang sama.
     * Galat ditaruh di bag terpisah per guru supaya pesannya hanya muncul di
     * kartu yang sedang diubah, bukan di semua kartu sekaligus.
     */
    protected function prepareForValidation(): void
    {
        $guru = $this->route('guru');

        $this->errorBag = $guru ? 'guru'.$guru->getKey() : 'default';
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'peran' => ['required', 'string', 'max:80'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'foto_x' => ['nullable', 'integer', 'between:0,100'],
            'foto_y' => ['nullable', 'integer', 'between:0,100'],
            'foto_zoom' => ['nullable', 'integer', 'between:100,300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama guru wajib diisi.',
            'nama.max' => 'Nama guru maksimal 120 karakter.',
            'peran.required' => 'Jabatan wajib diisi, misalnya "Guru" atau "Kepala RA".',
            'peran.max' => 'Jabatan maksimal 80 karakter.',
            'foto.image' => 'Foto harus berupa gambar (JPG, PNG, atau WEBP).',
            'foto.mimes' => 'Foto harus berupa gambar (JPG, PNG, atau WEBP).',
            'foto.max' => 'Ukuran foto maksimal 8 MB.',
            'foto_x.between' => 'Posisi foto tidak valid. Muat ulang halaman lalu coba lagi.',
            'foto_y.between' => 'Posisi foto tidak valid. Muat ulang halaman lalu coba lagi.',
            'foto_zoom.between' => 'Perbesaran foto harus antara 100% dan 300%.',
        ];
    }
}
