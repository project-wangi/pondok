<?php

namespace App\Filament\Exports;

use App\Models\Guru;
use App\Models\Jabatan;
use App\Models\Kelas;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuruWorkbook
{
    /** @var list<string> */
    public const HEADERS = [
        'Nama',
        'Email',
        'Jenis Kelamin',
        'Agama',
        'Tempat Lahir',
        'Tanggal Lahir',
        'Jarak Rumah',
        'Alamat',
        'Jabatan',
        'Kelas Wali',
    ];

    /** @var list<string> */
    public const TEMPLATE_HEADERS = [
        'Nama',
        'Email',
        'Jenis Kelamin (L/P)',
        'Agama (lihat sheet Petunjuk)',
        'Tempat Lahir',
        'Tanggal Lahir (YYYY-MM-DD)',
        'Jarak Rumah (KM, 0-10)',
        'Alamat',
        'Jabatan (pisahkan dengan koma)',
        'Kelas Wali (hanya bila jabatan Wali Kelas)',
        'Kata Sandi (opsional untuk akun baru)',
    ];

    /** @param Collection<int, Guru> $gurus */
    public function download(Collection $gurus): StreamedResponse
    {
        $filename = 'data-guru-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($gurus): void {
            $this->write('php://output', $gurus);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Berkas contoh kosong: baris judul kolom + sheet petunjuk pilihan. */
    public function template(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $writer = new Writer(new Options);
            $writer->openToFile('php://output');

            try {
                $writer->getCurrentSheet()->setName('Data Guru');
                $writer->addRow(Row::fromValues(self::TEMPLATE_HEADERS, $this->headerStyle()));

                $writer->addNewSheetAndMakeItCurrent()->setName('Petunjuk');

                foreach ($this->petunjukRows() as $row) {
                    $writer->addRow(Row::fromValues($row));
                }
            } finally {
                $writer->close();
            }
        }, 'template-data-guru.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** @param Collection<int, Guru> $gurus */
    public function write(string $path, Collection $gurus): void
    {
        $writer = new Writer(new Options);
        $writer->openToFile($path);

        try {
            $writer->addRow($this->headerRow());

            foreach ($gurus as $guru) {
                $tanggalLahir = $guru->tanggal_lahir === null
                    ? ''
                    : CarbonImmutable::parse($guru->tanggal_lahir)->format('Y-m-d');

                $writer->addRow(Row::fromValues([
                    (string) ($guru->user?->name ?? ''),
                    (string) ($guru->user?->email ?? ''),
                    (string) ($guru->jenis_kelamin ?? ''),
                    (string) ($guru->agama ?? ''),
                    (string) ($guru->tempat_lahir ?? ''),
                    $tanggalLahir,
                    $guru->jarak_rumah === null ? '' : (string) $guru->jarak_rumah,
                    (string) ($guru->alamat ?? ''),
                    $guru->jabatans->pluck('nama_jabatan')->implode(', '),
                    (string) ($guru->kelasWali?->nama_kelas ?? ''),
                ]));
            }
        } finally {
            $writer->close();
        }
    }

    private function headerRow(): Row
    {
        return Row::fromValues(self::HEADERS, $this->headerStyle());
    }

    private function headerStyle(): Style
    {
        return (new Style)
            ->setFontBold()
            ->setCellAlignment(CellAlignment::CENTER);
    }

    /**
     * Isi sheet "Petunjuk": aturan pengisian dan daftar pilihan yang sah.
     *
     * @return list<list<string>>
     */
    private function petunjukRows(): array
    {
        $jabatan = Jabatan::query()->orderBy('nama_jabatan')->pluck('nama_jabatan')->all();
        $kelas = Kelas::query()->orderBy('nama_kelas')->pluck('nama_kelas')->all();

        $rows = [
            ['PETUNJUK PENGISIAN'],
            ['Isi data mulai baris ke-2 pada sheet "Data Guru". Jangan mengubah nama kolom.'],
            [],
            ['Kolom', 'Keterangan'],
            ['Nama', 'Wajib diisi. Nama akun guru.'],
            ['Email', 'Wajib diisi dan menjadi pencocok data. Email yang sudah terdaftar diperbarui.'],
            ['Jenis Kelamin', 'Pilih Laki-laki atau Perempuan (boleh disingkat L / P).'],
            ['Agama', 'Wajib untuk guru baru. Pilih dari daftar di bawah.'],
            ['Tempat Lahir', 'Opsional.'],
            ['Tanggal Lahir', 'Wajib untuk guru baru. Format YYYY-MM-DD atau DD/MM/YYYY.'],
            ['Jarak Rumah', 'Opsional, angka 0 sampai 10 kilometer.'],
            ['Alamat', 'Opsional.'],
            ['Jabatan', 'Opsional. Boleh lebih dari satu, pisahkan dengan koma. Nama harus ada di daftar.'],
            ['Kelas Wali', 'Wajib bila jabatan memuat Wali Kelas. Satu kelas hanya untuk satu guru.'],
            ['Kata Sandi', 'Opsional untuk akun baru. Kosongkan untuk kata sandi acak, lalu atur lewat menu Pengguna.'],
            [],
            ['PILIHAN AGAMA'],
            ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'],
            [],
            ['PILIHAN JABATAN'],
        ];

        if ($jabatan === []) {
            $rows[] = ['Belum ada jabatan. Tambahkan lewat menu Jabatan terlebih dahulu.'];
        }

        foreach ($jabatan as $nama) {
            $rows[] = [(string) $nama];
        }

        $rows[] = [];
        $rows[] = ['PILIHAN KELAS WALI'];

        if ($kelas === []) {
            $rows[] = ['Belum ada kelas. Tambahkan lewat menu Kelas terlebih dahulu.'];
        }

        foreach ($kelas as $nama) {
            $rows[] = [(string) $nama];
        }

        return $rows;
    }
}
