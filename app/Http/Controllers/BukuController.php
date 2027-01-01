<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BukuController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'q' => ['nullable', 'max:255'],
            'kategori_id' => ['nullable', 'integer', 'exists:kategoris,id'],
            'kategori' => ['nullable', 'max:255'],
        ]);

        // Setiap kondisi diterapkan terpisah (AND) agar pencarian judul dan
        // filter kategori dapat dikombinasikan.
        $query = Buku::with('kategori')->orderBy('id')
            ->when($request->filled('q'), function ($builder) use ($filter) {
                $builder->where('judul', 'like', '%'.trim($filter['q']).'%');
            })
            ->when($request->filled('kategori_id'), function ($builder) use ($filter) {
                $builder->where('kategori_id', $filter['kategori_id']);
            })
            ->when($request->filled('kategori'), function ($builder) use ($filter) {
                $builder->whereHas('kategori', function ($kategori) use ($filter) {
                    $kategori->where('nama', 'like', '%'.trim($filter['kategori']).'%');
                });
            });

        return view('buku.index', [
            'bukus' => $query->get(),
            'kategoris' => Kategori::orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('buku.form', [
            'buku' => new Buku(),
            'kategoris' => Kategori::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'max:10', 'unique:bukus,kode'],
            'judul' => ['required', 'max:255'],
            'kategori_id' => ['required', 'exists:kategoris,id'],
        ]);

        Buku::create($data);

        return redirect()->route('buku.index')->with('status', 'Buku berhasil ditambahkan.');
    }

    public function edit(Buku $buku): View
    {
        return view('buku.form', [
            'buku' => $buku,
            'kategoris' => Kategori::orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, Buku $buku): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'max:10', Rule::unique('bukus', 'kode')->ignore($buku->id)],
            'judul' => ['required', 'max:255'],
            'kategori_id' => ['required', 'exists:kategoris,id'],
        ]);

        $buku->update($data);

        return redirect()->route('buku.index')->with('status', 'Buku berhasil diperbarui.');
    }

    public function destroy(Buku $buku): RedirectResponse
    {
        $buku->delete();

        return redirect()->route('buku.index')->with('status', 'Buku berhasil dihapus.');
    }
}
