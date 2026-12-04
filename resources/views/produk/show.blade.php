@extends('layouts.app')

@section('title', 'Detail Produk - ' . $produk->nama)
@section('page-title', 'Detail Produk')
@section('page-subtitle', 'Informasi lengkap produk ' . $produk->nama)

@section('content')

<div class="card">

    <div class="card-header">
        <div>
            <h3>Detail Produk</h3>
            <p>Spesifikasi lengkap dan ketersediaan stok produk.</p>
        </div>

        <div class="action-buttons">
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('produk.edit', $produk->id) }}" class="btn btn-primary btn-sm">
                    Edit Produk
                </a>
            @endif

            <a href="{{ route('produk.index') }}" class="btn btn-secondary btn-sm">
                Kembali ke Katalog
            </a>
        </div>
    </div>

    <div class="detail-layout">
        <div class="detail-photo-box">
            @if($produk->foto)
                <img src="{{ asset('storage/' . $produk->foto) }}" alt="{{ $produk->nama }}">
            @else
                <div style="color: var(--text-muted); font-size: 14px; padding: 24px; text-align: center;">
                    Tidak ada foto produk
                </div>
            @endif
        </div>

        <div>
            <p class="detail-meta-kicker">NAMA PRODUK</p>
            <h2 class="detail-meta-title">{{ $produk->nama }}</h2>

            <div class="detail-specs-grid">
                <div class="detail-spec-item">
                    <small>MEREK</small>
                    <span>{{ $produk->merek }}</span>
                </div>

                <div class="detail-spec-item">
                    <small>KATEGORI</small>
                    <span>{{ $produk->kategori }}</span>
                </div>

                <div class="detail-spec-item">
                    <small>VARIAN</small>
                    <span>{{ $produk->warna }} / {{ $produk->ukuran }}</span>
                </div>

                <div class="detail-spec-item">
                    <small>BERAT</small>
                    <span>{{ $produk->berat }} gram</span>
                </div>

                <div class="detail-spec-item">
                    <small>STOK</small>
                    <span>{{ $produk->stok > 0 ? $produk->stok : 'Habis (0)' }}</span>
                </div>

                <div class="detail-spec-item">
                    <small>HARGA</small>
                    <span class="detail-spec-price">Rp {{ number_format($produk->harga, 0, ',', '.') }}</span>
                </div>

                <div class="detail-spec-item">
                    <small>SKU</small>
                    <span><span class="code-tag">{{ $produk->sku }}</span></span>
                </div>
            </div>

            @if(auth()->user()->role !== 'admin')
                <form action="{{ route('keranjang.store') }}" method="POST" style="display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px;">
                    @csrf
                    <input type="hidden" name="produk_id" value="{{ $produk->id }}">

                    <div class="form-group" style="margin-bottom: 0; width: 110px;">
                        <label for="qty">Jumlah</label>
                        <input type="number"
                               id="qty"
                               name="qty"
                               class="form-control"
                               min="1"
                               max="{{ max(1, $produk->stok) }}"
                               value="1"
                               {{ $produk->stok <= 0 ? 'disabled' : '' }}
                               required>
                    </div>

                    <button type="submit"
                            class="btn btn-primary"
                            style="min-height: 40px;"
                            {{ $produk->stok <= 0 ? 'disabled' : '' }}>
                        {{ $produk->stok > 0 ? '+ Tambah ke Keranjang' : 'Stok Habis' }}
                    </button>

                    <a href="{{ route('keranjang.index') }}" class="btn btn-secondary" style="min-height: 40px;">
                        Lihat Keranjang
                    </a>
                </form>
            @endif
        </div>
    </div>

</div>

@endsection
