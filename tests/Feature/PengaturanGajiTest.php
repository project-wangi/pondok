<?php

use App\Filament\Pages\GajiGuru;
use App\Filament\Pages\PengaturanGaji;
use App\Filament\Pages\SlipGaji;
use App\Models\AbsenPeminatan;
use App\Models\Jabatan;
use App\Models\JenisPeminatan;
use App\Models\PengaturanGaji as TarifGaji;
use App\Models\User;
use Database\Factories\AbsenPiketFactory;
use Database\Factories\AbsenRapatFactory;
use Database\Factories\DonasiFactory;
use Database\Factories\GuruFactory;
use Database\Factories\JadwalPelajaranFactory;
use Database\Factories\KelasFactory;
use Database\Factories\MuridFactory;
use Database\Factories\PresensiMuridFactory;
use Database\Factories\SesiMengajarFactory;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
});

function tarifGajiAdmin(): User
{
    return adminPanelUser('View:PengaturanGaji');
}

test('uses the default rates before any setting is saved', function () {
    $tarif = TarifGaji::current();

    expect($tarif->honor_per_jp)->toBe(10000)
        ->and($tarif->menit_per_jp)->toBe(40)
        ->and($tarif->transport_per_km)->toBe(1000)
        ->and($tarif->honor_rapat)->toBe(20000)
        ->and($tarif->honor_piket)->toBe(10000)
        ->and($tarif->potongan_donasi_per_anak)->toBe(50000)
        ->and(TarifGaji::query()->count())->toBe(0);
});

test('restricts the rate page to the settings permission', function () {
    $teacher = GuruFactory::new()->create();
    $this->actingAs($teacher->user);

    Livewire::test(PengaturanGaji::class)->assertForbidden();

    $this->actingAs(tarifGajiAdmin());

    Livewire::test(PengaturanGaji::class)->assertOk();
});

test('saves the configured rates', function () {
    $this->actingAs(tarifGajiAdmin());

    Livewire::test(PengaturanGaji::class)
        ->assertSet('honorPerJp', '10.000')
        ->assertSet('menitPerJp', '40')
        ->set('honorPerJp', '15.000')
        ->set('menitPerJp', '45')
        ->set('transportPerKm', '1.500')
        ->set('honorRapat', '25.000')
        ->set('honorPiket', '12.000')
        ->set('potonganDonasi', '40.000')
        ->call('simpan')
        ->assertHasNoErrors()
        ->assertNotified('Tarif gaji tersimpan');

    $this->assertDatabaseHas('pengaturan_gaji', [
        'id' => 1,
        'honor_per_jp' => 15000,
        'menit_per_jp' => 45,
        'transport_per_km' => 1500,
        'honor_rapat' => 25000,
        'honor_piket' => 12000,
        'potongan_donasi_per_anak' => 40000,
    ]);
});

test('rejects invalid rates', function (string $field, string $value, string $message) {
    $this->actingAs(tarifGajiAdmin());

    Livewire::test(PengaturanGaji::class)
        ->set($field, $value)
        ->call('simpan')
        ->assertHasErrors([$field])
        ->assertSee($message);

    expect(TarifGaji::query()->count())->toBe(0);
})->with([
    'honor negatif' => ['honorPerJp', '-1', 'Honor per JP tidak boleh negatif.'],
    'menit nol' => ['menitPerJp', '0', 'Menit per JP harus antara 1 dan 600.'],
    'transport negatif' => ['transportPerKm', '-100', 'Transport per km tidak boleh negatif.'],
    'rapat negatif' => ['honorRapat', '-1', 'Honor rapat tidak boleh negatif.'],
    'piket negatif' => ['honorPiket', '-1', 'Honor piket tidak boleh negatif.'],
    'donasi negatif' => ['potonganDonasi', '-1', 'Potongan donasi tidak boleh negatif.'],
]);

test('salary calculation uses the configured rates', function () {
    $guru = GuruFactory::new()->create(['jarak_rumah' => 10]);
    $guru->user->update(['name' => 'Ust. Uji']);

    $schedule = JadwalPelajaranFactory::new()->create([
        'guru_id' => $guru->id,
        'jam_mulai' => '07:00:00',
        'jam_selesai' => '08:20:00',
    ]);

    $student = MuridFactory::new()->create();
    $session = SesiMengajarFactory::new()->create([
        'jadwal_pelajaran_id' => $schedule->id,
        'tanggal' => '2026-10-05',
    ]);
    PresensiMuridFactory::new()->create([
        'sesi_mengajar_id' => $session->id,
        'murid_id' => $student->id,
    ]);

    AbsenPiketFactory::new()->create([
        'guru_id' => $guru->id,
        'kelas_id' => KelasFactory::new()->create()->id,
        'tanggal' => '2026-10-06',
    ]);
    AbsenRapatFactory::new()->create(['guru_id' => $guru->id, 'tanggal' => '2026-10-07']);

    $tahfizh = JenisPeminatan::create(['nama_peminatan' => "Tahfizh Al-Qur'an", 'nominal' => 100000]);
    AbsenPeminatan::create([
        'jenis_peminatan_id' => $tahfizh->id,
        'guru_id' => $guru->id,
        'pencatat_id' => $guru->user_id,
        'revisi' => 1,
        'tanggal' => '2026-10-08',
        'jam_mulai' => '15:30:00',
        'jam_selesai' => '17:00:00',
        'nama_guru' => 'Ust. Uji',
        'nama_peminatan' => $tahfizh->nama_peminatan,
        'dicatat_pada' => now(),
    ]);

    $guru->jabatans()->attach(Jabatan::create(['nama_jabatan' => 'Wali Kelas', 'gaji' => 500000])->id);
    DonasiFactory::new()->create(['guru_id' => $guru->id, 'tanggal' => '2026-10-09', 'jumlah_anak' => 2]);

    TarifGaji::query()->create([
        'id' => 1,
        'honor_per_jp' => 20000,
        'menit_per_jp' => 40,
        'transport_per_km' => 2500,
        'honor_rapat' => 30000,
        'honor_piket' => 40000,
        'potongan_donasi_per_anak' => 60000,
    ]);

    $rincian = GajiGuru::rincianGuru($guru, 10, 2026);

    expect($rincian['jp'])->toBe(2.0)
        ->and($rincian['hari_hadir'])->toBe(4)
        ->and($rincian['mengajar'])->toBe(40000)
        ->and($rincian['transport'])->toBe(100000)
        ->and($rincian['jabatan'])->toBe(500000)
        ->and($rincian['rapat'])->toBe(30000)
        ->and($rincian['peminatan'])->toBe(100000)
        ->and($rincian['piket'])->toBe(40000)
        ->and($rincian['donasi'])->toBe(120000)
        ->and($rincian['total'])->toBe(690000);

    $komponen = collect(SlipGaji::komponenRincian($rincian)['komponen'])->keyBy('label');

    expect($komponen['Mengajar']['rincian'])->toBe('2 JP × Rp20.000')
        ->and($komponen['Transport']['rincian'])->toBe('10 km × Rp2.500 × 4 hari hadir')
        ->and($komponen['Rapat']['rincian'])->toBe('1 rapat × Rp30.000')
        ->and($komponen['Piket']['rincian'])->toBe('1 hari × Rp40.000')
        ->and($komponen['Potongan Donasi']['rincian'])->toBe('2 anak × Rp60.000');
});

test('donation nominal follows the configured deduction', function () {
    $guru = GuruFactory::new()->create();
    $donasi = DonasiFactory::new()->create(['guru_id' => $guru->id, 'jumlah_anak' => 3]);

    TarifGaji::query()->create([
        'id' => 1,
        'honor_per_jp' => 10000,
        'menit_per_jp' => 40,
        'transport_per_km' => 1000,
        'honor_rapat' => 20000,
        'honor_piket' => 10000,
        'potongan_donasi_per_anak' => 75000,
    ]);

    expect($donasi->fresh()->nominal)->toBe(225000);
});
