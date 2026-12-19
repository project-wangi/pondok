<?php

use App\Support\RaporBilingual;
use Carbon\CarbonImmutable;

test('spells numbers in indonesian and arabic', function () {
    expect(RaporBilingual::terbilang(66))->toBe('Enam Puluh Enam')
        ->and(RaporBilingual::terbilang(8))->toBe('Delapan')
        ->and(RaporBilingual::terbilang(18))->toBe('Delapan Belas')
        ->and(RaporBilingual::terbilang(100))->toBe('Seratus')
        ->and(RaporBilingual::terbilang(0))->toBe('Nol')
        ->and(RaporBilingual::lafalArab(66))->toBe('سِتَّةَ وَ سِتُّونَ')
        ->and(RaporBilingual::lafalArab(8))->toBe('ثَمَانِيَةٌ')
        ->and(RaporBilingual::lafalArab(100))->toBe('مِائَةٌ')
        ->and(RaporBilingual::angkaArab(66))->toBe('٦٦')
        ->and(RaporBilingual::angkaArab(2026))->toBe('٢٠٢٦');
});

test('maps subject names, classes, semesters, and dates to arabic', function () {
    expect(RaporBilingual::namaMapel('Matematika'))->toBe('رِيَاضِيَّاتٌ')
        ->and(RaporBilingual::namaMapel('Bahasa Arab'))->toBe('اللُّغَةُ الْعَرَبِيَّةُ')
        ->and(RaporBilingual::namaMapel("Al-Qur'an Hadits"))->toBe('الْقُرْآنُ وَالْحَدِيثُ')
        ->and(RaporBilingual::namaMapel('Mapel Baru'))->toBe('Mapel Baru')
        ->and(RaporBilingual::kelasArab('VII'))->toBe('الفصل السابع')
        ->and(RaporBilingual::kelasArab('X A'))->toBe('الفصل العاشر')
        ->and(RaporBilingual::kelasArab('XII'))->toBe('الفصل الثاني عشر')
        ->and(RaporBilingual::semesterArab('Ganjil'))->toBe('الأول')
        ->and(RaporBilingual::semesterArab('Genap'))->toBe('الثاني')
        ->and(RaporBilingual::hijriSpan('2026/2027'))->toBe(['awal' => 1447, 'akhir' => 1448])
        ->and(RaporBilingual::tanggalArab(CarbonImmutable::create(2026, 12, 23)))->toBe('٢٣ ديسمبر ٢٠٢٦');
});

test('derives the predicate from the average score', function () {
    expect(RaporBilingual::predikat(null))->toMatchArray(['label' => '—', 'arab' => '', 'kunci' => 'kosong'])
        ->and(RaporBilingual::predikat(95)['label'])->toBe('Mumtaz')
        ->and(RaporBilingual::predikat(85)['label'])->toBe('Jayyid Jiddan')
        ->and(RaporBilingual::predikat(75)['label'])->toBe('Jayyid')
        ->and(RaporBilingual::predikat(65)['label'])->toBe('Maqbul')
        ->and(RaporBilingual::predikat(55)['label'])->toBe('Dhoif')
        ->and(RaporBilingual::predikat(45)['label'])->toBe('Manqul Mauqotan')
        ->and(RaporBilingual::predikat(39)['label'])->toBe('Rosib')
        ->and(RaporBilingual::predikat(39)['arab'])->toBe('رَاسِبٌ');
});

test('uses custom predicate thresholds', function () {
    $batas = [
        'mumtaz' => 75,
        'jayyid_jiddan' => 70,
        'jayyid' => 65,
        'maqbul' => 60,
        'dhoif' => 55,
        'manqul' => 50,
    ];

    expect(RaporBilingual::predikat(80, $batas)['label'])->toBe('Mumtaz')
        ->and(RaporBilingual::predikat(72, $batas)['label'])->toBe('Jayyid Jiddan')
        ->and(RaporBilingual::predikat(49, $batas)['label'])->toBe('Rosib');
});
