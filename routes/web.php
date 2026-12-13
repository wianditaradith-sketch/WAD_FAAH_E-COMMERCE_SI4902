<?php

use App\Http\Controllers\AlamatPengirimanController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EkspedisiController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\ProdukController;
use App\Http\Controllers\VoucherController;
use Illuminate\Support\Facades\Route;

// HALAMAN AWAL
Route::redirect('/', '/dashboard');

// LOGIN
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
}); 

// HALAMAN SETELAH LOGIN
Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // PENGATURAN KATA SANDI PENGGUNA
    Route::get('/akun/password', [AuthController::class, 'showPasswordForm'])->name('password.edit');
    Route::put('/akun/password', [AuthController::class, 'updatePassword'])->name('password.update');

    // DASHBOARD TEL-MERCE
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // VOUCHER
    Route::get('/vouchers', [VoucherController::class, 'index'])
        ->name('vouchers.index');

    Route::middleware('role:admin')->group(function () {
        Route::resource('vouchers', VoucherController::class)
            ->except(['index', 'show']);
    });

    // EKSPEDISI
    Route::get('/ekspedisi', [EkspedisiController::class, 'index'])
        ->name('ekspedisi.index');

    Route::middleware('role:admin')->group(function () {
        Route::resource('ekspedisi', EkspedisiController::class)
            ->except(['index', 'show']);
    });

    // PELANGGAN
    Route::resource('pelanggan', PelangganController::class)
        ->only(['index', 'edit', 'update']);

    Route::middleware('role:admin')->group(function () {
        Route::resource('pelanggan', PelangganController::class)
            ->only(['create', 'store', 'destroy']);
    });

    // ALAMAT PENGIRIMAN
    Route::resource('alamat', AlamatPengirimanController::class)
        ->except(['show']);

    // KATALOG PRODUK & DETAIL PRODUK
    Route::get('/produk', [ProdukController::class, 'index'])
        ->name('produk.index');

    Route::middleware('role:admin')->group(function () {
        Route::resource('produk', ProdukController::class)
            ->except(['index', 'show']);
    });

    Route::get('/produk/{produk}', [ProdukController::class, 'show'])
        ->whereNumber('produk')
        ->name('produk.show');

    // KERANJANG BELANJA (Khusus Pelanggan)
    Route::middleware('role:user')->group(function () {
        Route::get('/keranjang', [CartController::class, 'index'])->name('keranjang.index');
        Route::post('/keranjang', [CartController::class, 'store'])->name('keranjang.store');
        Route::patch('/keranjang/{cartItem}', [CartController::class, 'update'])
            ->whereNumber('cartItem')
            ->name('keranjang.update');
        Route::delete('/keranjang/{cartItem}', [CartController::class, 'destroy'])->name('keranjang.destroy');
        Route::post('/keranjang/voucher', [CartController::class, 'applyVoucher'])->name('keranjang.voucher.apply');
        Route::delete('/keranjang/voucher', [CartController::class, 'removeVoucher'])->name('keranjang.voucher.remove');
        Route::post('/keranjang/checkout', [CartController::class, 'checkout'])->name('keranjang.checkout');
    });

});
// API PRODUK
Route::get('/api/produk', function () {
    return \App\Models\Produk::all();
});

// API EKSPEDISI
Route::get('/api/ekspedisi', function () {
    return \App\Models\Ekspedisi::all();
});