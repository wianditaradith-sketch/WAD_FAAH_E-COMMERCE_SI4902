@extends('layouts.app')

@section('title', 'Keranjang Belanja')
@section('page-title', 'Keranjang Belanja')
@section('page-subtitle', 'Kelola item belanja, voucher promo, dan lanjutkan checkout')

@section('content')

@if($items->isEmpty())
    <div class="card">
        <div class="empty-state">
            <p style="margin-bottom: 10px;">Keranjang belanja Anda masih kosong.</p>
            @if(request('kode'))
                <p style="margin-bottom: 16px; color: var(--primary); font-size: 13px;">
                    Kode voucher <span class="code-tag">{{ request('kode') }}</span> siap dipakai setelah Anda menambahkan produk ke keranjang.
                </p>
            @endif
            <a href="{{ route('produk.index') }}" class="btn btn-primary">
                Belanja di Katalog Produk
            </a>
        </div>
    </div>
@else
    <div class="cart-layout">

        {{-- DAFTAR ITEM KERANJANG --}}
        <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
                <div>
                    <h3>Item di Keranjang ({{ $items->sum('qty') }})</h3>
                    <p>Sesuaikan jumlah produk sebelum melakukan checkout.</p>
                </div>

                <a href="{{ route('produk.index') }}" class="btn btn-secondary btn-sm">
                    + Tambah Produk Lain
                </a>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Harga</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($items as $item)
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        @if($item->produk->foto)
                                            <img src="{{ asset('storage/' . $item->produk->foto) }}"
                                                 alt="{{ $item->produk->nama }}"
                                                 width="48"
                                                 height="48"
                                                 style="object-fit: cover; border-radius: 6px;">
                                        @endif
                                        <div>
                                            <a href="{{ route('produk.show', $item->produk->id) }}"
                                               style="font-weight: 700; color: var(--text-main); text-decoration: none;">
                                                {{ $item->produk->nama }}
                                            </a>
                                            <div style="font-size: 12px; color: var(--text-muted);">
                                                {{ $item->produk->warna }} / {{ $item->produk->ukuran }} &middot; Stok: {{ $item->produk->stok }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td>Rp {{ number_format($item->produk->harga, 0, ',', '.') }}</td>

                                <td>
                                    <form action="{{ route('keranjang.update', $item->id) }}"
                                          method="POST"
                                          style="display: flex; align-items: center; gap: 6px;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number"
                                               name="qty"
                                               class="form-control"
                                               style="width: 72px; padding: 6px 8px;"
                                               min="1"
                                               max="{{ max(1, $item->produk->stok) }}"
                                               value="{{ $item->qty }}"
                                               aria-label="Jumlah {{ $item->produk->nama }}">
                                        <button type="submit" class="btn btn-secondary btn-sm">Update</button>
                                    </form>
                                </td>

                                <td>
                                    <strong>Rp {{ number_format($item->produk->harga * $item->qty, 0, ',', '.') }}</strong>
                                </td>

                                <td>
                                    <form action="{{ route('keranjang.destroy', $item->id) }}"
                                          method="POST"
                                          onsubmit="return confirm('Hapus item ini dari keranjang?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger-outline btn-sm">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- RINGKASAN VOUCHER & CHECKOUT --}}
        <div class="card" style="margin-bottom: 0;">
            <div class="card-header">
                <div>
                    <h3>Ringkasan Pesanan</h3>
                    <p>Terapkan kode voucher dan pilih pengiriman.</p>
                </div>
            </div>

            {{-- FORM VOUCHER --}}
            <div style="margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--border-light);">
                @if($errors->has('voucher'))
                    <div class="alert alert-danger" style="margin-bottom: 12px;">
                        {{ $errors->first('voucher') }}
                    </div>
                @endif

                @if($appliedVoucher)
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; background: var(--success-bg); border: 1px solid var(--success-border); padding: 10px 12px; border-radius: 8px;">
                        <div>
                            <strong style="color: var(--success); font-size: 13px;">Voucher {{ $appliedVoucher->kode }} aktif</strong>
                            <div style="font-size: 12px; color: var(--text-muted);">
                                Potongan: Rp {{ number_format($diskon, 0, ',', '.') }}
                            </div>
                        </div>

                        <form action="{{ route('keranjang.voucher.remove') }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger-outline btn-sm">Lepas</button>
                        </form>
                    </div>
                @else
                    <form action="{{ route('keranjang.voucher.apply') }}" method="POST" style="display: flex; gap: 8px;">
                        @csrf
                        <input type="text"
                               name="kode"
                               class="form-control"
                               placeholder="Masukkan kode voucher"
                               value="{{ old('kode', request('kode')) }}"
                               aria-label="Kode Voucher">
                        <button type="submit" class="btn btn-secondary">Pakai</button>
                    </form>

                    @if($voucherAktif->isNotEmpty())
                        <p class="form-hint" style="margin-top: 8px;">
                            Voucher aktif saat ini:
                            @foreach($voucherAktif as $va)
                                <span class="code-tag" style="margin-right: 4px;">
                                    {{ $va->kode }}@if($va->kuota !== null) (sisa {{ $va->sisaKuota() }})@endif
                                </span>
                            @endforeach
                        </p>
                    @endif
                @endif
            </div>

            {{-- FORM PENGIRIMAN & CHECKOUT --}}
            <form action="{{ route('keranjang.checkout') }}" method="POST">
                @csrf

                <div class="form-group">
                    <label for="alamat_id">Alamat Pengiriman</label>
                    @if($alamatList->isNotEmpty())
                        <select name="alamat_id" id="alamat_id" class="form-control">
                            @foreach($alamatList as $al)
                                <option value="{{ $al->id }}">
                                    {{ $al->label }} - {{ $al->alamat }}, {{ $al->kota }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <p class="form-hint">
                            Belum ada alamat pengiriman tersimpan.
                            <a href="{{ route('alamat.create') }}">Tambah alamat</a> terlebih dahulu jika diperlukan.
                        </p>
                    @endif
                </div>

                @if($ekspedisiList->isNotEmpty())
                    <div class="form-group">
                        <label for="ekspedisi_kode">Kurir Ekspedisi</label>
                        <select name="ekspedisi_kode" id="ekspedisi_kode" class="form-control">
                            @foreach($ekspedisiList as $eks)
                                <option value="{{ $eks->kode }}">
                                    {{ $eks->nama_ekspedisi }} ({{ $eks->layanan }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div style="margin-top: 16px;">
                    <div class="cart-summary-row">
                        <span>Subtotal Produk</span>
                        <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>

                    @if($diskon > 0)
                        <div class="cart-summary-row" style="color: var(--success);">
                            <span>Diskon Voucher</span>
                            <span>- Rp {{ number_format($diskon, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <div class="cart-summary-row cart-summary-total">
                        <span>Total Bayar</span>
                        <span>Rp {{ number_format($total, 0, ',', '.') }}</span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 18px;">
                    Checkout Sekarang
                </button>
            </form>
        </div>

    </div>
@endif

@endsection
