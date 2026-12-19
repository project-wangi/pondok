<?php

namespace App\Models;

use Database\Factories\SiteSettingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SiteSetting extends Model
{
    /** @use HasFactory<SiteSettingFactory> */
    use HasFactory;

    public const SHORTCUT_ICONS = [
        'heroicon-o-book-open' => 'Buku',
        'heroicon-o-academic-cap' => 'Pendidikan',
        'heroicon-o-clipboard-document-list' => 'Pendaftaran',
        'heroicon-o-trophy' => 'Prestasi',
        'heroicon-o-calendar-days' => 'Agenda',
        'heroicon-o-megaphone' => 'Pengumuman',
        'heroicon-o-user-group' => 'Komunitas',
        'heroicon-o-information-circle' => 'Informasi',
    ];

    public const CONTENT_ICONS = [
        'heroicon-o-star' => 'Unggulan',
        'heroicon-o-academic-cap' => 'Pendidikan',
        'heroicon-o-book-open' => 'Pembelajaran',
        'heroicon-o-building-library' => 'Lembaga',
        'heroicon-o-globe-alt' => 'Global',
        'heroicon-o-language' => 'Bahasa',
        'heroicon-o-light-bulb' => 'Riset & Inovasi',
        'heroicon-o-rocket-launch' => 'Pengembangan',
        'heroicon-o-shield-check' => 'Karakter',
        'heroicon-o-sparkles' => 'Keunggulan',
        'heroicon-o-trophy' => 'Prestasi',
        'heroicon-o-user-group' => 'Komunitas',
        'heroicon-o-map-pin' => 'Lokasi',
        'heroicon-o-calendar-days' => 'Agenda',
        'heroicon-o-megaphone' => 'Informasi',
        'heroicon-o-information-circle' => 'Informasi Umum',
    ];

    /**
     * Disk lokal untuk logo dan gambar utama website.
     */
    public const IMAGE_DISK = 'public';

    public $incrementing = false;

    protected $fillable = [
        'school_name', 'tagline', 'hero_title', 'hero_description', 'hero_image',
        'logo', 'about_title', 'about_body', 'address', 'email', 'phone',
        'registration_label', 'registration_url', 'shortcuts', 'stats',
        'programs', 'rankings', 'excellence_features', 'partners',
        'foundation_name_ar', 'school_name_ma_ar', 'school_name_mts_ar', 'location_ar', 'sign_place_ar',
        'predikat_mumtaz_min', 'predikat_jayyid_jiddan_min', 'predikat_jayyid_min',
        'predikat_maqbul_min', 'predikat_dhoif_min', 'predikat_manqul_min',
    ];

    protected $attributes = [
        'id' => 1,
        'school_name' => 'Pondok Pesantren',
        'tagline' => 'Pendidikan, ilmu, dan akhlak',
        'hero_title' => 'Selamat Datang di Pondok Pesantren',
        'hero_description' => 'Temukan informasi tentang pendidikan, kegiatan, dan pengumuman pondok di sini.',
        'hero_image' => null,
        'logo' => null,
        'about_title' => 'Tentang Pondok',
        'about_body' => 'Website ini menjadi sarana informasi pondok bagi santri, orang tua, dan masyarakat.',
        'address' => null,
        'email' => null,
        'phone' => null,
        'registration_label' => 'Informasi Pendaftaran',
        'registration_url' => null,
        'shortcuts' => '[]',
        'stats' => '[]',
        'programs' => '[]',
        'rankings' => '[]',
        'excellence_features' => '[]',
        'partners' => '[]',
        'foundation_name_ar' => 'مؤسسة المعهد التربية الإسلامية السلفية الشافعية',
        'school_name_ma_ar' => 'مدرسة العالية السلفية الشافعية',
        'school_name_mts_ar' => 'مدرسة الثانوية السلفية الشافعية',
        'location_ar' => 'سيمارجا كانور بوجونيكورو إندونيسيا',
        'sign_place_ar' => 'بكيكر',
        'predikat_mumtaz_min' => 90,
        'predikat_jayyid_jiddan_min' => 80,
        'predikat_jayyid_min' => 70,
        'predikat_maqbul_min' => 60,
        'predikat_dhoif_min' => 50,
        'predikat_manqul_min' => 40,
    ];

    protected static function booted(): void
    {
        static::saving(function (self $settings): void {
            if ((int) $settings->getKey() !== 1) {
                throw ValidationException::withMessages([
                    'school_name' => 'Pengaturan website hanya boleh menggunakan ID 1.',
                ]);
            }

            $batasPredikat = [
                'predikat_mumtaz_min' => 'Mumtaz',
                'predikat_jayyid_jiddan_min' => 'Jayyid Jiddan',
                'predikat_jayyid_min' => 'Jayyid',
                'predikat_maqbul_min' => 'Maqbul',
                'predikat_dhoif_min' => 'Dhoif',
                'predikat_manqul_min' => 'Manqul Mauqotan',
            ];
            $sebelumnya = null;

            foreach ($batasPredikat as $kolom => $label) {
                $nilai = (int) $settings->getAttribute($kolom);

                if ($nilai < 0 || $nilai > 100) {
                    throw ValidationException::withMessages([
                        $kolom => 'Nilai minimal '.$label.' harus antara 0 dan 100.',
                    ]);
                }

                if ($sebelumnya !== null && $nilai >= $sebelumnya['nilai']) {
                    throw ValidationException::withMessages([
                        $kolom => 'Nilai minimal '.$label.' harus lebih kecil dari '.$sebelumnya['label'].'.',
                    ]);
                }

                $sebelumnya = ['nilai' => $nilai, 'label' => $label];
            }
        });

        // Ganti atau kosongkan logo/gambar utama: berkas lama di R2 ikut dihapus
        // supaya tidak menumpuk sebagai berkas yatim.
        static::updating(function (self $settings): void {
            foreach (['logo', 'hero_image'] as $attribute) {
                $original = $settings->getOriginal($attribute);

                if (filled($original) && $original !== $settings->getAttribute($attribute)) {
                    Storage::disk(self::IMAGE_DISK)->delete($original);
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'shortcuts' => 'array',
            'stats' => 'array',
            'programs' => 'array',
            'rankings' => 'array',
            'excellence_features' => 'array',
            'partners' => 'array',
            'predikat_mumtaz_min' => 'integer',
            'predikat_jayyid_jiddan_min' => 'integer',
            'predikat_jayyid_min' => 'integer',
            'predikat_maqbul_min' => 'integer',
            'predikat_dhoif_min' => 'integer',
            'predikat_manqul_min' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->orderBy('id')->first() ?? new static;
    }

    public function imageUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        return Storage::disk(self::IMAGE_DISK)->url($path);
    }

    /**
     * URL logo sekolah yang sedang diatur, dipakai untuk merek panel dan favicon.
     */
    public function logoUrl(): ?string
    {
        return $this->imageUrl($this->logo);
    }

    public function heroImageUrl(): ?string
    {
        return $this->imageUrl($this->hero_image);
    }

    public static function isSafeUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return false;
        }

        if (str_starts_with($url, '#')) {
            return true;
        }

        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//');
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['https', 'http'], true);
    }
}
