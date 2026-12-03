@php
    use App\Reports\SessionReport as R;
    $t = $report['total'];
    $time = fn ($d) => $d->copy()->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i').' WIB';
    $sources = ['jadwal' => 'Ulang berkala', 'acak' => 'Acak', 'baru' => 'Belum pernah dikerjakan', 'masih' => 'Masih salah', 'salah' => 'Pernah salah', 'tanda' => 'Ditandai'];
    $limit = $session->settings['limit_seconds'] ?? null;
@endphp
@include('pdf.style')
<h1>Laporan latihan SKD CPNS</h1>
<p>
    Latihan: {{ $session->settings['title'] }}{{ $session->isRepeat() ? ' (ulang)' : '' }}<br>
    Peserta: {{ $user->name }}<br>
    Mulai: {{ $time($session->started_at) }}<br>
    Selesai: {{ $time($session->finished_at) }}<br>
    Jenis: {{ $session->kind === 'simulasi' ? 'Simulasi penuh' : 'Latihan' }}<br>
    Sumber soal: {{ $sources[$session->settings['source'] ?? ''] ?? 'Campuran' }}<br>
    Timer: {{ $limit ? 'mundur, batas '.R::duration($limit) : 'tanpa timer mundur' }}
</p>

<h2>Ringkasan</h2>
<table>
    <tr><th>Nilai</th><td>{{ $t['score'] }} dari {{ $t['max'] }}</td></tr>
    <tr><th>Pemahaman</th><td>{{ R::percent($t['percent']) }}{{ $t['few'] ? ' (data masih sedikit)' : '' }}</td></tr>
    <tr><th>Jumlah soal</th><td>{{ $t['count'] }}</td></tr>
    @if ($t['count'] > collect($report['subjects'])->where('code', 'TKP')->sum('count'))
        <tr><th>Benar / salah (TWK dan TIU)</th><td>{{ $t['right'] }} / {{ $t['wrong'] }}</td></tr>
    @endif
    @if ($t['tkp_scored'])
        <tr><th>Soal TKP yang dijawab</th><td>{{ $t['tkp_scored'] }}</td></tr>
    @endif
    <tr><th>Kosong</th><td>{{ $t['empty'] }}</td></tr>
    <tr><th>Total waktu mengerjakan</th><td>{{ R::duration($t['seconds']) }} (rata-rata {{ $t['average_seconds'] }} detik per soal)</td></tr>
</table>
<p class="meta">Cara menghitung: TWK dan TIU benar 5, salah atau kosong 0. TKP skor 1–5 per pilihan, kosong 0. Pemahaman = skor didapat ÷ skor maksimal × 100%. Kurang dari 5 soal diberi label data masih sedikit.</p>

<h2>Per tes</h2>
<table>
    <tr><th>Tes</th><th>Soal</th><th>Nilai</th><th>Pemahaman</th><th>Nilai minimal resmi</th><th>Keterangan</th></tr>
    @foreach ($report['subjects'] as $s)
        <tr>
            <td>{{ $s['code'] }}</td><td>{{ $s['count'] }}</td><td>{{ $s['score'] }} dari {{ $s['max'] }}</td><td>{{ R::percent($s['percent']) }}</td>
            <td>{{ $s['min_score'] }} dari {{ $s['full_score'] }} ({{ R::percent($s['min_percent']) }})</td>
            <td>{{ $s['passed'] === null ? 'Lulus/tidak hanya dinilai pada simulasi penuh' : ($s['passed'] ? 'Mencapai nilai minimal' : 'Belum mencapai nilai minimal') }}</td>
        </tr>
    @endforeach
</table>

@include('pdf.topics')

<h2>Hasil dan waktu setiap soal</h2>
<table>
    <thead><tr><th>No.</th><th>Sub-materi</th><th>Jawaban</th><th>Hasil</th><th>Skor</th><th>Waktu</th><th>Ragu</th></tr></thead>
    @foreach ($session->items()->get() as $i)
        <tr><td>{{ $i->position }}</td><td>{{ $i->snapshot['subject'] }} - {{ $i->snapshot['topic'] }}</td><td>{{ $i->answer ? strtoupper($i->answer) : '-' }}</td><td>{{ R::verdict($i) }}</td><td>{{ $i->score }}</td><td>{{ (int) round($i->milliseconds / 1000) }} detik</td><td>{{ $i->is_flagged ? 'Ya' : 'Tidak' }}</td></tr>
    @endforeach
</table>

<h2>Rincian setiap soal</h2>
