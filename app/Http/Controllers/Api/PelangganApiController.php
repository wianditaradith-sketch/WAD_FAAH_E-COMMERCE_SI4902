<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PelangganApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role === 'admin') {
            $data = Pelanggan::with('alamatPengiriman')->orderByDesc('id')->get();
        } else {
            $profil = Pelanggan::ensureForUser($user)->load('alamatPengiriman');
            $data = collect([$profil]);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function show(Request $request, Pelanggan $pelanggan): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'admin') {
            abort_unless($pelanggan->user_id === $user->id, 403);
        }

        $pelanggan->load('alamatPengiriman');

        return response()->json([
            'status' => 'success',
            'data' => $pelanggan,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:daftar_pelanggan,email', 'unique:users,email'],
            'no_hp' => ['required', 'string', 'max:20'],
            'member' => ['required', 'in:Gold,Platinum,Silver'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $pelanggan = DB::transaction(function () use ($validated): Pelanggan {
            $user = User::create([
                'name' => $validated['nama'],
                'email' => $validated['email'],
                'password' => $validated['password'] ?? 'user123',
                'role' => 'user',
            ]);

            return Pelanggan::create([
                'user_id' => $user->id,
                'nama' => $validated['nama'],
                'email' => $validated['email'],
                'no_hp' => $validated['no_hp'],
                'member' => $validated['member'],
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Pelanggan berhasil dibuat.',
            'data' => $pelanggan,
        ], 201);
    }

    public function update(Request $request, Pelanggan $pelanggan): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';

        if (! $isAdmin) {
            abort_unless($pelanggan->user_id === $user->id, 403);
        }

        $rules = [
            'nama' => ['sometimes', 'required', 'string', 'max:100'],
            'no_hp' => ['sometimes', 'required', 'string', 'max:20'],
            'member' => ['sometimes', 'required', 'in:Gold,Platinum,Silver'],
        ];

        if ($isAdmin) {
            $rules['email'] = [
                'sometimes',
                'required',
                'email',
                'max:100',
                Rule::unique('daftar_pelanggan', 'email')->ignore($pelanggan->id),
                Rule::unique('users', 'email')->ignore($pelanggan->user_id),
            ];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($pelanggan, $validated, $isAdmin): void {
            $pelanggan->update($validated);

            if ($pelanggan->user) {
                $userUpdates = [];
                if (isset($validated['nama'])) {
                    $userUpdates['name'] = $validated['nama'];
                }
                if ($isAdmin && isset($validated['email'])) {
                    $userUpdates['email'] = $validated['email'];
                }
                if ($userUpdates !== []) {
                    $pelanggan->user->update($userUpdates);
                }
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Data pelanggan berhasil diperbarui.',
            'data' => $pelanggan->fresh(),
        ]);
    }

    public function destroy(Pelanggan $pelanggan): JsonResponse
    {
        DB::transaction(function () use ($pelanggan): void {
            if ($pelanggan->user) {
                $pelanggan->user->delete();
            }
            $pelanggan->delete();
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Data pelanggan berhasil dihapus.',
        ]);
    }
}
