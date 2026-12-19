@include('rapor-doc-styles')

<article class="rapor-doc" aria-label="Rapor {{ $rapor['student']['nama'] }}">
    <header class="rapor-doc-cop">
        <div class="rapor-doc-cop-text">
            <p class="rapor-doc-cop-foundation ar">{{ $rapor['foundation_ar'] }}</p>
            <p class="rapor-doc-cop-school ar">{{ $rapor['school_name_ar'] }}</p>
            <p class="rapor-doc-cop-location ar">{{ $rapor['location_ar'] }}</p>
        </div>
        <div class="rapor-doc-cop-logo">
            @if (filled($rapor['school_logo_url'] ?? null))
                <img src="{{ $rapor['school_logo_url'] }}" alt="Logo {{ $rapor['school_name'] }}">
            @endif
        </div>
    </header>

    <div class="rapor-doc-rule"></div>

    <h2 class="rapor-doc-title ar">كشف الدرجات</h2>
    <p class="rapor-doc-exam ar">
        لامتحان الفصل الدراسي {{ $rapor['semester_ar'] }}
        {{ $rapor['tahun_ajaran_ar'] }} م /
        {{ $rapor['hijri_awal_arab'] }} ـ {{ $rapor['hijri_akhir_arab'] }} هـ
    </p>

    <section class="rapor-doc-identity">
        <span class="rapor-doc-id-figure">
            <span class="rapor-doc-id-value">{{ $rapor['student']['no_absen'] }}</span>
            <span class="rapor-doc-id-colon">:</span>
        </span>
        <span class="rapor-doc-id-label">No.Absen / <span class="ar">رقم دفتر القيد</span></span>
        <span class="rapor-doc-id-figure">
            <span class="rapor-doc-id-value">{{ $rapor['student']['nama'] }}</span>
            <span class="rapor-doc-id-colon">:</span>
        </span>
        <span class="rapor-doc-id-label rapor-doc-id-label--end ar">إسم طلب</span>

        <span class="rapor-doc-id-figure">
            <span class="rapor-doc-id-value">{{ $rapor['student']['nis'] ?? '—' }}</span>
            <span class="rapor-doc-id-colon">:</span>
        </span>
        <span class="rapor-doc-id-label">NIM / <span class="ar">رقم تعريف المدرسة</span></span>
        <span class="rapor-doc-id-figure">
            <span class="rapor-doc-id-value ar">{{ $rapor['class_ar'] }}</span>
            <span class="rapor-doc-id-colon">:</span>
        </span>
        <span class="rapor-doc-id-label rapor-doc-id-label--end ar">فصل</span>

        <span class="rapor-doc-id-figure">
            <span class="rapor-doc-id-value">{{ $rapor['student']['nisn'] ?? '—' }}</span>
            <span class="rapor-doc-id-colon">:</span>
        </span>
        <span class="rapor-doc-id-label">NISN / <span class="ar">رقم تعريف الطالب الوطني</span></span>
        <span class="rapor-doc-id-figure">
            <span class="rapor-doc-id-value ar">{{ $rapor['tahun_ajaran_ar'] }}</span>
            <span class="rapor-doc-id-colon">:</span>
        </span>
        <span class="rapor-doc-id-label rapor-doc-id-label--end ar">دروس السنة</span>
    </section>

    <table class="rapor-doc-table">
        <caption class="presensi-sr-only">Nilai mata pelajaran {{ $rapor['student']['nama'] }}</caption>
        <colgroup>
            <col style="width: 3%">
            <col style="width: 14%">
            <col style="width: 5%">
            <col style="width: 6%">
            <col style="width: 16%">
            <col style="width: 21%">
            <col style="width: 6%">
            <col style="width: 24%">
            <col style="width: 5%">
        </colgroup>
        <thead>
            <tr>
                <th scope="col" rowspan="2">No.</th>
                <th scope="col" rowspan="2">Mata Pelajaran</th>
                <th scope="col" rowspan="2">KKM</th>
                <th scope="col" colspan="2">Nilai Hasil Belajar</th>
                <th scope="col" colspan="4" class="ar">نتائج التمرين</th>
            </tr>
            <tr>
                <th scope="col">Angka</th>
                <th scope="col">Huruf</th>
                <th scope="col" class="ar">اللفظ</th>
                <th scope="col" class="ar">الرقم</th>
                <th scope="col" class="ar">الفنون</th>
                <th scope="col" class="ar">النمرة</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rapor['subjects_reguler'] as $subject)
                @include('rapor-doc-row', ['subject' => $subject])
            @empty
                @if ($rapor['subjects_lisan'] === [])
                    <tr>
                        <td colspan="9" class="rapor-doc-empty">Belum ada mata pelajaran untuk kelas ini.</td>
                    </tr>
                @endif
            @endforelse

            @if ($rapor['subjects_lisan'] !== [])
                <tr class="rapor-doc-section">
                    <td colspan="5">UJIAN LISAN</td>
                    <td colspan="4" class="ar">امتحان شفهي</td>
                </tr>

                @foreach ($rapor['subjects_lisan'] as $subject)
                    @include('rapor-doc-row', ['subject' => $subject])
                @endforeach
            @endif
        </tbody>
        <tfoot>
            <tr class="rapor-doc-summary">
                <td colspan="2">Jumlah nilai</td>
                <td></td>
                <td class="rapor-doc-center">{{ $rapor['jumlah'] ?? '' }}</td>
                <td colspan="2"></td>
                <td class="rapor-doc-center ar">{{ $rapor['jumlah_arab'] }}</td>
                <td class="ar" colspan="2">الجملة</td>
            </tr>
            <tr class="rapor-doc-summary">
                <td colspan="2">Rata rata</td>
                <td></td>
                <td class="rapor-doc-center">{{ $rapor['rata_rata'] ?? '' }}</td>
                <td colspan="2"></td>
                <td class="rapor-doc-center ar">{{ $rapor['rata_rata_arab'] }}</td>
                <td class="ar" colspan="2">الْمُتَوَسِّطُ</td>
            </tr>
            <tr class="rapor-doc-summary">
                <td colspan="2">Predikat</td>
                <td colspan="2" class="rapor-doc-center">{{ $rapor['predikat'] }}</td>
                <td colspan="2" class="rapor-doc-center ar">{{ $rapor['predikat_ar'] }}</td>
                <td colspan="3" class="ar">التَّقْدِيْرُ</td>
            </tr>
            <tr class="rapor-doc-summary">
                <td colspan="2">Peringkat Kelas</td>
                <td colspan="2" class="rapor-doc-center">{{ $rapor['peringkat'] ?? '' }}</td>
                <td colspan="2" class="rapor-doc-center">
                    @if ($rapor['peringkat'] !== null)
                        Dari {{ $rapor['jumlah_siswa'] }} Siswa
                    @endif
                </td>
                <td class="rapor-doc-center ar">{{ $rapor['peringkat_arab'] }}</td>
                <td class="ar" colspan="2">
                    التَّرْتِيْبُ
                    @if ($rapor['peringkat'] !== null)
                        — من {{ $rapor['jumlah_siswa_arab'] }} طالبا
                    @endif
                </td>
            </tr>
        </tfoot>
    </table>

    <p class="rapor-doc-kkm-note">*) {{ $rapor['catatan_kkm'] }}</p>

    <section class="rapor-doc-bottom">
        <div class="rapor-doc-block">
            <table class="rapor-doc-mini">
                <thead>
                    <tr>
                        <th colspan="3">Kepribadian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rapor['kepribadian'] as $index => $aspek)
                        <tr>
                            <td class="rapor-doc-mini-no">{{ $index + 1 }}.</td>
                            <td>{{ $aspek['label'] }}</td>
                            <td class="rapor-doc-mini-score">{{ $aspek['angka'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="rapor-doc-block">
            <table class="rapor-doc-mini">
                <thead>
                    <tr>
                        <th>Ketidakhadiran</th>
                        <th class="ar">كشف الغياب</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ([
                        ['label' => '1. Sakit', 'arab' => 'بعذر', 'key' => 'sakit'],
                        ['label' => '2. Izin', 'arab' => 'بغير عذر', 'key' => 'izin'],
                        ['label' => '3. Alpha', 'arab' => 'بغير بيان', 'key' => 'alpa'],
                    ] as $hadir)
                        <tr>
                            <td>{{ $hadir['label'] }}</td>
                            <td class="ar">{{ $hadir['arab'] }}</td>
                            <td class="rapor-doc-mini-score">{{ $rapor['ketidakhadiran'][$hadir['key']] }}</td>
                            <td class="rapor-doc-mini-no ar">{{ \App\Support\RaporBilingual::angkaArab($rapor['ketidakhadiran'][$hadir['key']]) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="rapor-doc-decision">
        <span>Keputusan :</span>
        <strong>{{ $rapor['keputusan'] ?? '—' }}</strong>
        @if (filled($rapor['keputusan_ar'] ?? null))
            <span class="ar">{{ $rapor['keputusan_ar'] }}</span>
        @endif
    </div>

    <p class="rapor-doc-date ar">تحريرا {{ $rapor['sign_place_ar'] }}، {{ $rapor['tanggal_ar'] }}</p>

    <footer class="rapor-doc-signatures">
        <div>
            <span class="ar">إمضاء ولي الامر</span>
            <strong>{{ $rapor['orang_tua'] ?: '................' }}</strong>
        </div>
        <div>
            <span class="ar">إمضاء ولي الفصل</span>
            <strong>{{ $rapor['wali_kelas'] ?? '—' }}</strong>
        </div>
        <div>
            <span class="ar">رئيس المدرسة</span>
            <strong>{{ $rapor['kepala_madrasah'] ?? '—' }}</strong>
        </div>
    </footer>
</article>
