<?php

use App\Filament\Exports\GuruWorkbook;
use App\Filament\Imports\GuruImporter;
use App\Filament\Resources\Gurus\Pages\ListGurus;
use App\Models\Guru;
use App\Models\Jabatan;
use App\Models\User;
use Database\Factories\GuruFactory;
use Database\Factories\KelasFactory;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
function guruSheetRows(string $path): array
{
    $sheets = guruWorkbookSheets($path);

    return array_values($sheets)[0] ?? [];
}

/** @return array<string, list<list<mixed>>> */
function guruWorkbookSheets(string $path): array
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
function guruCsvFile(array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'guru-import-').'.csv';
    $handle = fopen($path, 'w');

    foreach ($rows as $row) {
        fputcsv($handle, $row);
    }

    fclose($handle);

    return $path;
}

function guruUser(string ...$permissions): User
{
    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    return User::factory()->create()->givePermissionTo($permissions);
}

function guruJabatan(string $name): Jabatan
{
    return Jabatan::query()->create(['nama_jabatan' => $name, 'gaji' => 0]);
}

test('exports teacher data with the same columns as the import format', function () {
    $wali = guruJabatan('Wali Kelas');
    $kelas = KelasFactory::new()->create(['nama_kelas' => 'VII']);
    $user = User::factory()->create(['name' => 'Ustadz Ahmad', 'email' => 'ahmad@example.test']);
    $guru = GuruFactory::new()->create([
        'user_id' => $user->id,
        'agama' => 'Islam',
        'tempat_lahir' => 'Bojonegoro',
        'tanggal_lahir' => '1990-01-02',
        'jarak_rumah' => 3,
        'alamat' => 'Jl. Contoh',
        'jenis_kelamin' => 'laki-laki',
        'kelas_id' => $kelas->id,
    ]);
    $guru->jabatans()->attach($wali);

    $path = tempnam(sys_get_temp_dir(), 'guru-export-').'.xlsx';
    app(GuruWorkbook::class)->write($path, new Collection([$guru->fresh(['user', 'jabatans', 'kelasWali'])]));
    $rows = guruSheetRows($path);
    unlink($path);

    expect($rows[0])->toBe(GuruWorkbook::HEADERS)
        ->and($rows[1][0])->toBe('Ustadz Ahmad')
        ->and($rows[1][1])->toBe('ahmad@example.test')
        ->and($rows[1][2])->toBe('laki-laki')
        ->and($rows[1][3])->toBe('Islam')
        ->and($rows[1][5])->toBe('1990-01-02')
        ->and((float) $rows[1][6])->toBe(3.0)
        ->and($rows[1][8])->toBe('Wali Kelas')
        ->and($rows[1][9])->toBe('VII');
});

test('imports new teachers and creates their accounts', function () {
    $wali = guruJabatan('Wali Kelas');
    guruJabatan('Bendahara');
    $kelas = KelasFactory::new()->create(['nama_kelas' => 'VII']);

    $headers = GuruWorkbook::TEMPLATE_HEADERS;
    $row = array_fill(0, count($headers), '');
    $isi = function (string $header, string $value) use (&$row, $headers): void {
        $row[(int) array_search($header, $headers, true)] = $value;
    };

    $isi('Nama', 'Ustadz Baru');
    $isi('Email', 'baru@example.test');
    $isi('Jenis Kelamin (L/P)', 'L');
    $isi('Agama (lihat sheet Petunjuk)', 'Islam');
    $isi('Tempat Lahir', 'Bojonegoro');
    $isi('Tanggal Lahir (YYYY-MM-DD)', '1990-01-02');
    $isi('Jarak Rumah (KM, 0-10)', '3');
    $isi('Alamat', 'Jl. Baru');
    $isi('Jabatan (pisahkan dengan koma)', 'Wali Kelas, Bendahara');
    $isi('Kelas Wali (hanya bila jabatan Wali Kelas)', 'VII');
    $isi('Kata Sandi (opsional untuk akun baru)', 'rahasia123');

    $path = guruCsvFile([$headers, $row]);
    $hasil = app(GuruImporter::class)->import($path);
    unlink($path);

    expect($hasil['dibuat'])->toBe(1)
        ->and($hasil['jumlah_gagal'])->toBe(0);

    $user = User::query()->where('email', 'baru@example.test')->firstOrFail();
    $guru = $user->guru()->firstOrFail();

    expect($user->name)->toBe('Ustadz Baru')
        ->and(Hash::check('rahasia123', $user->password))->toBeTrue()
        ->and($user->hasRole('guru'))->toBeTrue()
        ->and($user->hasRole('wali_kelas'))->toBeTrue()
        ->and($guru->jenis_kelamin)->toBe('laki-laki')
        ->and($guru->agama)->toBe('Islam')
        ->and($guru->tanggal_lahir)->toBe('1990-01-02')
        ->and((float) $guru->jarak_rumah)->toBe(3.0)
        ->and($guru->kelas_id)->toBe($kelas->id)
        ->and($guru->jabatans->pluck('nama_jabatan')->sort()->values()->all())->toBe(['Bendahara', 'Wali Kelas'])
        ->and($guru->jabatans->pluck('id'))->toContain($wali->id);
});

test('updates existing teachers matched by email', function () {
    $bendahara = guruJabatan('Bendahara');
    $user = User::factory()->create(['name' => 'Nama Lama', 'email' => 'lama@example.test']);
    $guru = GuruFactory::new()->create([
        'user_id' => $user->id,
        'agama' => 'Islam',
        'tanggal_lahir' => '1985-05-05',
        'jenis_kelamin' => 'laki-laki',
    ]);
    $guru->jabatans()->attach($bendahara);

    $path = guruCsvFile([
        GuruWorkbook::HEADERS,
        ['Nama Baru', 'lama@example.test', '', '', '', '', '', '', 'Bendahara', ''],
    ]);

    $hasil = app(GuruImporter::class)->import($path);
    unlink($path);

    $guru->refresh();

    expect($hasil['dibuat'])->toBe(0)
        ->and($hasil['diperbarui'])->toBe(1)
        ->and($guru->user->name)->toBe('Nama Baru')
        ->and($guru->agama)->toBe('Islam')
        ->and($guru->tanggal_lahir)->toBe('1985-05-05')
        ->and($guru->jabatans->pluck('nama_jabatan')->all())->toBe(['Bendahara']);
});

test('skips invalid teacher rows and reports why', function () {
    guruJabatan('Wali Kelas');
    guruJabatan('Bendahara');
    $kelas = KelasFactory::new()->create(['nama_kelas' => 'VII']);
    GuruFactory::new()->create(['kelas_id' => $kelas->id]);

    $path = guruCsvFile([
        GuruWorkbook::HEADERS,
        ['Nama A', 'bukan-email', 'L', 'Islam', '', '2000-01-01', '', '', '', ''],
        ['Nama B', 'b@example.test', 'X', 'Islam', '', '2000-01-01', '', '', '', ''],
        ['Nama C', 'c@example.test', 'L', 'Kristen Advent', '', '2000-01-01', '', '', '', ''],
        ['Nama D', 'd@example.test', 'L', 'Islam', '', '2000-01-01', '', '', 'Jabatan Aneh', ''],
        ['Nama E', 'e@example.test', 'L', 'Islam', '', '2000-01-01', '', '', 'Wali Kelas', 'VII'],
        ['Nama F', 'f@example.test', 'L', 'Islam', '', '2000-01-01', '', '', 'Bendahara', 'VII'],
        ['Nama G', 'g@example.test', 'L', 'Islam', '', '', '', '', '', ''],
        ['Nama Valid', 'valid@example.test', 'L', 'Islam', '', '2000-01-01', '', '', 'Bendahara', ''],
    ]);

    $hasil = app(GuruImporter::class)->import($path);
    unlink($path);

    expect($hasil['dibuat'])->toBe(1)
        ->and($hasil['jumlah_gagal'])->toBe(7)
        ->and($hasil['gagal'][0])->toContain('email tidak valid')
        ->and($hasil['gagal'][1])->toContain('jenis kelamin')
        ->and($hasil['gagal'][2])->toContain('agama')
        ->and($hasil['gagal'][3])->toContain('jabatan')
        ->and($hasil['gagal'][4])->toContain('sudah menjadi wali kelas')
        ->and($hasil['gagal'][5])->toContain('hanya boleh diisi untuk jabatan Wali Kelas')
        ->and($hasil['gagal'][6])->toContain('tanggal lahir wajib')
        ->and(User::query()->where('email', 'valid@example.test')->exists())->toBeTrue();
});

test('offers a teacher template with guided headers and choices', function () {
    $this->actingAs(guruUser('ViewAny:Guru'));
    guruJabatan('Wali Kelas');
    KelasFactory::new()->create(['nama_kelas' => 'VII']);

    $component = Livewire::test(ListGurus::class)
        ->callTableAction('unduhTemplateGuru')
        ->assertFileDownloaded('template-data-guru.xlsx');

    $path = tempnam(sys_get_temp_dir(), 'guru-template-').'.xlsx';
    file_put_contents($path, base64_decode($component->effects['download']['content']));

    $sheets = guruWorkbookSheets($path);
    unlink($path);

    $data = $sheets['Data Guru'];
    $petunjuk = collect($sheets['Petunjuk'])->flatten()->filter()->all();

    expect($data)->toHaveCount(1)
        ->and($data[0])->toBe(GuruWorkbook::TEMPLATE_HEADERS)
        ->and($petunjuk)->toContain('PETUNJUK PENGISIAN')
        ->and($petunjuk)->toContain('PILIHAN AGAMA')
        ->and($petunjuk)->toContain('PILIHAN JABATAN')
        ->and($petunjuk)->toContain('Wali Kelas')
        ->and($petunjuk)->toContain('VII');
});

test('hides the upload action without create permission', function () {
    $this->actingAs(guruUser('ViewAny:Guru'));

    Livewire::test(ListGurus::class)
        ->assertTableActionHidden('unggahDataGuru')
        ->assertTableActionVisible('unduhDataGuru');
});

test('imports teachers through the upload action', function () {
    $this->actingAs(guruUser('ViewAny:Guru', 'Create:Guru'));

    $path = guruCsvFile([
        GuruWorkbook::HEADERS,
        ['Ustadz Unggah', 'unggah@example.test', 'P', 'Islam', '', '1995-05-05', '', '', '', ''],
    ]);

    Storage::disk('local')->put('import-guru/uji.csv', file_get_contents($path));
    unlink($path);

    Livewire::test(ListGurus::class)
        ->callTableAction('unggahDataGuru', data: ['berkas' => ['import-guru/uji.csv']]);

    expect(Guru::query()->whereHas('user', fn ($query) => $query->where('email', 'unggah@example.test'))->exists())->toBeTrue()
        ->and(Storage::disk('local')->exists('import-guru/uji.csv'))->toBeFalse();
});
