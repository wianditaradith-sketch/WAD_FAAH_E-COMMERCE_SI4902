<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProdukApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));

        $query = Produk::query();

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('nama', 'like', "%{$search}%")
                    ->orWhere('merek', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }

        $produk = $query->latest()->get()->map(fn (Produk $item) => $this->formatProduk($item));

        return response()->json([
            'status' => 'success',
            'data' => $produk,
        ]);
    }

    public function show(Produk $produk): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->formatProduk($produk),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255', 'unique:produks,sku'],
            'merek' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:255'],
            'berat' => ['required', 'integer', 'min:0'],
            'warna' => ['required', 'string', 'max:255'],
            'ukuran' => ['required', 'string', 'max:50'],
            'stok' => ['required', 'integer', 'min:0'],
            'harga' => ['required', 'numeric', 'min:0'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('produk', 'public');
        }

        $produk = Produk::create($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Produk berhasil ditambahkan.',
            'data' => $this->formatProduk($produk),
        ], 201);
    }

    public function update(Request $request, Produk $produk): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['sometimes', 'required', 'string', 'max:255'],
            'sku' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('produks', 'sku')->ignore($produk->id),
            ],
            'merek' => ['sometimes', 'required', 'string', 'max:255'],
            'kategori' => ['sometimes', 'required', 'string', 'max:255'],
            'berat' => ['sometimes', 'required', 'integer', 'min:0'],
            'warna' => ['sometimes', 'required', 'string', 'max:255'],
            'ukuran' => ['sometimes', 'required', 'string', 'max:50'],
            'stok' => ['sometimes', 'required', 'integer', 'min:0'],
            'harga' => ['sometimes', 'required', 'numeric', 'min:0'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('foto')) {
            if ($produk->foto) {
                Storage::disk('public')->delete($produk->foto);
            }

            $data['foto'] = $request->file('foto')->store('produk', 'public');
        }

        $produk->update($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Produk berhasil diperbarui.',
            'data' => $this->formatProduk($produk->fresh()),
        ]);
    }

    public function destroy(Produk $produk): JsonResponse
    {
        if ($produk->foto) {
            Storage::disk('public')->delete($produk->foto);
        }

        $produk->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Produk berhasil dihapus.',
        ]);
    }

    private function formatProduk(Produk $produk): array
    {
        return [
            'id' => $produk->id,
            'nama' => $produk->nama,
            'sku' => $produk->sku,
            'merek' => $produk->merek,
            'kategori' => $produk->kategori,
            'berat' => (int) $produk->berat,
            'warna' => $produk->warna,
            'ukuran' => $produk->ukuran,
            'stok' => (int) $produk->stok,
            'harga' => (float) $produk->harga,
            'foto' => $produk->foto,
            'foto_url' => $produk->foto ? asset('storage/'.$produk->foto) : null,
            'created_at' => $produk->created_at?->toIso8601String(),
            'updated_at' => $produk->updated_at?->toIso8601String(),
        ];
    }
}
