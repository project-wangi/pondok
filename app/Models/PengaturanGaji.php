<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Tarif komponen gaji yang dipakai halaman Gaji Guru. Hanya ada satu baris.
 *
 * @property int $honor_per_jp
 * @property int $menit_per_jp
 * @property int $transport_per_km
 * @property int $honor_rapat
 * @property int $honor_piket
 * @property int $potongan_donasi_per_anak
 */
class PengaturanGaji extends Model
{
    /** @var array<string, int> */
    public const DEFAULTS = [
        'honor_per_jp' => 10000,
        'menit_per_jp' => 40,
        'transport_per_km' => 1000,
        'honor_rapat' => 20000,
        'honor_piket' => 10000,
        'potongan_donasi_per_anak' => 50000,
    ];

    protected $table = 'pengaturan_gaji';

    protected $fillable = [
        'id',
        'honor_per_jp',
        'menit_per_jp',
        'transport_per_km',
        'honor_rapat',
        'honor_piket',
        'potongan_donasi_per_anak',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'honor_per_jp' => 'integer',
            'menit_per_jp' => 'integer',
            'transport_per_km' => 'integer',
            'honor_rapat' => 'integer',
            'honor_piket' => 'integer',
            'potongan_donasi_per_anak' => 'integer',
        ];
    }

    /** Tarif yang sedang berlaku, atau nilai bawaan bila admin belum menyimpan. */
    public static function current(): self
    {
        return static::query()->find(1) ?? new static(self::DEFAULTS);
    }

    /** Menit per JP minimal 1 agar perhitungan JP tidak membagi nol. */
    public function menitPerJp(): int
    {
        return max(1, (int) $this->menit_per_jp);
    }
}
