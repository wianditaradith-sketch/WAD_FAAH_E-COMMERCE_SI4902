<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ekspedisi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EkspedisiApiController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => Ekspedisi::orderBy('nama_ekspedisi')->get(),
        ]);
    }

    public function show(Ekspedisi $ekspedisi): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $ekspedisi,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:50', 'unique:ekspedisi,kode'],
            'nama_ekspedisi' => ['required', 'string', 'max:100'],
            'nomor_telepon' => ['required', 'string', 'max:30'],
            'layanan' => ['required', 'in:Reguler,Express,Kargo'],
            'zonasi' => ['required', 'string', 'max:100'],
        ]);

        $ekspedisi = Ekspedisi::create($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Data ekspedisi berhasil ditambahkan.',
            'data' => $ekspedisi,
        ], 201);
    }

    public function update(Request $request, Ekspedisi $ekspedisi): JsonResponse
    {
        $data = $request->validate([
            'nama_ekspedisi' => ['sometimes', 'required', 'string', 'max:100'],
            'nomor_telepon' => ['sometimes', 'required', 'string', 'max:30'],
            'layanan' => ['sometimes', 'required', 'in:Reguler,Express,Kargo'],
            'zonasi' => ['sometimes', 'required', 'string', 'max:100'],
        ]);

        $ekspedisi->update($data);

        return response()->json([
            'status' => 'success',
            'message' => 'Data ekspedisi berhasil diperbarui.',
            'data' => $ekspedisi->fresh(),
        ]);
    }

    public function destroy(Ekspedisi $ekspedisi): JsonResponse
    {
        $ekspedisi->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Data ekspedisi berhasil dihapus.',
        ]);
    }
}
