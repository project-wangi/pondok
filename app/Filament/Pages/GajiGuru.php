<?php

namespace App\Filament\Pages;

use App\Filament\Exports\GajiGuruWorkbook;
use App\Models\AbsenGuru;
use App\Models\AbsenPeminatan;
use App\Models\AbsenPiket;
use App\Models\AbsenRapat;
use App\Models\Donasi;
use App\Models\Guru;
use App\Models\Jabatan;
use App\Models\PengaturanGaji;
use App\Models\SesiMengajar;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class GajiGuru extends Page
{
    /** @var array<int, string> */
    public const BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Gaji Guru';

    protected static ?string $title = 'Gaji Guru';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'gaji-guru';

    protected string $view = 'filament.pages.gaji-guru';

    public int $bulan = 1;

    public int $tahun = 2026;

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->can('View:GajiGuru') ?? false;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $now = CarbonImmutable::now();
        $this->bulan = $now->month;
        $this->tahun = $now->year;
    }

    public function updatedBulan(mixed $value): void
    {
        $this->bulan = min(12, max(1, (int) $value));
    }

    public function updatedTahun(mixed $value): void
    {
        $this->tahun = min(2100, max(2000, (int) $value));
    }

    public function ekspor(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        return app(GajiGuruWorkbook::class)->download($this->rekap());
    }

    /**
     * Ringkasan gaji seluruh guru pada bulan terpilih.
     *
     * @return array{periode: string, rows: list<array<string, mixed>>, totals: array<string, int>}
     */
    public function rekap(): array
    {
        abort_unless(static::canAccess(), 403);

        $start = CarbonImmutable::create($this->tahun, $this->bulan, 1)->startOfMonth();
        $from = $start->toDateString();
        $until = $start->addMonth()->toDateString();

        $tarif = PengaturanGaji::current();
        $menitPerJp = $tarif->menitPerJp();

        $teachingMinutes = [];

        SesiMengajar::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->whereNotNull('guru_id')
            ->whereHas('presensiMurids')
            ->get(['guru_id', 'jam_mulai', 'jam_selesai'])
            ->each(function (SesiMengajar $session) use (&$teachingMinutes): void {
                $minutes = self::sessionMinutes($session->jam_mulai, $session->jam_selesai);

                if ($minutes > 0) {
                    $teachingMinutes[$session->guru_id] = ($teachingMinutes[$session->guru_id] ?? 0) + $minutes;
                }
            });

        $attendanceDates = self::attendanceDates($from, $until);

        $meetingCounts = AbsenRapat::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->whereNotNull('guru_id')
            ->selectRaw('guru_id, count(*) as total')
            ->groupBy('guru_id')
            ->pluck('total', 'guru_id')
            ->all();

        $picketCounts = AbsenPiket::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->whereNotNull('guru_id')
            ->selectRaw('guru_id, count(distinct tanggal) as total')
            ->groupBy('guru_id')
            ->pluck('total', 'guru_id')
            ->all();

        $donationChildren = Donasi::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->whereNotNull('guru_id')
            ->selectRaw('guru_id, sum(jumlah_anak) as total')
            ->groupBy('guru_id')
            ->pluck('total', 'guru_id')
            ->all();

        $positionTotals = DB::table('guru_jabatan')
            ->join('jabatans', 'jabatans.id', '=', 'guru_jabatan.jabatan_id')
            ->selectRaw('guru_jabatan.guru_id as guru_id, sum(jabatans.gaji) as total')
            ->groupBy('guru_jabatan.guru_id')
            ->pluck('total', 'guru_id')
            ->all();

        $specializationTotals = DB::table('absen_peminatans')
            ->join('jenis_peminatans', 'jenis_peminatans.id', '=', 'absen_peminatans.jenis_peminatan_id')
            ->where('absen_peminatans.tanggal', '>=', $from)
            ->where('absen_peminatans.tanggal', '<', $until)
            ->selectRaw('absen_peminatans.guru_id as guru_id, sum(jenis_peminatans.nominal) as total')
            ->groupBy('absen_peminatans.guru_id')
            ->pluck('total', 'guru_id')
            ->all();

        $teachers = Guru::query()
            ->with('user:id,name')
            ->get()
            ->sortBy(fn (Guru $guru): string => mb_strtolower((string) $guru->user?->name))
            ->values();

        $rows = [];
        $totals = [
            'mengajar' => 0,
            'transport' => 0,
            'jabatan' => 0,
            'rapat' => 0,
            'peminatan' => 0,
            'piket' => 0,
            'donasi' => 0,
            'total' => 0,
        ];

        foreach ($teachers as $guru) {
            $minutes = (int) ($teachingMinutes[$guru->id] ?? 0);
            $jp = $minutes / $menitPerJp;
            $attendanceDays = count($attendanceDates[$guru->id] ?? []);
            $distance = (float) ($guru->jarak_rumah ?? 0);

            $mengajar = (int) round($jp * $tarif->honor_per_jp);
            $transport = (int) round($distance * $tarif->transport_per_km * $attendanceDays);
            $jabatan = (int) ($positionTotals[$guru->id] ?? 0);
            $rapat = (int) ($meetingCounts[$guru->id] ?? 0) * $tarif->honor_rapat;
            $peminatan = (int) ($specializationTotals[$guru->id] ?? 0);
            $piket = (int) ($picketCounts[$guru->id] ?? 0) * $tarif->honor_piket;
            $donasi = (int) ($donationChildren[$guru->id] ?? 0) * $tarif->potongan_donasi_per_anak;
            $total = $mengajar + $transport + $jabatan + $rapat + $peminatan + $piket - $donasi;

            $rows[] = [
                'guru_id' => $guru->id,
                'nama' => $guru->user?->name ?? '-',
                'jp' => round($jp, 2),
                'hari_hadir' => $attendanceDays,
                'mengajar' => $mengajar,
                'transport' => $transport,
                'jabatan' => $jabatan,
                'rapat' => $rapat,
                'peminatan' => $peminatan,
                'piket' => $piket,
                'donasi' => $donasi,
                'total' => $total,
            ];

            $totals['mengajar'] += $mengajar;
            $totals['transport'] += $transport;
            $totals['jabatan'] += $jabatan;
            $totals['rapat'] += $rapat;
            $totals['peminatan'] += $peminatan;
            $totals['piket'] += $piket;
            $totals['donasi'] += $donasi;
            $totals['total'] += $total;
        }

        return [
            'periode' => $start->locale('id')->translatedFormat('F Y'),
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * Rincian gaji satu guru untuk bulan tertentu.
     *
     * @return array<string, mixed>
     */
    public static function rincianGuru(Guru $guru, int $bulan, int $tahun): array
    {
        $start = CarbonImmutable::create($tahun, $bulan, 1)->startOfMonth();
        $from = $start->toDateString();
        $until = $start->addMonth()->toDateString();

        $tarif = PengaturanGaji::current();
        $menitPerJp = $tarif->menitPerJp();

        $sessions = SesiMengajar::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->where('guru_id', $guru->id)
            ->whereHas('presensiMurids')
            ->get(['tanggal', 'jam_mulai', 'jam_selesai']);

        $minutes = 0;

        foreach ($sessions as $session) {
            $duration = self::sessionMinutes($session->jam_mulai, $session->jam_selesai);

            if ($duration > 0) {
                $minutes += $duration;
            }
        }

        $jp = $minutes / $menitPerJp;
        $dayCount = count(self::attendanceDates($from, $until, $guru->id)[$guru->id] ?? []);
        $distance = (float) ($guru->jarak_rumah ?? 0);

        $meetingCount = AbsenRapat::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->where('guru_id', $guru->id)
            ->count();

        $picketCount = AbsenPiket::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->where('guru_id', $guru->id)
            ->distinct()
            ->count('tanggal');

        $donations = Donasi::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->where('guru_id', $guru->id)
            ->get(['jumlah_anak']);

        $donationChildren = (int) $donations->sum('jumlah_anak');

        $positions = DB::table('guru_jabatan')
            ->join('jabatans', 'jabatans.id', '=', 'guru_jabatan.jabatan_id')
            ->where('guru_jabatan.guru_id', $guru->id)
            ->orderBy('jabatans.nama_jabatan')
            ->get(['jabatans.nama_jabatan', 'jabatans.gaji']);

        $specializationMeetings = DB::table('absen_peminatans')
            ->join('jenis_peminatans', 'jenis_peminatans.id', '=', 'absen_peminatans.jenis_peminatan_id')
            ->where('absen_peminatans.guru_id', $guru->id)
            ->where('absen_peminatans.tanggal', '>=', $from)
            ->where('absen_peminatans.tanggal', '<', $until)
            ->orderBy('jenis_peminatans.nama_peminatan')
            ->get(['jenis_peminatans.nama_peminatan', 'jenis_peminatans.nominal']);

        $specializationItems = $specializationMeetings
            ->groupBy('nama_peminatan')
            ->map(fn ($rows, string $nama): array => [
                'nama' => $nama,
                'nominal' => (int) $rows->first()->nominal,
                'jumlah' => $rows->count(),
                'total' => $rows->count() * (int) $rows->first()->nominal,
            ])
            ->values()
            ->all();

        $mengajar = (int) round($jp * $tarif->honor_per_jp);
        $transport = (int) round($distance * $tarif->transport_per_km * $dayCount);
        $jabatan = (int) $positions->sum('gaji');
        $rapat = $meetingCount * $tarif->honor_rapat;
        $peminatan = array_sum(array_column($specializationItems, 'total'));
        $piket = $picketCount * $tarif->honor_piket;
        $donasi = $donationChildren * $tarif->potongan_donasi_per_anak;

        return [
            'guru_id' => $guru->id,
            'nama' => $guru->user?->name ?? '-',
            'periode' => $start->locale('id')->translatedFormat('F Y'),
            'jarak_rumah' => $distance,
            'jp' => round($jp, 2),
            'hari_hadir' => $dayCount,
            'mengajar' => $mengajar,
            'transport' => $transport,
            'jabatan' => $jabatan,
            'jabatan_items' => $positions->map(fn ($position): array => [
                'nama' => $position->nama_jabatan,
                'gaji' => (int) $position->gaji,
            ])->all(),
            'rapat_count' => $meetingCount,
            'rapat' => $rapat,
            'peminatan' => $peminatan,
            'peminatan_items' => $specializationItems,
            'peminatan_count' => $specializationMeetings->count(),
            'piket_count' => $picketCount,
            'piket' => $piket,
            'donasi_count' => $donations->count(),
            'donasi_anak' => $donationChildren,
            'donasi' => $donasi,
            'total' => $mengajar + $transport + $jabatan + $rapat + $peminatan + $piket - $donasi,
        ];
    }

    /**
     * Tanggal unik kehadiran guru pada rentang tanggal: mengajar yang sudah
     * berpresensi siswa, absensi guru harian, piket, peminatan, dan rapat.
     * Satu tanggal bisa berasal dari lebih dari satu sumber, tetapi dihitung
     * sekali sebagai hari hadir untuk transport.
     *
     * @return array<int, array<string, list<string>>>
     */
    public static function attendanceDateSources(string $from, string $until, ?int $guruId = null): array
    {
        $sources = [];

        $collect = function (iterable $rows, string $source) use (&$sources): void {
            foreach ($rows as $row) {
                $id = (int) $row->guru_id;
                $tanggal = $row->tanggal?->toDateString();

                if ($id > 0 && $tanggal !== null) {
                    $sources[$id][$tanggal][] = $source;
                }
            }
        };

        $collect(SesiMengajar::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->whereNotNull('guru_id')
            ->whereHas('presensiMurids')
            ->when($guruId !== null, fn (Builder $query): Builder => $query->where('guru_id', $guruId))
            ->get(['guru_id', 'tanggal']), 'Mengajar');

        $collect(AbsenGuru::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->whereNotNull('guru_id')
            ->whereNotNull('masuk_pada')
            ->when($guruId !== null, fn (Builder $query): Builder => $query->where('guru_id', $guruId))
            ->get(['guru_id', 'tanggal']), 'Absensi');

        $collect(AbsenPiket::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->whereNotNull('guru_id')
            ->when($guruId !== null, fn (Builder $query): Builder => $query->where('guru_id', $guruId))
            ->get(['guru_id', 'tanggal']), 'Piket');

        $collect(AbsenPeminatan::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->whereNotNull('guru_id')
            ->when($guruId !== null, fn (Builder $query): Builder => $query->where('guru_id', $guruId))
            ->get(['guru_id', 'tanggal']), 'Peminatan');

        $collect(AbsenRapat::query()
            ->where('tanggal', '>=', $from)
            ->where('tanggal', '<', $until)
            ->whereNotNull('guru_id')
            ->when($guruId !== null, fn (Builder $query): Builder => $query->where('guru_id', $guruId))
            ->get(['guru_id', 'tanggal']), 'Rapat');

        return $sources;
    }

    /**
     * @return array<int, array<string, true>>
     */
    private static function attendanceDates(string $from, string $until, ?int $guruId = null): array
    {
        $dates = [];

        foreach (self::attendanceDateSources($from, $until, $guruId) as $id => $rows) {
            foreach (array_keys($rows) as $tanggal) {
                $dates[$id][$tanggal] = true;
            }
        }

        return $dates;
    }

    /**
     * Durasi satu sesi mengajar dalam menit. Sesi tanpa jam yang lengkap diabaikan.
     */
    private static function sessionMinutes(?string $mulai, ?string $selesai): int
    {
        if (blank($mulai) || blank($selesai)) {
            return 0;
        }

        $start = CarbonImmutable::parse($mulai);
        $end = CarbonImmutable::parse($selesai);

        if ($end->lessThanOrEqualTo($start)) {
            return 0;
        }

        return (int) round($start->diffInMinutes($end));
    }

    /**
     * Nama penanda tangan rekap gaji: bendahara dan kepala sekolah, diambil
     * dari guru yang memegang jabatan tersebut.
     *
     * @return array{bendahara: ?string, kepalaSekolah: ?string}
     */
    public static function penandatangan(): array
    {
        return [
            'bendahara' => Jabatan::namaPemegang('Bendahara'),
            'kepalaSekolah' => Jabatan::namaPemegang('Kepala Sekolah'),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $currentYear = (int) CarbonImmutable::now()->year;
        $years = range($currentYear - 3, $currentYear + 1);

        if (! in_array($this->tahun, $years, true)) {
            $years[] = $this->tahun;
            sort($years);
        }

        $penandatangan = self::penandatangan();

        return [
            'rekap' => $this->rekap(),
            'tarif' => PengaturanGaji::current(),
            'bendahara' => $penandatangan['bendahara'],
            'kepalaSekolah' => $penandatangan['kepalaSekolah'],
            'bulanOptions' => self::BULAN,
            'tahunOptions' => $years,
            'rupiah' => fn (int $value): string => 'Rp '.number_format($value, 0, ',', '.'),
        ];
    }
}
