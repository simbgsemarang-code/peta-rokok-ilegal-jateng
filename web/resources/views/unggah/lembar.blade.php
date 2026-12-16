{{-- Daftar instrumen yang sudah diunggah per lembar; satu baris per kiriman. --}}
<div class="card tabel">
  <h2>Upload Instrumen per Lembar</h2>
  <p style="margin:0 0 12px"><a class="btn" href="{{ route('unggah.lembar.tambah') }}">Tambah Instrumen</a></p>
  <table>
    <thead><tr><th style="width:64px">No</th><th>Nama Instrumen</th><th style="width:360px">Aksi</th></tr></thead>
    <tbody>
      @forelse($paket ?? [] as $r)
      <tr>
        <td>{{ $loop->iteration }}</td>
        <td>
          Instrumen {{ array_search($r->jenis, array_keys($jenis)) + 1 }} – {{ $jenis[$r->jenis] }}
          <br><small class="muted">diunggah {{ \App\Support\Format::tanggal($r->diunggah_pada) }}</small>
          @if($r->perbaikan) <span class="badge bad">perlu perbaikan</span>@elseif($r->diterima) <span class="badge ok">diterima</span>@endif
          @if($r->catatan_pemeriksa)<br><small><b>Catatan pemeriksa:</b> {{ $r->catatan_pemeriksa }}</small>@endif
        </td>
        <td>
          Lembar:
          @foreach(explode(',', $r->berkas) as $b)
            @php [$id, $n, $tipe] = explode(':', $b); @endphp
            <a href="{{ route('unggah.lihat', $id) }}" data-pratinjau="{{ $tipe === 'pdf' ? 'pdf' : 'gambar' }}" data-unduh="{{ route('unggah.berkas', $id) }}" data-judul="{{ $jenis[$r->jenis] }} – lembar {{ $n }}" title="Lihat lembar {{ $n }}" style="display:inline-block;padding:2px 6px">{{ $n }}</a>
          @endforeach
          @unless($r->diterima)
          <a class="btn kecil alt" href="{{ route('unggah.lembar.edit', $r->paket) }}" style="margin-left:8px">Edit</a>
          <form method="post" action="{{ route('unggah.lembar.hapus', $r->paket) }}" style="display:inline-block;margin-left:8px" onsubmit="return confirm('Hapus instrumen ini beserta semua lembarnya?')">@csrf<button class="btn kecil bahaya" type="submit">Hapus</button></form>
          @endunless
        </td>
      </tr>
      @empty
      <tr><td colspan="3" class="kosong">Belum ada instrumen.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

@include('unggah.pratinjau')
