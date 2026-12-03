@php
    use App\Reports\SessionReport as R;
    $t = $report['total'];
@endphp
@include('pdf.style')
<h1>Laporan gabungan SKD CPNS</h1>
<p>
    Peserta: {{ $user->name }}<br>
    Isi: {{ count($report['sessions']) }} latihan, {{ $report['sessions'][0]['date'] }} sampai {{ collect($report['sessions'])->last()['date'] }}
    @if ($report['skipped'])<br>Dibatasi {{ count($report['sessions']) }} latihan terbaru. {{ $report['skipped'] }} latihan lama tidak dimasukkan. @endif
</p>

<h2>Ringkasan</h2>
<table>
    <tr><th>Nilai</th><td>{{ $t['score'] }} dari {{ $t['max'] }} ({{ R::percent($t['percent']) }})</td></tr>
    <tr><th>Jumlah jawaban</th><td>{{ $t['count'] }}, kosong {{ $t['empty'] }}</td></tr>
    <tr><th>Total waktu mengerjakan</th><td>{{ R::duration($t['seconds']) }} (rata-rata {{ $t['average_seconds'] }} detik per soal)</td></tr>
</table>
<p class="meta">Cara menghitung: TWK dan TIU benar 5, salah atau kosong 0. TKP skor 1–5 per pilihan, kosong 0. Pemahaman = skor didapat ÷ skor maksimal × 100%. Soal yang diulang dihitung setiap kali dikerjakan.</p>

<h2>Perkembangan tiap latihan (lama ke baru)</h2>
<table>
    <thead><tr><th>Tanggal</th><th>Latihan</th><th>Soal</th><th>Nilai</th><th>Pemahaman</th><th>Rata-rata waktu</th></tr></thead>
    @foreach ($report['sessions'] as $s)
        <tr><td>{{ $s['date'] }}</td><td>{{ $s['title'] }}{{ $s['repeat'] ? ' (ulang)' : '' }}</td><td>{{ $s['count'] }}</td><td>{{ $s['score'] }} dari {{ $s['max'] }}</td><td>{{ R::percent($s['percent']) }}{{ $s['few'] ? ' (data masih sedikit)' : '' }}</td><td>{{ $s['average_seconds'] }} detik</td></tr>
    @endforeach
</table>

@include('pdf.topics')

<h2>Soal yang belum tepat</h2>
<p class="meta">{{ $report['mistake_count'] }} soal berbeda.{{ $report['mistake_count'] > count($report['mistakes']) ? ' Ditampilkan '.count($report['mistakes']).' yang paling baru.' : '' }} Yang ditampilkan adalah jawaban salah terakhir. Latihan ulang bisa saja sudah benar.</p>
