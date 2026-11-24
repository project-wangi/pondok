<?php

namespace App\Filament\Imports;

use App\Models\Guru;
use App\Models\Jabatan;
use App\Models\Kelas;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ReaderInterface;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

class GuruImporter
{
    private const MAKS_GALAT = 50;

    /** @var list<string> */
    private const ADMIN_ROLES = ['admin', 'super_admin'];

    /** @var list<string> */
    private const AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

    /**
     * Baca berkas XLSX/CSV lalu buat atau perbarui data guru.
     *
     * Baris dicocokkan berdasarkan email akun. Email baru akan dibuatkan akun
     * pengguna, email yang sudah terdaftar akan diperbarui profil gurunya.
     *
     * Baris yang tidak valid dilewati tanpa membatalkan baris lainnya.
     *
     * @return array{dibuat: int, diperbarui: int, gagal: list<string>, jumlah_gagal: int}
     */
    public function import(string $path): array
    {
        $reader = $this->reader($path);
        $reader->open($path);

        $dibuat = 0;
        $diperbarui = 0;
        $gagal = [];
        $jumlahGagal = 0;
        $baris = 0;
        $kolom = [];
        $jabatan = $this->petaJabatan();
        $kelas = $this->petaKelas();
        $waliKelasId = $this->waliKelasId();

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $baris++;

                    $nilai = array_map(fn (Cell $cell): mixed => $this->nilaiSel($cell), $row->getCells());

                    if ($baris === 1) {
                        $kolom = $this->petaKolom($nilai);

                        continue;
                    }

                    if ($this->semuaKosong($nilai)) {
                        continue;
                    }

                    $hasil = $this->simpanBaris($nilai, $kolom, $jabatan, $kelas, $waliKelasId, $baris);

                    if (! $hasil['ok']) {
                        $jumlahGagal++;

                        if (count($gagal) < self::MAKS_GALAT) {
                            $gagal[] = $hasil['galat'];
                        }

                        continue;
                    }

                    $hasil['dibuat'] ? $dibuat++ : $diperbarui++;
                }

                break;
            }
        } finally {
            $reader->close();
        }

        return [
            'dibuat' => $dibuat,
            'diperbarui' => $diperbarui,
            'gagal' => $gagal,
            'jumlah_gagal' => $jumlahGagal,
        ];
    }

    private function reader(string $path): ReaderInterface
    {
        return str_ends_with(strtolower($path), '.xlsx') ? new XlsxReader : new CsvReader;
    }

    /** @return array<string, int> */
    private function petaJabatan(): array
    {
        return Jabatan::query()
            ->get(['id', 'nama_jabatan'])
            ->mapWithKeys(fn (Jabatan $jabatan): array => [
                mb_strtolower(trim((string) $jabatan->nama_jabatan)) => (int) $jabatan->id,
            ])
            ->all();
    }

    /** @return array<string, int> */
    private function petaKelas(): array
    {
        return Kelas::query()
            ->get(['id', 'nama_kelas'])
            ->mapWithKeys(fn (Kelas $kelas): array => [
                mb_strtolower(trim((string) $kelas->nama_kelas)) => (int) $kelas->id,
            ])
            ->all();
    }

    private function waliKelasId(): ?int
    {
        $jabatan = Jabatan::query()
            ->get(['id', 'nama_jabatan'])
            ->first(fn (Jabatan $item): bool => mb_strtolower(trim((string) $item->nama_jabatan)) === 'wali kelas');

        return $jabatan === null ? null : (int) $jabatan->id;
    }

    /**
     * @param  list<mixed>  $nilai
     * @return array<string, int>
     */
    private function petaKolom(array $nilai): array
    {
        $peta = [];

        foreach ($nilai as $index => $judul) {
            $kunci = mb_strtolower(trim((string) $judul));
            $kunci = trim((string) preg_replace('/\s*\([^)]*\)\s*$/u', '', $kunci));

            if ($kunci !== '') {
                $peta[$kunci] = $index;
            }
        }

        return $peta;
    }

    /**
     * @param  list<mixed>  $nilai
     * @param  array<string, int>  $kolom
     * @param  array<string, int>  $jabatan
     * @param  array<string, int>  $kelas
     * @return array{ok: true, dibuat: bool}|array{ok: false, galat: string}
     */
    private function simpanBaris(
        array $nilai,
        array $kolom,
        array $jabatan,
        array $kelas,
        ?int $waliKelasId,
        int $baris,
    ): array {
        $ambil = fn (string $judul): string => trim((string) ($nilai[$kolom[$judul] ?? -1] ?? ''));

        $nama = $ambil('nama');
        $label = $nama === '' ? "Baris {$baris}" : "Baris {$baris} ({$nama})";

        if ($nama === '') {
            return ['ok' => false, 'galat' => "{$label}: kolom Nama wajib diisi."];
        }

        $email = mb_strtolower($ambil('email'));

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'galat' => "{$label}: email tidak valid."];
        }

        $jenisKelaminRaw = $ambil('jenis kelamin');
        $jenisKelamin = $jenisKelaminRaw === '' ? null : $this->jenisKelamin($jenisKelaminRaw);

        if ($jenisKelaminRaw !== '' && $jenisKelamin === null) {
            return ['ok' => false, 'galat' => "{$label}: jenis kelamin harus Laki-laki atau Perempuan."];
        }

        $agamaRaw = $ambil('agama');
        $agama = $agamaRaw === '' ? null : $this->agama($agamaRaw);

        if ($agamaRaw !== '' && $agama === null) {
            return ['ok' => false, 'galat' => "{$label}: agama harus salah satu dari ".implode(', ', self::AGAMA).'.'];
        }

        try {
            $tanggalLahir = $this->tanggal($ambil('tanggal lahir'));
        } catch (Throwable) {
            return ['ok' => false, 'galat' => "{$label}: format tanggal harus YYYY-MM-DD atau DD/MM/YYYY."];
        }

        $jarakRaw = $ambil('jarak rumah');
        $jarak = null;

        if ($jarakRaw !== '') {
            if (! is_numeric($jarakRaw) || (float) $jarakRaw < 0 || (float) $jarakRaw > 10) {
                return ['ok' => false, 'galat' => "{$label}: jarak rumah harus angka 0 sampai 10."];
            }

            $jarak = (float) $jarakRaw;
        }

        $user = User::query()->where('email', $email)->first();
        $guru = $user?->guru()->first();

        if ($user !== null && $user->hasAnyRole(self::ADMIN_ROLES)) {
            return ['ok' => false, 'galat' => "{$label}: email {$email} milik akun admin."];
        }

        $dibuat = $guru === null;

        if ($dibuat && $tanggalLahir === null) {
            return ['ok' => false, 'galat' => "{$label}: tanggal lahir wajib diisi untuk guru baru."];
        }

        if ($dibuat && $jenisKelamin === null) {
            return ['ok' => false, 'galat' => "{$label}: jenis kelamin wajib diisi untuk guru baru."];
        }

        if ($dibuat && $agama === null) {
            return ['ok' => false, 'galat' => "{$label}: agama wajib diisi untuk guru baru."];
        }

        $kataSandi = $ambil('kata sandi');

        if ($user === null && $kataSandi !== '' && mb_strlen($kataSandi) < 8) {
            return ['ok' => false, 'galat' => "{$label}: kata sandi minimal 8 karakter."];
        }

        $adaKolomJabatan = array_key_exists('jabatan', $kolom);
        $jabatanIds = null;
        $kelasId = null;

        if ($adaKolomJabatan) {
            $jabatanIds = [];
            $wali = false;

            foreach (preg_split('/[,;]+/u', $ambil('jabatan')) ?: [] as $bagian) {
                $kunci = mb_strtolower(trim($bagian));

                if ($kunci === '') {
                    continue;
                }

                if (! isset($jabatan[$kunci])) {
                    return ['ok' => false, 'galat' => "{$label}: jabatan \"{$bagian}\" belum terdaftar."];
                }

                $id = $jabatan[$kunci];
                $jabatanIds[$id] = $id;

                if ($id === $waliKelasId) {
                    $wali = true;
                }
            }

            $jabatanIds = array_values($jabatanIds);

            $kelasWali = $ambil('kelas wali');

            if ($wali && $kelasWali === '') {
                return ['ok' => false, 'galat' => "{$label}: kelas wali wajib diisi untuk jabatan Wali Kelas."];
            }

            if (! $wali && $kelasWali !== '') {
                return ['ok' => false, 'galat' => "{$label}: kelas wali hanya boleh diisi untuk jabatan Wali Kelas."];
            }

            if ($kelasWali !== '') {
                $kunciKelas = mb_strtolower($kelasWali);

                if (! isset($kelas[$kunciKelas])) {
                    return ['ok' => false, 'galat' => "{$label}: kelas \"{$kelasWali}\" belum terdaftar."];
                }

                $kelasId = $kelas[$kunciKelas];

                $sudahDipakai = Guru::query()
                    ->where('kelas_id', $kelasId)
                    ->when($guru !== null, fn ($query) => $query->whereKeyNot($guru->id))
                    ->exists();

                if ($sudahDipakai) {
                    return ['ok' => false, 'galat' => "{$label}: kelas {$kelasWali} sudah menjadi wali kelas guru lain."];
                }
            }
        }

        $atribut = [];

        if ($jenisKelamin !== null) {
            $atribut['jenis_kelamin'] = $jenisKelamin;
        }

        if ($agama !== null) {
            $atribut['agama'] = $agama;
        }

        if (array_key_exists('tempat lahir', $kolom)) {
            $atribut['tempat_lahir'] = $this->nullable($ambil('tempat lahir'));
        }

        if ($tanggalLahir !== null) {
            $atribut['tanggal_lahir'] = $tanggalLahir->format('Y-m-d');
        }

        if (array_key_exists('alamat', $kolom)) {
            $atribut['alamat'] = $this->nullable($ambil('alamat'));
        }

        if ($jarakRaw !== '' || $dibuat) {
            $atribut['jarak_rumah'] = $jarak;
        }

        if ($adaKolomJabatan) {
            $atribut['kelas_id'] = $kelasId;
        }

        try {
            $dibuat = DB::transaction(function () use ($user, $guru, $nama, $email, $kataSandi, $atribut, $jabatanIds, $dibuat): bool {
                if ($user === null) {
                    $user = User::query()->create([
                        'name' => $nama,
                        'email' => $email,
                        'password' => $kataSandi !== '' ? $kataSandi : Str::password(12, symbols: false),
                    ]);
                } else {
                    $user->update(['name' => $nama]);
                }

                if ($guru === null) {
                    $guru = Guru::query()->create([
                        'user_id' => $user->id,
                        ...$atribut,
                    ]);
                } else {
                    $guru->update($atribut);
                }

                if (is_array($jabatanIds)) {
                    $guru->jabatans()->sync($jabatanIds);
                }

                return $dibuat;
            });

            return ['ok' => true, 'dibuat' => $dibuat];
        } catch (Throwable $exception) {
            report($exception);

            return ['ok' => false, 'galat' => "{$label}: data gagal disimpan."];
        }
    }

    private function jenisKelamin(string $nilai): ?string
    {
        return match (mb_strtolower(trim($nilai))) {
            'l', 'lk', 'laki-laki', 'laki laki', 'pria' => 'laki-laki',
            'p', 'pr', 'perempuan', 'wanita' => 'perempuan',
            default => null,
        };
    }

    private function agama(string $nilai): ?string
    {
        foreach (self::AGAMA as $agama) {
            if (mb_strtolower($agama) === mb_strtolower(trim($nilai))) {
                return $agama;
            }
        }

        return null;
    }

    private function tanggal(string $nilai): ?CarbonImmutable
    {
        if ($nilai === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $tanggal = CarbonImmutable::createFromFormat($format, $nilai);

            if ($tanggal !== false) {
                return $tanggal->startOfDay();
            }
        }

        return CarbonImmutable::parse($nilai);
    }

    private function nullable(string $nilai): ?string
    {
        return $nilai === '' ? null : $nilai;
    }

    /** @param list<mixed> $nilai */
    private function semuaKosong(array $nilai): bool
    {
        foreach ($nilai as $sel) {
            if (trim((string) $sel) !== '') {
                return false;
            }
        }

        return true;
    }

    private function nilaiSel(Cell $cell): mixed
    {
        $nilai = $cell->getValue();

        if ($nilai instanceof \DateTimeInterface) {
            return $nilai->format('Y-m-d');
        }

        if (is_float($nilai) && floor($nilai) === $nilai) {
            return (string) (int) $nilai;
        }

        return $nilai;
    }
}
