<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Penerjemah data rapor ke bahasa Arab dan terbilang untuk kop serta tabel
 * rapor madrasah.
 */
class RaporBilingual
{
    public const FOUNDATION_AR = 'مؤسسة المعهد التربية الإسلامية السلفية الشافعية';

    public const SCHOOL_MA_AR = 'مدرسة العالية السلفية الشافعية';

    public const SCHOOL_MTS_AR = 'مدرسة الثانوية السلفية الشافعية';

    public const LOCATION_AR = 'سيمارجا كانور بوجونيكورو إندونيسيا';

    public const SIGN_PLACE_AR = 'بكيكر';

    /** @var array<string, string> */
    private const MAPEL = [
        'akidah akhlak' => 'عَقِيدَةُ أَخْلَاقٍ',
        'aqidah akhlak' => 'عَقِيدَةُ أَخْلَاقٍ',
        'akhlak' => 'أَخْلَاقٌ',
        'bahasa arab' => 'اللُّغَةُ الْعَرَبِيَّةُ',
        'arabic' => 'اللُّغَةُ الْعَرَبِيَّةُ',
        'bahasa indonesia' => 'اللُّغَةُ الْإِنْدُونِيسِيَّةُ',
        'bahasa inggris' => 'اللُّغَةُ الْإِنْجِلِيزِيَّةُ',
        'english' => 'اللُّغَةُ الْإِنْجِلِيزِيَّةُ',
        'bahasa jawa' => 'اللُّغَةُ الْجَاوِيَّةُ',
        'fiqih' => 'فِقْهٌ',
        'fiqh' => 'فِقْهٌ',
        'hadist' => 'حَدِيثٌ',
        'hadits' => 'حَدِيثٌ',
        'hadis' => 'حَدِيثٌ',
        "imla'" => 'إِمْلَاءٌ',
        'imla' => 'إِمْلَاءٌ',
        'ipa' => 'الْعُلُومُ الطَّبِيعِيَّةُ',
        'ilmu pengetahuan alam' => 'الْعُلُومُ الطَّبِيعِيَّةُ',
        'ips' => 'الْعُلُومُ الِاجْتِمَاعِيَّةُ',
        'ilmu pengetahuan sosial' => 'الْعُلُومُ الِاجْتِمَاعِيَّةُ',
        'mahfudhot' => 'مَحْفُوظَاتٌ',
        'mahfudzot' => 'مَحْفُوظَاتٌ',
        'matematika' => 'رِيَاضِيَّاتٌ',
        'nahwu' => 'نَحْوٌ',
        'pend. pancasila' => 'تَرْبِيَةُ بَانْكَاسِيلَا',
        'pendidikan pancasila' => 'تَرْبِيَةُ بَانْكَاسِيلَا',
        'ppkn' => 'تَرْبِيَةُ بَانْكَاسِيلَا',
        'pjok' => 'التَّرْبِيَةُ الْبَدَنِيَّةُ',
        'penjaskes' => 'التَّرْبِيَةُ الْبَدَنِيَّةُ',
        'pendidikan jasmani' => 'التَّرْبِيَةُ الْبَدَنِيَّةُ',
        'sejarah' => 'التَّارِيخُ',
        'tarikh' => 'التَّارِيخُ',
        'shorof' => 'صَرْفٌ',
        'sharaf' => 'صَرْفٌ',
        'ski' => 'تَارِيخُ الثَّقَافَةِ الْإِسْلَامِيَّةِ',
        'sejarah kebudayaan islam' => 'تَارِيخُ الثَّقَافَةِ الْإِسْلَامِيَّةِ',
        'tahfidz' => 'تَحْفِيظُ الْقُرْآنِ',
        'tahfizh' => 'تَحْفِيظُ الْقُرْآنِ',
        "al-qur'an" => 'الْقُرْآنُ',
        'al quran' => 'الْقُرْآنُ',
        'alquran' => 'الْقُرْآنُ',
        "qur'an" => 'الْقُرْآنُ',
        'quran' => 'الْقُرْآنُ',
        "al-qur'an hadits" => 'الْقُرْآنُ وَالْحَدِيثُ',
        "al-qur'an hadist" => 'الْقُرْآنُ وَالْحَدِيثُ',
        "al-qur'an hadis" => 'الْقُرْآنُ وَالْحَدِيثُ',
        'al quran hadits' => 'الْقُرْآنُ وَالْحَدِيثُ',
        'al quran hadist' => 'الْقُرْآنُ وَالْحَدِيثُ',
        'alquran hadits' => 'الْقُرْآنُ وَالْحَدِيثُ',
        'alquran hadist' => 'الْقُرْآنُ وَالْحَدِيثُ',
        "qur'an hadits" => 'الْقُرْآنُ وَالْحَدِيثُ',
        "qur'an hadist" => 'الْقُرْآنُ وَالْحَدِيثُ',
        'quran hadits' => 'الْقُرْآنُ وَالْحَدِيثُ',
        'quran hadist' => 'الْقُرْآنُ وَالْحَدِيثُ',
        "insya'" => 'إِنْشَاءٌ',
        'insya' => 'إِنْشَاءٌ',
        'tauhid' => 'التَّوْحِيدُ',
        'khat' => 'الْخَطُّ',
        'khot' => 'الْخَطُّ',
        'tafsir' => 'التَّفْسِيرُ',
        'balaghah' => 'الْبَلَاغَةُ',
        'mantiq' => 'الْمَنْطِقُ',
        'faraidh' => 'الْفَرَائِضُ',
        'tajwid' => 'التَّجْوِيدُ',
    ];

    /** @var array<string, string> */
    private const ANGKA_ARAB = [
        '0' => '٠',
        '1' => '١',
        '2' => '٢',
        '3' => '٣',
        '4' => '٤',
        '5' => '٥',
        '6' => '٦',
        '7' => '٧',
        '8' => '٨',
        '9' => '٩',
    ];

    /** @var array<int, string> */
    private const SATUAN = [
        0 => 'nol',
        1 => 'satu',
        2 => 'dua',
        3 => 'tiga',
        4 => 'empat',
        5 => 'lima',
        6 => 'enam',
        7 => 'tujuh',
        8 => 'delapan',
        9 => 'sembilan',
        10 => 'sepuluh',
        11 => 'sebelas',
    ];

    /** @var array<int, string> */
    private const AR_SATUAN = [
        0 => 'صِفْرٌ',
        1 => 'وَاحِدٌ',
        2 => 'اِثْنَانِ',
        3 => 'ثَلَاثَةٌ',
        4 => 'أَرْبَعَةٌ',
        5 => 'خَمْسَةٌ',
        6 => 'سِتَّةٌ',
        7 => 'سَبْعَةٌ',
        8 => 'ثَمَانِيَةٌ',
        9 => 'تِسْعَةٌ',
        10 => 'عَشَرَةٌ',
        11 => 'أَحَدَ عَشَرَ',
        12 => 'اِثْنَا عَشَرَ',
        13 => 'ثَلَاثَةَ عَشَرَ',
        14 => 'أَرْبَعَةَ عَشَرَ',
        15 => 'خَمْسَةَ عَشَرَ',
        16 => 'سِتَّةَ عَشَرَ',
        17 => 'سَبْعَةَ عَشَرَ',
        18 => 'ثَمَانِيَةَ عَشَرَ',
        19 => 'تِسْعَةَ عَشَرَ',
    ];

    /** @var array<int, string> */
    private const AR_SATUAN_GABUNG = [
        1 => 'وَاحِدٌ',
        2 => 'اِثْنَانِ',
        3 => 'ثَلَاثَةَ',
        4 => 'أَرْبَعَةَ',
        5 => 'خَمْسَةَ',
        6 => 'سِتَّةَ',
        7 => 'سَبْعَةَ',
        8 => 'ثَمَانِيَةَ',
        9 => 'تِسْعَةَ',
    ];

    /** @var array<int, string> */
    private const AR_PULUHAN = [
        2 => 'عِشْرُونَ',
        3 => 'ثَلَاثُونَ',
        4 => 'أَرْبَعُونَ',
        5 => 'خَمْسُونَ',
        6 => 'سِتُّونَ',
        7 => 'سَبْعُونَ',
        8 => 'ثَمَانُونَ',
        9 => 'تِسْعُونَ',
    ];

    /** @var array<int, string> */
    private const BULAN_ARAB = [
        1 => 'يناير',
        2 => 'فبراير',
        3 => 'مارس',
        4 => 'أبريل',
        5 => 'مايو',
        6 => 'يونيو',
        7 => 'يوليو',
        8 => 'أغسطس',
        9 => 'سبتمبر',
        10 => 'أكتوبر',
        11 => 'نوفمبر',
        12 => 'ديسمبر',
    ];

    /** @var array<string, string> */
    private const KELAS_ARAB = [
        'XII' => 'الثاني عشر',
        'XI' => 'الحادي عشر',
        'X' => 'العاشر',
        'IX' => 'التاسع',
        'VIII' => 'الثامن',
        'VII' => 'السابع',
    ];

    public static function namaMapel(string $nama): string
    {
        $kunci = mb_strtolower(trim($nama));
        $kunci = trim((string) preg_replace('/\s*\([^)]*\)\s*$/u', '', $kunci));

        if (isset(self::MAPEL[$kunci])) {
            return self::MAPEL[$kunci];
        }

        $tanpaTitik = trim(str_replace('.', ' ', $kunci));

        return self::MAPEL[$tanpaTitik] ?? $nama;
    }

    /** Ubah angka latin menjadi angka Arab, misalnya 66 menjadi ٦٦. */
    public static function angkaArab(int|float|string|null $angka): string
    {
        if ($angka === null || $angka === '') {
            return '';
        }

        return strtr((string) $angka, self::ANGKA_ARAB);
    }

    /** Terbilang bahasa Indonesia dengan huruf awal kapital. */
    public static function terbilang(?int $angka): string
    {
        if ($angka === null) {
            return '';
        }

        return ucwords(self::terbilangInt($angka));
    }

    private static function terbilangInt(int $angka): string
    {
        if ($angka < 0) {
            return 'minus '.self::terbilangInt(-$angka);
        }

        if ($angka < 12) {
            return self::SATUAN[$angka];
        }

        if ($angka < 20) {
            return self::terbilangInt($angka - 10).' belas';
        }

        if ($angka < 100) {
            $puluh = intdiv($angka, 10);
            $sisa = $angka % 10;

            return self::terbilangInt($puluh).' puluh'.($sisa > 0 ? ' '.self::terbilangInt($sisa) : '');
        }

        if ($angka < 200) {
            return 'seratus'.($angka > 100 ? ' '.self::terbilangInt($angka - 100) : '');
        }

        if ($angka < 1000) {
            $ratus = intdiv($angka, 100);
            $sisa = $angka % 100;

            return self::terbilangInt($ratus).' ratus'.($sisa > 0 ? ' '.self::terbilangInt($sisa) : '');
        }

        if ($angka < 2000) {
            return 'seribu'.($angka > 1000 ? ' '.self::terbilangInt($angka - 1000) : '');
        }

        if ($angka < 1000000) {
            $ribu = intdiv($angka, 1000);
            $sisa = $angka % 1000;

            return self::terbilangInt($ribu).' ribu'.($sisa > 0 ? ' '.self::terbilangInt($sisa) : '');
        }

        $juta = intdiv($angka, 1000000);
        $sisa = $angka % 1000000;

        return self::terbilangInt($juta).' juta'.($sisa > 0 ? ' '.self::terbilangInt($sisa) : '');
    }

    /** Lafal angka bahasa Arab untuk nilai 0 sampai 100. */
    public static function lafalArab(?int $angka): string
    {
        if ($angka === null) {
            return '';
        }

        if ($angka < 0) {
            return 'سَالِبُ '.self::lafalArab(-$angka);
        }

        if ($angka <= 19) {
            return self::AR_SATUAN[$angka];
        }

        if ($angka === 100) {
            return 'مِائَةٌ';
        }

        if ($angka > 100) {
            return self::angkaArab($angka);
        }

        $puluh = intdiv($angka, 10);
        $sisa = $angka % 10;

        if ($sisa === 0) {
            return self::AR_PULUHAN[$puluh];
        }

        return self::AR_SATUAN_GABUNG[$sisa].' وَ '.self::AR_PULUHAN[$puluh];
    }

    /**
     * Klasifikasi predikat berdasarkan rata-rata. Batas minimal tiap tingkat
     * dapat diatur admin lewat pengaturan situs.
     *
     * @param  array{mumtaz?: int, jayyid_jiddan?: int, jayyid?: int, maqbul?: int, dhoif?: int, manqul?: int}|null  $batas
     * @return array{label: string, arab: string, arti: string, kunci: string}
     */
    public static function predikat(?int $rataRata, ?array $batas = null): array
    {
        if ($rataRata === null) {
            return ['label' => '—', 'arab' => '', 'arti' => '', 'kunci' => 'kosong'];
        }

        $batas ??= [];

        $tingkat = [
            ['kunci' => 'mumtaz', 'label' => 'Mumtaz', 'arab' => 'مُمْتَازٌ', 'arti' => 'Istimewa', 'min' => $batas['mumtaz'] ?? 90],
            ['kunci' => 'jayyid_jiddan', 'label' => 'Jayyid Jiddan', 'arab' => 'جَيِّدٌ جِدًّا', 'arti' => 'Sangat Baik', 'min' => $batas['jayyid_jiddan'] ?? 80],
            ['kunci' => 'jayyid', 'label' => 'Jayyid', 'arab' => 'جَيِّدٌ', 'arti' => 'Baik', 'min' => $batas['jayyid'] ?? 70],
            ['kunci' => 'maqbul', 'label' => 'Maqbul', 'arab' => 'مَقْبُوْلٌ', 'arti' => 'Cukup / Diterima', 'min' => $batas['maqbul'] ?? 60],
            ['kunci' => 'dhoif', 'label' => 'Dhoif', 'arab' => 'ضَعِيْفٌ', 'arti' => 'Kurang / Lemah', 'min' => $batas['dhoif'] ?? 50],
            ['kunci' => 'manqul', 'label' => 'Manqul Mauqotan', 'arab' => 'مَنْقُوْلٌ مُؤَقَّتًا', 'arti' => 'Naik Bersyarat (Sementara)', 'min' => $batas['manqul'] ?? 40],
            ['kunci' => 'rosib', 'label' => 'Rosib', 'arab' => 'رَاسِبٌ', 'arti' => 'Tidak Lulus / Tinggal Kelas', 'min' => null],
        ];

        foreach ($tingkat as $item) {
            if ($item['min'] === null || $rataRata >= $item['min']) {
                return [
                    'label' => $item['label'],
                    'arab' => $item['arab'],
                    'arti' => $item['arti'],
                    'kunci' => $item['kunci'],
                ];
            }
        }

        return ['label' => 'Rosib', 'arab' => 'رَاسِبٌ', 'arti' => 'Tidak Lulus / Tinggal Kelas', 'kunci' => 'rosib'];
    }

    public static function kelasArab(?string $kelas): string
    {
        $kelas = trim((string) $kelas);

        foreach (self::KELAS_ARAB as $romawi => $arab) {
            if (preg_match('/\b'.preg_quote($romawi, '/').'\b/i', $kelas) === 1) {
                return 'الفصل '.$arab;
            }
        }

        return $kelas;
    }

    public static function semesterArab(string $semester): string
    {
        return match (mb_strtolower(trim($semester))) {
            'ganjil' => 'الأول',
            'genap' => 'الثاني',
            default => $semester,
        };
    }

    public static function tahunAjaranArab(string $tahunAjaran): string
    {
        return self::angkaArab(str_replace('/', ' - ', trim($tahunAjaran)));
    }

    /**
     * Perkiraan rentang tahun hijriah untuk tahun ajaran masehi, misalnya
     * 2026/2027 menjadi 1447 - 1448.
     *
     * @return array{awal: int, akhir: int}
     */
    public static function hijriSpan(string $tahunAjaran): array
    {
        $tahun = (int) explode('/', trim($tahunAjaran))[0];
        $awal = (int) floor(($tahun - 622) * 33 / 32);

        return ['awal' => $awal, 'akhir' => $awal + 1];
    }

    public static function tanggalArab(CarbonImmutable $tanggal): string
    {
        return self::angkaArab($tanggal->day)
            .' '.self::BULAN_ARAB[$tanggal->month]
            .' '.self::angkaArab($tanggal->year);
    }
}
