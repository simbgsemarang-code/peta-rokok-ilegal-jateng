{{-- Grafik batang mendatar satu seri. $baris: [['label' => , 'nilai' => , 'teks' => , 'ket' => ]]; $maks opsional. --}}
@php $maks = max(1, $maks ?? collect($baris)->max('nilai')); @endphp
<div class="st-batang" role="list">
  @foreach($baris as $b)
    <div class="st-baris" role="listitem" title="{{ $b['label'] }}: {{ $b['ket'] ?? $b['teks'] }}">
      <span class="st-label">{{ $b['label'] }}</span>
      <span class="st-jalur"><i style="width:{{ $b['nilai'] > 0 ? max(1, round(100 * $b['nilai'] / $maks, 1)) : 0 }}%"></i></span>
      <b>{{ $b['teks'] }}</b>
    </div>
  @endforeach
</div>
