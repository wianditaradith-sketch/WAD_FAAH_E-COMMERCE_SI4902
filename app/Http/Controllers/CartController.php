<?php

namespace App\Http\Controllers;

use App\Models\AlamatPengiriman;
use App\Models\CartItem;
use App\Models\Ekspedisi;
use App\Models\Produk;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $items = CartItem::with('produk')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get()
            ->filter(fn (CartItem $item) => $item->produk !== null)
            ->values();

        $subtotal = (int) $items->sum(fn (CartItem $item) => $item->produk->harga * $item->qty);

        $voucherKode = session('cart_voucher_kode');
        $appliedVoucher = null;
        $diskon = 0;

        if ($voucherKode && $subtotal > 0) {
            $candidate = Voucher::whereRaw('LOWER(kode) = ?', [strtolower($voucherKode)])->first();

            if ($candidate && $candidate->isAvailable() && $subtotal >= $candidate->syarat) {
                $appliedVoucher = $candidate;
                $diskon = $candidate->hitungDiskon($subtotal);
            } else {
                session()->forget('cart_voucher_kode');
            }
        }

        $total = max(0, $subtotal - $diskon);

        $alamatList = AlamatPengiriman::with('pelanggan')
            ->whereHas('pelanggan', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhere('email', $user->email);
            })
            ->orderByDesc('id')
            ->get();

        $ekspedisiList = Ekspedisi::orderBy('nama_ekspedisi')->get();
        $voucherAktif = Voucher::orderByDesc('id')
            ->get()
            ->filter(fn (Voucher $v) => $v->isAvailable())
            ->values();

        return view('keranjang.index', compact(
            'items',
            'subtotal',
            'diskon',
            'total',
            'appliedVoucher',
            'alamatList',
            'ekspedisiList',
            'voucherAktif'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'produk_id' => ['required', 'integer', 'exists:produks,id'],
            'qty' => ['nullable', 'integer', 'min:1'],
        ]);

        $produk = Produk::findOrFail($validated['produk_id']);
        $tambahQty = (int) ($validated['qty'] ?? 1);

        if ($produk->stok <= 0) {
            return back()->withErrors(['cart' => "Stok produk {$produk->nama} sedang habis."]);
        }

        $existing = CartItem::where('user_id', $request->user()->id)
            ->where('produk_id', $produk->id)
            ->first();

        $newQty = ($existing ? $existing->qty : 0) + $tambahQty;

        if ($newQty > $produk->stok) {
            return back()->withErrors([
                'cart' => "Jumlah melebihi stok tersedia untuk {$produk->nama} (sisa stok: {$produk->stok}).",
            ]);
        }

        CartItem::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'produk_id' => $produk->id,
            ],
            [
                'qty' => $newQty,
            ]
        );

        return back()->with('success', "{$produk->nama} berhasil ditambahkan ke keranjang.");
    }

    public function update(Request $request, CartItem $cartItem)
    {
        abort_unless($cartItem->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        $produk = $cartItem->produk;

        if (! $produk || $validated['qty'] > $produk->stok) {
            return back()->withErrors([
                'cart' => 'Jumlah melebihi stok produk yang tersedia.',
            ]);
        }

        $cartItem->update(['qty' => $validated['qty']]);

        return redirect()->route('keranjang.index')
            ->with('success', 'Jumlah item keranjang diperbarui.');
    }

    public function destroy(Request $request, CartItem $cartItem)
    {
        abort_unless($cartItem->user_id === $request->user()->id, 403);

        $cartItem->delete();

        return redirect()->route('keranjang.index')
            ->with('success', 'Produk dihapus dari keranjang.');
    }

    public function applyVoucher(Request $request)
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50'],
        ], [
            'kode.required' => 'Masukkan kode voucher terlebih dahulu.',
        ]);

        $voucher = Voucher::whereRaw('LOWER(kode) = ?', [strtolower(trim($validated['kode']))])->first();

        if (! $voucher) {
            return back()->withErrors(['voucher' => 'Kode voucher tidak ditemukan.']);
        }

        if (! $voucher->isValidAt()) {
            return back()->withErrors(['voucher' => "Voucher {$voucher->kode} sudah kadaluarsa atau belum berlaku."]);
        }

        if (! $voucher->hasRemainingQuota()) {
            return back()->withErrors(['voucher' => "Kuota pemakaian voucher {$voucher->kode} sudah habis."]);
        }

        $subtotal = $this->userSubtotal($request->user()->id);

        if ($subtotal < $voucher->syarat) {
            return back()->withErrors([
                'voucher' => 'Minimal belanja untuk voucher '.$voucher->kode.' adalah Rp '.number_format($voucher->syarat, 0, ',', '.').'.',
            ]);
        }

        session(['cart_voucher_kode' => $voucher->kode]);

        return redirect()->route('keranjang.index')
            ->with('success', "Voucher {$voucher->kode} berhasil diterapkan.");
    }

    public function removeVoucher()
    {
        session()->forget('cart_voucher_kode');

        return redirect()->route('keranjang.index')
            ->with('success', 'Voucher dilepas dari keranjang.');
    }

    public function checkout(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'alamat_id' => ['nullable', 'integer', 'exists:alamat_pengiriman,id'],
            'ekspedisi_kode' => ['nullable', 'string', 'exists:ekspedisi,kode'],
        ]);

        $ringkasan = null;

        $error = DB::transaction(function () use ($user, $validated, &$ringkasan) {
            $items = CartItem::where('user_id', $user->id)->get();

            if ($items->isEmpty()) {
                return 'Keranjang belanja masih kosong.';
            }

            if (! empty($validated['alamat_id']) && $user->role !== 'admin') {
                $milikSendiri = AlamatPengiriman::where('id', $validated['alamat_id'])
                    ->whereHas('pelanggan', function ($query) use ($user) {
                        $query->where('user_id', $user->id)
                            ->orWhere('email', $user->email);
                    })
                    ->exists();

                if (! $milikSendiri) {
                    return 'Alamat pengiriman tidak valid untuk akun Anda.';
                }
            }

            $subtotal = 0;

            foreach ($items as $item) {
                $produk = Produk::where('id', $item->produk_id)->lockForUpdate()->first();

                if (! $produk) {
                    return 'Salah satu produk di keranjang sudah tidak tersedia.';
                }

                if ($produk->stok < $item->qty) {
                    return "Stok {$produk->nama} tidak mencukupi (tersedia {$produk->stok}).";
                }

                $subtotal += (int) ($produk->harga * $item->qty);
            }

            $diskon = 0;
            $kodeDipakai = null;

            if ($voucherKode = session('cart_voucher_kode')) {
                $voucher = Voucher::whereRaw('LOWER(kode) = ?', [strtolower($voucherKode)])
                    ->lockForUpdate()
                    ->first();

                if (! $voucher || ! $voucher->isValidAt() || $subtotal < $voucher->syarat) {
                    session()->forget('cart_voucher_kode');

                    return 'Voucher tidak lagi valid atau telah kadaluarsa. Silakan periksa kembali.';
                }

                if (! $voucher->hasRemainingQuota()) {
                    session()->forget('cart_voucher_kode');

                    return "Kuota pemakaian voucher {$voucher->kode} sudah habis.";
                }

                $diskon = $voucher->hitungDiskon($subtotal);
                $kodeDipakai = $voucher->kode;
                $voucher->increment('terpakai');
            }

            foreach ($items as $item) {
                Produk::where('id', $item->produk_id)->decrement('stok', $item->qty);
            }

            CartItem::where('user_id', $user->id)->delete();
            session()->forget('cart_voucher_kode');

            $totalBayar = max(0, $subtotal - $diskon);
            $ringkasan = 'Pesanan berhasil diproses! Total pembayaran: Rp '.number_format($totalBayar, 0, ',', '.')
                .($kodeDipakai ? " (Voucher {$kodeDipakai} diterapkan)." : '.');

            return null;
        });

        if ($error !== null) {
            return redirect()->route('keranjang.index')->withErrors(['cart' => $error]);
        }

        return redirect()->route('keranjang.index')->with('success', $ringkasan);
    }

    private function userSubtotal(int $userId): int
    {
        return (int) CartItem::with('produk')
            ->where('user_id', $userId)
            ->get()
            ->filter(fn (CartItem $item) => $item->produk !== null)
            ->sum(fn (CartItem $item) => $item->produk->harga * $item->qty);
    }

    private function hitungDiskon(Voucher $voucher, int $subtotal): int
    {
        return $voucher->hitungDiskon($subtotal);
    }
}
