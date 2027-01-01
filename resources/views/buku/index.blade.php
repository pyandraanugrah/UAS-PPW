<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Buku - Katalog Buku Laboratorium</title>
</head>
<body>

<h1>Katalog Buku Laboratorium</h1>

<p>
    Masuk sebagai {{ auth()->user()->name }} ({{ auth()->user()->role }})
</p>

<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit">Keluar</button>
</form>

@can('kelola-buku')
    <p>
        <a href="{{ route('buku.create') }}">Tambah Buku</a>
    </p>
@endcan

@if (session('status'))
    <p>{{ session('status') }}</p>
@endif

<h2>Pencarian dan Filter</h2>

<form method="GET" action="{{ route('buku.index') }}">
    @if (request()->filled('kategori'))
        <input type="hidden" name="kategori" value="{{ request()->query('kategori') }}">
    @endif

    <p>
        <label for="q">Cari judul</label>
        <input id="q" type="text" name="q" value="{{ request()->query('q') }}">
    </p>

    <p>
        <label for="kategori_id">Filter kategori</label>
        <select id="kategori_id" name="kategori_id">
            <option value="">Semua kategori</option>
            @foreach ($kategoris as $kategori)
                <option value="{{ $kategori->id }}"
                    @selected(request()->query('kategori_id') == $kategori->id)>
                    {{ $kategori->nama }}
                </option>
            @endforeach
        </select>
    </p>

    <button type="submit">Terapkan</button>
    <a href="{{ route('buku.index') }}">Reset</a>
</form>

<table border="1">
    <tr>
        <th>Kode</th>
        <th>Judul</th>
        <th>Kategori</th>
        @can('kelola-buku')
            <th>Aksi</th>
        @endcan
    </tr>

    @forelse ($bukus as $buku)
        <tr>
            <td>{{ $buku->kode }}</td>
            <td>{{ $buku->judul }}</td>
            <td>{{ $buku->kategori->nama }}</td>
            @can('kelola-buku')
                <td>
                    <a href="{{ route('buku.edit', $buku) }}">Ubah</a>

                    <form method="POST" action="{{ route('buku.destroy', $buku) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Hapus</button>
                    </form>
                </td>
            @endcan
        </tr>
    @empty
        <tr>
            <td colspan="{{ auth()->user()->role === 'admin' ? 4 : 3 }}">
                Tidak ada buku yang cocok.
            </td>
        </tr>
    @endforelse
</table>

</body>
</html>
