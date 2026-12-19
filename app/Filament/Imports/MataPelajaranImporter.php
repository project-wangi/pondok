<?php

namespace App\Filament\Imports;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ReaderInterface;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

class MataPelajaranImporter
{
    private const MAKS_GALAT = 50;

    /**
     * Baca berkas XLSX/CSV lalu buat atau perbarui mata pelajaran.
     *
     * Baris dicocokkan berdasarkan kode: kode yang sudah ada diperbarui.
     * Bila kode kosong, pencocokan memakai nama + unit.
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

                    $hasil = $this->simpanBaris($nilai, $kolom, $baris);

                    if (! $hasil['ok']) {
                        $jumlahGagal++;

                        if (count($gagal) < self::MAKS_GALAT) {
                            $gagal[] = $hasil['galat'];
                        }

                        continue;
                    }

                    $hasil['diperbarui'] ? $diperbarui++ : $dibuat++;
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
     * @return array{ok: true, diperbarui: bool}|array{ok: false, galat: string}
     */
    private function simpanBaris(array $nilai, array $kolom, int $baris): array
    {
        $ambil = fn (string $judul): string => trim((string) ($nilai[$kolom[$judul] ?? -1] ?? ''));

        $nama = $ambil('nama');
        $label = $nama === '' ? "Baris {$baris}" : "Baris {$baris} ({$nama})";

        if ($nama === '') {
            return ['ok' => false, 'galat' => "{$label}: kolom Nama wajib diisi."];
        }

        $unit = $this->unit($ambil('unit'));

        if ($unit === false) {
            return ['ok' => false, 'galat' => "{$label}: unit harus MA, MTs, atau dikosongkan."];
        }

        $kategori = $this->kategori($ambil('kategori'));

        if ($kategori === null) {
            return ['ok' => false, 'galat' => "{$label}: kategori harus Reguler atau Ujian Lisan."];
        }

        $kode = $ambil('kode');
        $mapel = $this->cariMapel($kode, $nama, $unit, $kategori);

        if ($kode !== '' && $this->kodeDipakai($kode, $mapel)) {
            return ['ok' => false, 'galat' => "{$label}: kode {$kode} sudah dipakai mata pelajaran lain."];
        }

        $atribut = [
            'kode_mapel' => $kode === '' ? null : $kode,
            'nama_mapel' => $nama,
            'unit' => $unit,
            'kategori' => $kategori,
        ];

        try {
            if ($mapel !== null) {
                $mapel->update($atribut);

                return ['ok' => true, 'diperbarui' => true];
            }

            MataPelajaran::query()->create($atribut);

            return ['ok' => true, 'diperbarui' => false];
        } catch (Throwable $exception) {
            report($exception);

            return ['ok' => false, 'galat' => "{$label}: data gagal disimpan."];
        }
    }

    private function cariMapel(string $kode, string $nama, ?string $unit, string $kategori): ?MataPelajaran
    {
        if ($kode !== '') {
            $mapel = MataPelajaran::query()->where('kode_mapel', $kode)->first();

            if ($mapel !== null) {
                return $mapel;
            }
        }

        return MataPelajaran::query()
            ->whereRaw('lower(nama_mapel) = ?', [mb_strtolower($nama)])
            ->when($unit === null, fn ($query) => $query->whereNull('unit'), fn ($query) => $query->where('unit', $unit))
            ->where('kategori', $kategori)
            ->first();
    }

    private function kodeDipakai(string $kode, ?MataPelajaran $mapel): bool
    {
        return MataPelajaran::query()
            ->where('kode_mapel', $kode)
            ->when($mapel !== null, fn ($query) => $query->whereKeyNot($mapel->id))
            ->exists();
    }

    /** @return string|null|false Null berarti semua unit, false berarti nilai tidak sah. */
    private function unit(string $nilai): string|null|false
    {
        return match (mb_strtolower(trim($nilai))) {
            '' => null,
            'ma' => Kelas::UNIT_MA,
            'mts' => Kelas::UNIT_MTS,
            default => false,
        };
    }

    private function kategori(string $nilai): ?string
    {
        return match (mb_strtolower(trim($nilai))) {
            '', 'reguler' => 'reguler',
            'lisan', 'ujian lisan', 'ujian_lisan' => 'lisan',
            default => null,
        };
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
