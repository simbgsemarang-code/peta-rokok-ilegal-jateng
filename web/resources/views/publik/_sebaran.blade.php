{{-- Sebaran jawaban satu pertanyaan: satu kolom = batang, dua kolom = tabel pembanding. --}}
@use('App\Support\Format')
<div class="sv-kartu">
  <h3>{{ $s['tanya'] }} <small>{{ $s['kode'] }}</small></h3>
  @if(count($s['kolom']) === 1)
    @php $n = max(1, $s['kolom'][0]['n']); @endphp
    @foreach(collect($s['baris'])->sortByDesc(fn ($b) => $b['nilai'][0]) as $b)
      <div class="sv-bt"><span>{{ $b['pilihan'] }}</span><div class="bar"><i style="width:{{ round(100 * $b['nilai'][0] / $n) }}%"></i></div><b>{{ Format::angka(100 * $b['nilai'][0] / $n) }}%</b></div>
    @endforeach
    <p class="muted kecil">{{ $s['kolom'][0]['nama'] }}: {{ Format::angka($s['kolom'][0]['n']) }} menjawab. Jawaban bisa lebih dari satu.</p>
  @else
    <div class="tabel-wrap"><table class="tabel">
      <thead><tr><th>Jawaban</th>@foreach($s['kolom'] as $k)<th class="n">{{ $k['nama'] }}<br><small>n = {{ Format::angka($k['n']) }}</small></th>@endforeach</tr></thead>
      <tbody>
        @foreach($s['baris'] as $b)
          <tr><td>{{ $b['pilihan'] }}</td>@foreach($b['nilai'] as $i => $v)<td class="n">{{ $s['kolom'][$i]['n'] ? Format::angka(100 * $v / $s['kolom'][$i]['n']).'%' : '–' }}</td>@endforeach</tr>
        @endforeach
      </tbody>
    </table></div>
  @endif
</div>
