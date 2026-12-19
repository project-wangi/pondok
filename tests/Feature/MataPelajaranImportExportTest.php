<?php

use App\Filament\Exports\MataPelajaranWorkbook;
use App\Filament\Imports\MataPelajaranImporter;
use App\Filament\Resources\MataPelajarans\Pages\ListMataPelajarans;
use App\Models\MataPelajaran;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Spatie\Permission\Models\Permission;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
});

/** @return list<list<mixed>> */
function mapelSheetRows(string $path): array
{
    $sheets = mapelWorkbookSheets($path);

    return array_values($sheets)[0] ?? [];
}

/** @return array<string, list<list<mixed>>> */
function mapelWorkbookSheets(string $path): array
{
    $reader = new Reader;
    $reader->open($path);
    $sheets = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        $rows = [];

        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = array_map(fn ($cell): mixed => $cell->getValue(), $row->getCells());
        }

        $sheets[$sheet->getName()] = $rows;
    }

    $reader->close();

    return $sheets;
}

/** @param list<list<string>> $rows */
function mapelCsvFile(array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'mapel-import-').'.csv';
    $handle = fopen($path, 'w');

    foreach ($rows as $row) {
        fputcsv($handle, $row);
    }

    fclose($handle);

    return $path;
}

function mapelUser(string ...$permissions): User
{
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    return User::factory()->create()->givePermissionTo($permissions);
}

test('exports subject data with the same columns as the import format', function () {
    $mapel = MataPelajaran::query()->create([
        'kode_mapel' => 'MP001',
        'nama_mapel' => 'Fiqih',
        'unit' => 'MA',
        'kategori' => 'lisan',
    ]);

    $path = tempnam(sys_get_temp_dir(), 'mapel-export-').'.xlsx';
    app(MataPelajaranWorkbook::class)->write($path, new Collection([$mapel]));
    $rows = mapelSheetRows($path);
    unlink($path);

    expect($rows[0])->toBe(MataPelajaranWorkbook::HEADERS)
        ->and($rows[1])->toBe(['MP001', 'Fiqih', 'MA', 'Ujian Lisan']);
});

test('offers a template with guided headers and unit choices', function () {
    $this->actingAs(mapelUser('ViewAny:MataPelajaran'));

    $component = Livewire::test(ListMataPelajarans::class)
        ->callTableAction('unduhTemplateMapel')
        ->assertFileDownloaded('template-mata-pelajaran.xlsx');

    $path = tempnam(sys_get_temp_dir(), 'mapel-template-').'.xlsx';
    file_put_contents($path, base64_decode($component->effects['download']['content']));

    $sheets = mapelWorkbookSheets($path);
    unlink($path);

    $data = $sheets['Data Mata Pelajaran'];
    $petunjuk = collect($sheets['Petunjuk'])->flatten()->filter()->all();

    expect($data)->toHaveCount(1)
        ->and($data[0])->toBe(MataPelajaranWorkbook::TEMPLATE_HEADERS)
        ->and($petunjuk)->toContain('PETUNJUK PENGISIAN')
        ->and($petunjuk)->toContain('PILIHAN UNIT')
        ->and($petunjuk)->toContain('PILIHAN KATEGORI')
        ->and($petunjuk)->toContain('MA')
        ->and($petunjuk)->toContain('MTs');
});

test('imports new subjects and normalizes the unit', function () {
    $path = mapelCsvFile([
        MataPelajaranWorkbook::HEADERS,
        ['MP001', 'Fiqih', 'MA', 'Reguler'],
        ['', 'Bahasa Arab', '', ''],
        ['', 'Bahasa Arab', 'mts', 'Ujian Lisan'],
    ]);

    $hasil = app(MataPelajaranImporter::class)->import($path);
    unlink($path);

    expect($hasil['dibuat'])->toBe(3)
        ->and($hasil['jumlah_gagal'])->toBe(0);

    expect(MataPelajaran::query()->where('kode_mapel', 'MP001')->value('unit'))->toBe('MA')
        ->and(MataPelajaran::query()->where('nama_mapel', 'Bahasa Arab')->whereNull('unit')->value('kategori'))->toBe('reguler')
        ->and(MataPelajaran::query()->where('nama_mapel', 'Bahasa Arab')->where('unit', 'MTs')->value('kategori'))->toBe('lisan');
});

test('updates existing subjects matched by code or by name and unit', function () {
    MataPelajaran::query()->create([
        'kode_mapel' => 'MP001',
        'nama_mapel' => 'Fiqih Lama',
        'unit' => 'MA',
    ]);
    MataPelajaran::query()->create([
        'kode_mapel' => null,
        'nama_mapel' => 'Aqidah',
        'unit' => null,
    ]);

    $path = mapelCsvFile([
        MataPelajaranWorkbook::HEADERS,
        ['MP001', 'Fiqih Baru', 'MTs'],
        ['', 'aqidah', ''],
    ]);

    $hasil = app(MataPelajaranImporter::class)->import($path);
    unlink($path);

    expect($hasil['dibuat'])->toBe(0)
        ->and($hasil['diperbarui'])->toBe(2)
        ->and(MataPelajaran::query()->where('kode_mapel', 'MP001')->value('nama_mapel'))->toBe('Fiqih Baru')
        ->and(MataPelajaran::query()->where('kode_mapel', 'MP001')->value('unit'))->toBe('MTs')
        ->and(MataPelajaran::query()->count())->toBe(2);
});

test('skips invalid rows and reports why', function () {
    $path = mapelCsvFile([
        MataPelajaranWorkbook::HEADERS,
        ['', '', 'MA', 'Reguler'],
        ['', 'Unit Salah', 'SMP', 'Reguler'],
        ['', 'Kategori Salah', 'MA', 'Entah'],
        ['', 'Mapel Valid', 'MA', 'Reguler'],
    ]);

    $hasil = app(MataPelajaranImporter::class)->import($path);
    unlink($path);

    expect($hasil['dibuat'])->toBe(1)
        ->and($hasil['jumlah_gagal'])->toBe(3)
        ->and($hasil['gagal'][0])->toContain('Nama wajib')
        ->and($hasil['gagal'][1])->toContain('unit harus')
        ->and($hasil['gagal'][2])->toContain('kategori harus')
        ->and(MataPelajaran::query()->where('nama_mapel', 'Mapel Valid')->exists())->toBeTrue();
});

test('hides the upload action without create permission', function () {
    $this->actingAs(mapelUser('ViewAny:MataPelajaran'));

    Livewire::test(ListMataPelajarans::class)
        ->assertTableActionHidden('unggahDataMapel')
        ->assertTableActionVisible('unduhDataMapel');
});

test('imports subjects through the upload action', function () {
    $this->actingAs(mapelUser('ViewAny:MataPelajaran', 'Create:MataPelajaran'));

    $path = mapelCsvFile([
        MataPelajaranWorkbook::HEADERS,
        ['MP009', 'Tafsir', 'MA'],
    ]);

    Storage::disk('local')->put('import-mata-pelajaran/uji.csv', file_get_contents($path));
    unlink($path);

    Livewire::test(ListMataPelajarans::class)
        ->callTableAction('unggahDataMapel', data: ['berkas' => ['import-mata-pelajaran/uji.csv']]);

    expect(MataPelajaran::query()->where('kode_mapel', 'MP009')->exists())->toBeTrue()
        ->and(Storage::disk('local')->exists('import-mata-pelajaran/uji.csv'))->toBeFalse();
});
