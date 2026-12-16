{{-- Daftar instrumen yang diunggah per file; satu baris per kiriman, satu kolom per instrumen. --}}
<div class="card tabel">
  <h2>Upload Instrumen per File</h2>
  <p style="margin:0 0 12px"><a class="btn" href="{{ route('unggah.tambah') }}">Tambah Instrumen</a></p>
  <table>
    <thead><tr>
      <th style="width:64px">No</th>
      @foreach($jenis as $kode => $label)<th title="{{ $label }}">Instrumen {{ $loop->iteration }}</th>@endforeach
      <th style="width:170px">Aksi</th>
    </tr></thead>
    <tbody>
      @forelse($kiriman as $paket => $isi)
      @php
        $nDiterima = count(array_filter($isi, fn ($r) => $r->status === 'diterima'));
      @endphp
      <tr>
        <td>{{ $loop->iteration }}</td>
        @foreach($jenis as $kode => $label)
        @php $r = $isi[$kode] ?? null; @endphp
        <td>
          @if($r)
            @php $bisaLihat = $r->tipe === 'pdf'; @endphp
            <a href="{{ $bisaLihat ? route('unggah.lihat', $r->id) : route('unggah.berkas', $r->id) }}" data-pratinjau="{{ $bisaLihat ? 'pdf' : 'lain' }}" data-unduh="{{ route('unggah.berkas', $r->id) }}" data-judul="{{ $label }} – {{ $r->nama_asli }}" style="overflow-wrap:anywhere">{{ $r->nama_asli }}</a>
            <br><small class="muted">diunggah {{ \App\Support\Format::tanggal($r->diunggah_pada) }}</small>
            @if($r->status === 'perbaikan') <span class="badge bad">perlu perbaikan</span>@elseif($r->status === 'diterima') <span class="badge ok">diterima</span>@endif
            @if($r->catatan_pemeriksa)<br><small><b>Catatan pemeriksa:</b> {{ $r->catatan_pemeriksa }}</small>@endif
          @else
            <span class="muted">–</span>
          @endif
        </td>
        @endforeach
        <td>
          @if($nDiterima < count($jenis))
          <a class="btn kecil alt" href="{{ route('unggah.edit', $paket) }}">Edit</a>
          @endif
          @if($nDiterima === 0)
          <form method="post" action="{{ route('unggah.hapus', $paket) }}" style="display:inline-block;margin-left:8px" onsubmit="return confirm('Hapus baris ini beserta semua berkasnya?')">@csrf<button class="btn kecil bahaya" type="submit">Hapus</button></form>
          @endif
        </td>
      </tr>
      @empty
      <tr><td colspan="{{ count($jenis) + 2 }}" class="kosong">Belum ada instrumen.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

@include('unggah.pratinjau')
