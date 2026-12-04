<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AlamatPengiriman;
use App\Models\Pelanggan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AlamatPengirimanApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            $alamat = AlamatPengiriman::with('pelanggan')->orderByDesc('id')->get();
        } else {
            $alamat = AlamatPengiriman::with('pelanggan')
                ->whereHas('pelanggan', function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->orWhere('email', $user->email);
                })
                ->orderByDesc('id')
                ->get();
        }

        return response()->json([
            'status' => 'success',
            'data' => $alamat,
        ]);
    }

    public function show(Request $request, AlamatPengiriman $alamat): JsonResponse
    {
        $alamat->load('pelanggan');
        $this->authorizeOwner($request, $alamat);

        return response()->json([
            'status' => 'success',
            'data' => $alamat,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';

        $rules = [
            'label' => ['required', 'string', 'max:50'],
            'alamat' => ['required', 'string', 'max:255'],
            'kota' => ['required', 'string', 'max:100'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kode_pos' => ['required', 'string', 'max:10'],
            'status' => ['required', 'string', 'max:20'],
        ];

        if ($isAdmin) {
            $rules['pelanggan_id'] = ['required', 'exists:daftar_pelanggan,id'];
        }

        $validated = $request->validate($rules);

        if (! $isAdmin) {
            $validated['pelanggan_id'] = Pelanggan::ensureForUser($user)->id;
        }

        $alamat = AlamatPengiriman::create($validated)->load('pelanggan');

        return response()->json([
            'status' => 'success',
            'message' => 'Alamat pengiriman berhasil ditambahkan.',
            'data' => $alamat,
        ], 201);
    }

    public function update(Request $request, AlamatPengiriman $alamat): JsonResponse
    {
        $alamat->load('pelanggan');
        $this->authorizeOwner($request, $alamat);

        $isAdmin = $request->user()->role === 'admin';

        $rules = [
            'label' => ['sometimes', 'required', 'string', 'max:50'],
            'alamat' => ['sometimes', 'required', 'string', 'max:255'],
            'kota' => ['sometimes', 'required', 'string', 'max:100'],
            'provinsi' => ['sometimes', 'required', 'string', 'max:100'],
            'kode_pos' => ['sometimes', 'required', 'string', 'max:10'],
            'status' => ['sometimes', 'required', 'string', 'max:20'],
        ];

        if ($isAdmin) {
            $rules['pelanggan_id'] = ['sometimes', 'required', 'exists:daftar_pelanggan,id'];
        }

        $validated = $request->validate($rules);

        if (! $isAdmin) {
            unset($validated['pelanggan_id']);
        }

        $alamat->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Alamat pengiriman berhasil diperbarui.',
            'data' => $alamat->fresh()->load('pelanggan'),
        ]);
    }

    public function destroy(Request $request, AlamatPengiriman $alamat): JsonResponse
    {
        $alamat->load('pelanggan');
        $this->authorizeOwner($request, $alamat);

        $alamat->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Alamat pengiriman berhasil dihapus.',
        ]);
    }

    private function authorizeOwner(Request $request, AlamatPengiriman $alamat): void
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            return;
        }

        abort_unless(
            $alamat->pelanggan && (
                $alamat->pelanggan->user_id === $user->id
                || $alamat->pelanggan->email === $user->email
            ),
            403
        );
    }
}
