<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index()
    {
        $vouchers = Voucher::orderByDesc('id')->get();

        return view('vouchers.index', compact('vouchers'));
    }

    public function create()
    {
        return view('vouchers.form');
    }

    public function store(Request $request)
    {
        Voucher::create($this->validated($request));

        return redirect()->route('vouchers.index')
            ->with('success', 'Voucher berhasil ditambahkan.');
    }

    public function edit(Voucher $voucher)
    {
        return view('vouchers.form', compact('voucher'));
    }

    public function update(Request $request, Voucher $voucher)
    {
        $voucher->update($this->validated($request));

        return redirect()->route('vouchers.index')
            ->with('success', 'Voucher berhasil diperbarui.');
    }

    public function destroy(Voucher $voucher)
    {
        $voucher->delete();

        return redirect()->route('vouchers.index')
            ->with('success', 'Voucher berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'kode' => 'required|string|max:50',
            'jenis' => 'required|in:Persen (%),Nominal (Rp)',
            'nilai' => 'required|integer|min:0',
            'syarat' => 'required|integer|min:0',
            'berlaku_mulai' => 'required|date',
            'berlaku_sampai' => 'required|date|after_or_equal:berlaku_mulai',
            'kuota' => 'nullable|integer|min:1',
        ], [
            'berlaku_mulai.required' => 'Waktu mulai berlaku wajib diisi.',
            'berlaku_sampai.required' => 'Waktu berakhir berlaku wajib diisi.',
            'berlaku_sampai.after_or_equal' => 'Waktu berakhir harus sama dengan atau setelah waktu mulai.',
            'kuota.integer' => 'Kuota pemakaian harus berupa angka.',
            'kuota.min' => 'Kuota pemakaian minimal 1.',
        ]);

        $data['berlaku_mulai'] = Voucher::normalizeStartDateTime($data['berlaku_mulai']);
        $data['berlaku_sampai'] = Voucher::normalizeEndDateTime($data['berlaku_sampai']);

        return $data;
    }
}
