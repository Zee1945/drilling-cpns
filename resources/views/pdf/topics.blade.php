@php
    use App\Reports\SessionReport as R;
@endphp
<h2>Per sub-materi</h2>
<table>
    <tr><th>Sub-materi</th><th>Soal</th><th>Nilai</th><th>Pemahaman</th><th>Hasil</th><th>Rata-rata waktu</th><th>Target</th></tr>
    @foreach ($report['topics'] as $p)
        <tr>
            <td>{{ $p['subject'] }} - {{ $p['name'] }}</td><td>{{ $p['count'] }}</td><td>{{ $p['score'] }} dari {{ $p['max'] }}</td>
            <td>{{ R::percent($p['percent']) }}{{ $p['few'] ? ' (data masih sedikit)' : '' }}</td>
            <td>{{ $p['subject'] === 'TKP' ? 'Dijawab '.$p['tkp_scored'] : "Benar {$p['right']}, salah {$p['wrong']}" }}, kosong {{ $p['empty'] }}</td>
            <td>{{ $p['average_seconds'] }} detik</td><td>{{ $p['target_seconds'] }} detik</td>
        </tr>
    @endforeach
</table>
<p class="meta">Target waktu adalah strategi aplikasi, bukan aturan resmi.</p>

@if ($report['causes']['total'])
    <h2>Penyebab salah</h2>
    <p>Diisi peserta untuk {{ $report['causes']['filled'] }} dari {{ $report['causes']['total'] }} jawaban yang belum tepat.</p>
    @if ($report['causes']['rows'])
        <table><tr><th>Penyebab</th><th>Jumlah</th></tr>@foreach ($report['causes']['rows'] as $name => $n)<tr><td>{{ $name }}</td><td>{{ $n }}</td></tr>@endforeach</table>
    @endif
@endif

