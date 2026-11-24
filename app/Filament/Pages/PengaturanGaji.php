<?php

namespace App\Filament\Pages;

use App\Models\PengaturanGaji as TarifGaji;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class PengaturanGaji extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Pengaturan Gaji';

    protected static ?string $title = 'Pengaturan Tarif Gaji';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'pengaturan-gaji';

    protected string $view = 'filament.pages.pengaturan-gaji';

    public string $honorPerJp = '';

    public string $menitPerJp = '';

    public string $transportPerKm = '';

    public string $honorRapat = '';

    public string $honorPiket = '';

    public string $potonganDonasi = '';

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->can('View:PengaturanGaji') ?? false;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->muat();
    }

    public function simpan(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->honorPerJp = $this->angka($this->honorPerJp);
        $this->menitPerJp = $this->angka($this->menitPerJp);
        $this->transportPerKm = $this->angka($this->transportPerKm);
        $this->honorRapat = $this->angka($this->honorRapat);
        $this->honorPiket = $this->angka($this->honorPiket);
        $this->potonganDonasi = $this->angka($this->potonganDonasi);

        $validated = $this->validate([
            'honorPerJp' => ['required', 'integer', 'between:0,100000000'],
            'menitPerJp' => ['required', 'integer', 'between:1,600'],
            'transportPerKm' => ['required', 'integer', 'between:0,100000000'],
            'honorRapat' => ['required', 'integer', 'between:0,100000000'],
            'honorPiket' => ['required', 'integer', 'between:0,100000000'],
            'potonganDonasi' => ['required', 'integer', 'between:0,100000000'],
        ], [
            'honorPerJp.required' => 'Honor per JP wajib diisi.',
            'honorPerJp.integer' => 'Honor per JP harus berupa angka.',
            'honorPerJp.between' => 'Honor per JP tidak boleh negatif.',
            'menitPerJp.required' => 'Menit per JP wajib diisi.',
            'menitPerJp.integer' => 'Menit per JP harus berupa angka.',
            'menitPerJp.between' => 'Menit per JP harus antara 1 dan 600.',
            'transportPerKm.required' => 'Transport per km wajib diisi.',
            'transportPerKm.integer' => 'Transport per km harus berupa angka.',
            'transportPerKm.between' => 'Transport per km tidak boleh negatif.',
            'honorRapat.required' => 'Honor rapat wajib diisi.',
            'honorRapat.integer' => 'Honor rapat harus berupa angka.',
            'honorRapat.between' => 'Honor rapat tidak boleh negatif.',
            'honorPiket.required' => 'Honor piket wajib diisi.',
            'honorPiket.integer' => 'Honor piket harus berupa angka.',
            'honorPiket.between' => 'Honor piket tidak boleh negatif.',
            'potonganDonasi.required' => 'Potongan donasi wajib diisi.',
            'potonganDonasi.integer' => 'Potongan donasi harus berupa angka.',
            'potonganDonasi.between' => 'Potongan donasi tidak boleh negatif.',
        ], [
            'honorPerJp' => 'Honor per JP',
            'menitPerJp' => 'Menit per JP',
            'transportPerKm' => 'Transport per km',
            'honorRapat' => 'Honor rapat',
            'honorPiket' => 'Honor piket',
            'potonganDonasi' => 'Potongan donasi',
        ]);

        TarifGaji::query()->updateOrCreate(['id' => 1], [
            'honor_per_jp' => (int) $validated['honorPerJp'],
            'menit_per_jp' => (int) $validated['menitPerJp'],
            'transport_per_km' => (int) $validated['transportPerKm'],
            'honor_rapat' => (int) $validated['honorRapat'],
            'honor_piket' => (int) $validated['honorPiket'],
            'potongan_donasi_per_anak' => (int) $validated['potonganDonasi'],
        ]);

        $this->muat();

        Notification::make()
            ->success()
            ->title('Tarif gaji tersimpan')
            ->body('Perhitungan gaji guru langsung memakai tarif terbaru.')
            ->send();
    }

    private function muat(): void
    {
        $settings = TarifGaji::current();

        $this->honorPerJp = $this->format($settings->honor_per_jp);
        $this->menitPerJp = $this->format($settings->menit_per_jp);
        $this->transportPerKm = $this->format($settings->transport_per_km);
        $this->honorRapat = $this->format($settings->honor_rapat);
        $this->honorPiket = $this->format($settings->honor_piket);
        $this->potonganDonasi = $this->format($settings->potongan_donasi_per_anak);
    }

    /** Tampilan angka dengan pemisah ribuan, misalnya 10.000. */
    private function format(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    /** Kembalikan isian berformat menjadi angka mentah sebelum divalidasi. */
    private function angka(string $value): string
    {
        return str_replace(['.', ' ', ','], '', trim($value));
    }
}
