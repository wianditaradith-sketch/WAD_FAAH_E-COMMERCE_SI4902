<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VoucherApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $vouchers = Voucher::orderByDesc('id')->get();

        if ($request->boolean('aktif')) {
            $vouchers = $vouchers->filter(fn (Voucher $v) => $v->isAvailable())->values();
        }

        return response()->json([
            'status' => 'success',
            'data' => $vouchers->map(fn (Voucher $v) => $this->formatVoucher($v))->values(),
        ]);
    }

    public function show(Voucher $voucher): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->formatVoucher($voucher),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $voucher = Voucher::create($this->validated($request));

        return response()->json([
            'status' => 'success',
            'message' => 'Voucher berhasil dibuat.',
            'data' => $this->formatVoucher($voucher),
        ], 201);
    }

    public function update(Request $request, Voucher $voucher): JsonResponse
    {
        $voucher->update($this->validated($request));

        return response()->json([
            'status' => 'success',
            'message' => 'Voucher berhasil diperbarui.',
            'data' => $this->formatVoucher($voucher->fresh()),
        ]);
    }

    public function destroy(Voucher $voucher): JsonResponse
    {
        $voucher->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Voucher berhasil dihapus.',
        ]);
    }

    public function check(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50'],
            'subtotal' => ['nullable', 'integer', 'min:0'],
        ]);

        $voucher = Voucher::whereRaw('LOWER(kode) = ?', [strtolower(trim($validated['kode']))])->first();

        if (! $voucher) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode voucher tidak ditemukan.',
            ], 404);
        }

        if (! $voucher->isValidAt()) {
            return response()->json([
                'status' => 'error',
                'message' => "Voucher {$voucher->kode} {$voucher->statusLabel()} (di luar waktu berlaku).",
                'data' => $this->formatVoucher($voucher),
            ], 422);
        }

        if (! $voucher->hasRemainingQuota()) {
            return response()->json([
                'status' => 'error',
                'message' => "Kuota pemakaian voucher {$voucher->kode} sudah habis.",
                'data' => $this->formatVoucher($voucher),
            ], 422);
        }

        $subtotal = (int) ($validated['subtotal'] ?? $voucher->syarat);

        if ($subtotal < $voucher->syarat) {
            return response()->json([
                'status' => 'error',
                'message' => 'Subtotal belum memenuhi syarat minimum belanja.',
                'data' => $this->formatVoucher($voucher),
            ], 422);
        }

        $diskon = $voucher->hitungDiskon($subtotal);

        return response()->json([
            'status' => 'success',
            'message' => 'Voucher valid dan dapat digunakan.',
            'data' => [
                'voucher' => $this->formatVoucher($voucher),
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total_bayar' => max(0, $subtotal - $diskon),
            ],
        ]);
    }

    public function redeem(Request $request, Voucher $voucher): JsonResponse
    {
        $validated = $request->validate([
            'subtotal' => ['nullable', 'integer', 'min:0'],
        ]);

        $result = DB::transaction(function () use ($voucher, $validated): array {
            $locked = Voucher::where('id', $voucher->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isValidAt()) {
                return [
                    'ok' => false,
                    'message' => "Voucher {$locked->kode} sudah kadaluarsa atau belum mulai.",
                    'voucher' => $locked,
                ];
            }

            if (! $locked->hasRemainingQuota()) {
                return [
                    'ok' => false,
                    'message' => "Kuota pemakaian voucher {$locked->kode} sudah habis.",
                    'voucher' => $locked,
                ];
            }

            $subtotal = (int) ($validated['subtotal'] ?? $locked->syarat);

            if ($subtotal < $locked->syarat) {
                return [
                    'ok' => false,
                    'message' => 'Subtotal belum memenuhi syarat minimum belanja.',
                    'voucher' => $locked,
                ];
            }

            $locked->increment('terpakai');
            $locked->refresh();

            $diskon = $locked->hitungDiskon($subtotal);

            return [
                'ok' => true,
                'voucher' => $locked,
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total_bayar' => max(0, $subtotal - $diskon),
            ];
        });

        if (! $result['ok']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message'],
                'data' => $this->formatVoucher($result['voucher']),
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => "Voucher {$result['voucher']->kode} berhasil digunakan.",
            'data' => [
                'voucher' => $this->formatVoucher($result['voucher']),
                'subtotal' => $result['subtotal'],
                'diskon' => $result['diskon'],
                'total_bayar' => $result['total_bayar'],
            ],
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:50'],
            'jenis' => ['required', 'in:Persen (%),Nominal (Rp)'],
            'nilai' => ['required', 'integer', 'min:0'],
            'syarat' => ['required', 'integer', 'min:0'],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_sampai' => ['required', 'date', 'after_or_equal:berlaku_mulai'],
            'kuota' => ['nullable', 'integer', 'min:1'],
        ]);

        $data['berlaku_mulai'] = Voucher::normalizeStartDateTime($data['berlaku_mulai']);
        $data['berlaku_sampai'] = Voucher::normalizeEndDateTime($data['berlaku_sampai']);

        return $data;
    }

    private function formatVoucher(Voucher $voucher): array
    {
        return [
            'id' => $voucher->id,
            'kode' => $voucher->kode,
            'jenis' => $voucher->jenis,
            'nilai' => (int) $voucher->nilai,
            'syarat' => (int) $voucher->syarat,
            'berlaku_mulai' => $voucher->berlaku_mulai?->toIso8601String(),
            'berlaku_sampai' => $voucher->berlaku_sampai?->toIso8601String(),
            'kuota' => $voucher->kuota,
            'terpakai' => (int) $voucher->terpakai,
            'sisa_kuota' => $voucher->sisaKuota(),
            'status' => $voucher->statusLabel(),
            'is_available' => $voucher->isAvailable(),
        ];
    }
}
