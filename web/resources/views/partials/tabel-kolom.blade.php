{{-- Judul kolom tabel berhalaman; bisa diklik untuk mengurutkan bila $kol diisi.
     Variabel: $aksi, $bawa, $urut, $arah, $kol (atau null), $judul, $angka (rata kanan), $naikDulu (klik pertama A–Z). --}}
@if(empty($kol))<th class="{{ empty($angka) ? '' : 'n' }}">{{ $judul }}</th>
@else
  @php
    $aktif = $urut === $kol;
    $berikut = $aktif ? ($arah === 'asc' ? 'desc' : 'asc') : (empty($naikDulu) ? 'desc' : 'asc');
    $tautan = $aksi.'?'.http_build_query(array_merge($bawa, ['urut' => $kol, 'arah' => $berikut]));
  @endphp
  <th class="{{ empty($angka) ? '' : 'n' }}" @if($aktif) aria-sort="{{ $arah === 'asc' ? 'ascending' : 'descending' }}" @endif><a class="urut" href="{{ $tautan }}#daftar">{{ $judul }} <span aria-hidden="true">{{ $aktif ? ($arah === 'asc' ? '▲' : '▼') : '↕' }}</span></a></th>
@endif
