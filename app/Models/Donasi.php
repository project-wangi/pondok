<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Donasi extends Model
{
    protected $table = 'donasis';

    protected $fillable = [
        'guru_id',
        'tanggal',
        'jumlah_anak',
    ];

    /** @return array{tanggal: string, jumlah_anak: string} */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah_anak' => 'integer',
        ];
    }

    public function getNominalAttribute(): int
    {
        return (int) $this->jumlah_anak * PengaturanGaji::current()->potongan_donasi_per_anak;
    }

    /** @return BelongsTo<Guru, $this> */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }
}
