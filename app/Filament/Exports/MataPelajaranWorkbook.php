<?php

namespace App\Filament\Exports;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use Illuminate\Database\Eloquent\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MataPelajaranWorkbook
{
    /** @var list<string> */
    public const HEADERS = [
        'Kode',
        'Nama',
        'Unit',
        'Kategori',
    ];

    /** @var list<string> */
    public const TEMPLATE_HEADERS = [
        'Kode',
        'Nama',
        'Unit (MA/MTs, kosong = semua)',
        'Kategori (Reguler/Ujian Lisan)',
    ];

    /** @param Collection<int, MataPelajaran> $mapels */
    public function download(Collection $mapels): StreamedResponse
    {
        $filename = 'data-mata-pelajaran-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($mapels): void {
            $this->write('php://output', $mapels);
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
                $writer->getCurrentSheet()->setName('Data Mata Pelajaran');
                $writer->addRow(Row::fromValues(self::TEMPLATE_HEADERS, $this->headerStyle()));

                $writer->addNewSheetAndMakeItCurrent()->setName('Petunjuk');

                foreach ($this->petunjukRows() as $row) {
                    $writer->addRow(Row::fromValues($row));
                }
            } finally {
                $writer->close();
            }
        }, 'template-mata-pelajaran.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** @param Collection<int, MataPelajaran> $mapels */
    public function write(string $path, Collection $mapels): void
    {
        $writer = new Writer(new Options);
        $writer->openToFile($path);

        try {
            $writer->addRow($this->headerRow());

            foreach ($mapels as $mapel) {
                $writer->addRow(Row::fromValues([
                    (string) ($mapel->kode_mapel ?? ''),
                    (string) $mapel->nama_mapel,
                    (string) ($mapel->unit ?? ''),
                    MataPelajaran::KATEGORI[$mapel->kategori ?? 'reguler'] ?? (string) ($mapel->kategori ?? ''),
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
        return [
            ['PETUNJUK PENGISIAN'],
            ['Isi data mulai baris ke-2 pada sheet "Data Mata Pelajaran". Jangan mengubah nama kolom.'],
            [],
            ['Kolom', 'Keterangan'],
            ['Kode', 'Opsional dan harus unik. Jika kode sudah terdaftar, datanya diperbarui.'],
            ['Nama', 'Wajib diisi. Tanpa kode, pencocokan memakai Nama + Unit.'],
            ['Unit', 'Pilih MA atau MTs. Kosongkan bila mata pelajaran berlaku untuk semua unit.'],
            ['Kategori', 'Pilih Reguler atau Ujian Lisan. Kosong berarti Reguler.'],
            [],
            ['PILIHAN UNIT'],
            array_values(Kelas::UNITS),
            [],
            ['PILIHAN KATEGORI'],
            array_values(MataPelajaran::KATEGORI),
        ];
    }
}
