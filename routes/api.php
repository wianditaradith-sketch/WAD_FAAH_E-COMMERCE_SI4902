<?php

use App\Http\Controllers\Api\AlamatPengirimanApiController;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\EkspedisiApiController;
use App\Http\Controllers\Api\PelangganApiController;
use App\Http\Controllers\Api\ProdukApiController;
use App\Http\Controllers\Api\VoucherApiController;
use Illuminate\Support\Facades\Route;

// AUTH API
Route::post('/login', [AuthApiController::class, 'login'])->name('api.login');

// PUBLIC READ-ONLY ENDPOINTS
Route::get('/produk', [ProdukApiController::class, 'index'])->name('api.produk.index');
Route::get('/produk/{produk}', [ProdukApiController::class, 'show'])->whereNumber('produk')->name('api.produk.show');

Route::get('/ekspedisi', [EkspedisiApiController::class, 'index'])->name('api.ekspedisi.index');
Route::get('/ekspedisi/{ekspedisi}', [EkspedisiApiController::class, 'show'])->name('api.ekspedisi.show');

Route::get('/vouchers', [VoucherApiController::class, 'index'])->name('api.vouchers.index');
Route::post('/vouchers/cek', [VoucherApiController::class, 'check'])->name('api.vouchers.check');
Route::get('/vouchers/{voucher}', [VoucherApiController::class, 'show'])->whereNumber('voucher')->name('api.vouchers.show');

// AUTHENTICATED API (Bearer Token)
Route::middleware('auth.api')->group(function (): void {
    Route::get('/me', [AuthApiController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthApiController::class, 'logout'])->name('api.logout');

    // Redeem voucher (memotong kuota pemakaian)
    Route::post('/vouchers/{voucher}/redeem', [VoucherApiController::class, 'redeem'])
        ->whereNumber('voucher')
        ->name('api.vouchers.redeem');

    // Pelanggan & Alamat (user melihat/mengubah milik sendiri; admin semua)
    Route::get('/pelanggan', [PelangganApiController::class, 'index'])->name('api.pelanggan.index');
    Route::get('/pelanggan/{pelanggan}', [PelangganApiController::class, 'show'])->whereNumber('pelanggan')->name('api.pelanggan.show');
    Route::match(['put', 'patch'], '/pelanggan/{pelanggan}', [PelangganApiController::class, 'update'])
        ->whereNumber('pelanggan')
        ->name('api.pelanggan.update');

    Route::get('/alamat', [AlamatPengirimanApiController::class, 'index'])->name('api.alamat.index');
    Route::get('/alamat/{alamat}', [AlamatPengirimanApiController::class, 'show'])->whereNumber('alamat')->name('api.alamat.show');
    Route::post('/alamat', [AlamatPengirimanApiController::class, 'store'])->name('api.alamat.store');
    Route::match(['put', 'patch'], '/alamat/{alamat}', [AlamatPengirimanApiController::class, 'update'])
        ->whereNumber('alamat')
        ->name('api.alamat.update');
    Route::delete('/alamat/{alamat}', [AlamatPengirimanApiController::class, 'destroy'])
        ->whereNumber('alamat')
        ->name('api.alamat.destroy');

    // ADMIN-ONLY WRITE ENDPOINTS
    Route::middleware('role:admin')->group(function (): void {
        Route::post('/produk', [ProdukApiController::class, 'store'])->name('api.produk.store');
        Route::match(['put', 'patch'], '/produk/{produk}', [ProdukApiController::class, 'update'])
            ->whereNumber('produk')
            ->name('api.produk.update');
        Route::delete('/produk/{produk}', [ProdukApiController::class, 'destroy'])
            ->whereNumber('produk')
            ->name('api.produk.destroy');

        Route::post('/vouchers', [VoucherApiController::class, 'store'])->name('api.vouchers.store');
        Route::match(['put', 'patch'], '/vouchers/{voucher}', [VoucherApiController::class, 'update'])
            ->whereNumber('voucher')
            ->name('api.vouchers.update');
        Route::delete('/vouchers/{voucher}', [VoucherApiController::class, 'destroy'])
            ->whereNumber('voucher')
            ->name('api.vouchers.destroy');

        Route::post('/ekspedisi', [EkspedisiApiController::class, 'store'])->name('api.ekspedisi.store');
        Route::match(['put', 'patch'], '/ekspedisi/{ekspedisi}', [EkspedisiApiController::class, 'update'])
            ->name('api.ekspedisi.update');
        Route::delete('/ekspedisi/{ekspedisi}', [EkspedisiApiController::class, 'destroy'])
            ->name('api.ekspedisi.destroy');

        Route::post('/pelanggan', [PelangganApiController::class, 'store'])->name('api.pelanggan.store');
        Route::delete('/pelanggan/{pelanggan}', [PelangganApiController::class, 'destroy'])
            ->whereNumber('pelanggan')
            ->name('api.pelanggan.destroy');
    });
});
