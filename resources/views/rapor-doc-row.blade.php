<tr>
    <td class="rapor-doc-center">{{ $subject['nomor'] }}</td>
    <td class="rapor-doc-subject">{{ $subject['nama'] }}</td>
    <td class="rapor-doc-center">{{ $subject['kkm'] ?? '' }}</td>
    <td @class(['rapor-doc-center', 'rapor-doc-below' => $subject['di_bawah_kkm']])>{{ $subject['angka'] ?? '' }}</td>
    <td class="rapor-doc-words">{{ $subject['terbilang'] }}</td>
    <td class="rapor-doc-center ar">{{ $subject['lafal_ar'] }}</td>
    <td class="rapor-doc-center ar">{{ $subject['angka_arab'] }}</td>
    <td class="rapor-doc-subject ar">{{ $subject['nama_ar'] }}</td>
    <td class="rapor-doc-center ar">{{ $subject['nomor_arab'] }}</td>
</tr>
