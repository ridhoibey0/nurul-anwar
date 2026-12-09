<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Guru extends Model
{
    use HasFactory;

    protected $table = 'guru';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tampil' => 'boolean',
            'foto_x' => 'integer',
            'foto_y' => 'integer',
            'foto_zoom' => 'integer',
        ];
    }

    public function scopeTampil(Builder $query): Builder
    {
        return $query->where('tampil', true);
    }

    /** Urutan pilihan panitia; id sebagai penentu bila urutannya sama. */
    public function scopeUrut(Builder $query): Builder
    {
        return $query->orderBy('urutan')->orderBy('id');
    }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? asset($this->foto) : null;
    }

    /**
     * Gaya CSS untuk <img> foto guru: titik fokus dan perbesaran yang diatur
     * panitia. Dipakai di beranda dan panel admin supaya hasilnya sama.
     */
    public function getFotoGayaAttribute(): string
    {
        $x = max(0, min(100, $this->foto_x ?? 50));
        $y = max(0, min(100, $this->foto_y ?? 50));
        $zoom = max(100, min(300, $this->foto_zoom ?? 100)) / 100;

        return "object-position: {$x}% {$y}%; transform-origin: {$x}% {$y}%; transform: scale({$zoom});";
    }

    /** Dua huruf awal nama, dipakai selama foto belum diunggah. */
    public function getInisialAttribute(): string
    {
        return collect(preg_split('/\s+/', trim($this->nama)))
            ->take(2)
            ->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->implode('');
    }
}
