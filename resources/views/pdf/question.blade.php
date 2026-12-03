@php
    use App\Reports\SessionReport as R;
    $tkp = $s['subject'] === 'TKP';
    $best = collect($s['options'])->firstWhere('score', 5)['label'] ?? null;
@endphp
<div class="question">
    <p><b>{{ $label ?? "Soal {$item->position}" }}</b> [{{ $s['code'] }}]<br>
        <span class="meta">{{ $s['subject'] }} - {{ $s['topic'] }} · kesulitan {{ $s['difficulty'] }} · waktu {{ (int) round($item->milliseconds / 1000) }} detik (target {{ $s['target_seconds'] }} detik){{ $item->is_flagged ? ' · ragu-ragu' : '' }}</span></p>
    <p>{!! nl2br(e($s['body'])) !!}</p>
    @isset($s['images']['soal'])
        @if ($path = $image($s['images']['soal']))<div><img src="{{ $path }}"></div>@endif
        <p class="meta">Gambar soal: {{ $s['images']['soal']['description'] }}</p>
    @endisset
    @foreach ($s['options'] as $o)
        <div>{{ strtoupper($o['label']) }}. {!! nl2br(e($o['body'] ?? '')) !!}{{ $tkp ? " [skor {$o['score']}]" : ($o['label'] === $best ? ' [kunci]' : '') }}{{ $o['label'] === $item->answer ? ' [jawaban peserta]' : '' }}</div>
        @isset($s['images'][$o['label']])
            @if ($path = $image($s['images'][$o['label']]))<div><img src="{{ $path }}" style="max-height:22mm"></div>@endif
            <div class="meta">Gambar {{ strtoupper($o['label']) }}: {{ $s['images'][$o['label']]['description'] }}</div>
        @endisset
    @endforeach
    <p><b>Jawaban peserta: {{ $item->answer ? strtoupper($item->answer) : 'kosong' }}. {{ $tkp ? 'Jawaban skor 5' : 'Kunci' }}: {{ strtoupper($best) }}. Hasil: {{ R::verdict($item) }}. Skor: {{ $item->score }} dari 5.{{ $item->cause ? ' Penyebab salah: '.\App\Models\SessionQuestion::CAUSES[$item->cause].'.' : '' }}</b></p>
    <p><b>Pembahasan:</b> {!! nl2br(e($s['explanation'])) !!}</p>
    @isset($s['images']['pembahasan'])
        @if ($path = $image($s['images']['pembahasan']))<div><img src="{{ $path }}"></div>@endif
        <p class="meta">Gambar pembahasan: {{ $s['images']['pembahasan']['description'] }}</p>
    @endisset
</div>
