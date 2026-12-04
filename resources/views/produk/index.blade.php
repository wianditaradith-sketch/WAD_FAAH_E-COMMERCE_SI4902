@extends('layouts.app')

@section('title', 'Katalog Produk')
@section('page-title', auth()->user()->role === 'admin' ? 'Manajemen Produk' : 'Katalog Produk')
@section('page-subtitle', 'Temukan berbagai produk menarik di Tel-Merce')

@section('content')

<style>
    .produk-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        gap: 20px;
    }

    .produk-card {
        display: flex;
        flex-direction: column;
        background: white;
        border: 1px solid #eee8ff;
        border-radius: 12px;
        overflow: hidden;
        transition: .2s;
    }

    .produk-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(75, 41, 149, .10);
    }

    .produk-card-link {
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        text-decoration: none;
        color: inherit;
    }

    .produk-image {
        width: 100%;
        height: 190px;
        object-fit: cover;
        background: #f5f2ff;
        display: block;
    }

    .produk-image-empty {
        height: 190px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #f5f2ff;
        color: #8b819e;
    }

    .produk-info {
        padding: 16px;
        flex: 1 1 auto;
    }

    .produk-kategori-tag {
        display: inline-block;
        font-size: 11px;
        font-weight: 700;
        color: #6d28d9;
        background: #f5f2ff;
        padding: 2px 8px;
        border-radius: 6px;
        margin-bottom: 6px;
    }

    .produk-info h4 {
        margin: 0 0 6px;
        color: #35245c;
        font-size: 16px;
    }

    .produk-card-link:hover h4 {
        color: #6d45c5;
        text-decoration: underline;
    }

    .produk-harga {
        color: #6d28d9;
        font-size: 18px;
        font-weight: bold;
        margin: 10px 0 6px;
    }

    .produk-detail {
        color: #8b819e;
        font-size: 13px;
        margin: 4px 0;
    }

    .produk-stok {
        font-size: 12px;
        color: #4b2995;
        background: #f5f2ff;
        padding: 4px 9px;
        border-radius: 20px;
        display: inline-block;
        margin-top: 4px;
    }

    .produk-card-footer {
        display: flex;
        gap: 8px;
        padding: 12px 16px;
        border-top: 1px solid #f0ecf7;
        background: #faf9fd;
    }

    .produk-card-footer form {
        flex: 1 1 auto;
        margin: 0;
    }

    .produk-card-footer form button {
        width: 100%;
    }
</style>

@if(auth()->user()->role === 'admin')

    {{-- TAMPILAN ADMIN --}}
    <div class="card">

        <div class="card-header">
            <div>
                <h3>Daftar Produk</h3>
                <p>Kelola seluruh produk yang tersedia di Tel-Merce.</p>
            </div>

            <a href="{{ route('produk.create') }}" class="btn btn-primary">
                + Tambah Produk
            </a>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Gambar</th>
                        <th>Nama Produk</th>
                        <th>SKU</th>
                        <th>Merek</th>
                        <th>Kategori</th>
                        <th>Varian</th>
                        <th>Berat</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($produk as $i => $p)
                        <tr>
                            <td>{{ $i + 1 }}</td>

                            <td>
                                @if($p->foto)
                                    <a href="{{ route('produk.show', $p->id) }}">
                                        <img src="{{ asset('storage/' . $p->foto) }}"
                                             alt="{{ $p->nama }}"
                                             width="55"
                                             height="55"
                                             style="object-fit: cover; border-radius: 7px;">
                                    </a>
                                @else
                                    -
                                @endif
                            </td>

                            <td>
                                <a href="{{ route('produk.show', $p->id) }}" style="font-weight: 600; color: var(--text-main); text-decoration: none;">
                                    {{ $p->nama }}
                                </a>
                            </td>
                            <td><span class="code-tag">{{ $p->sku }}</span></td>
                            <td>{{ $p->merek }}</td>
                            <td>{{ $p->kategori }}</td>
                            <td>{{ $p->warna }} / {{ $p->ukuran }}</td>
                            <td>{{ $p->berat }} gram</td>
                            <td>Rp {{ number_format($p->harga, 0, ',', '.') }}</td>
                            <td>{{ $p->stok }}</td>

                            <td>
                                <div class="action-buttons">
                                    <a href="{{ route('produk.show', $p->id) }}"
                                       class="btn btn-secondary btn-sm">
                                        Detail
                                    </a>

                                    <a href="{{ route('produk.edit', $p->id) }}"
                                       class="btn btn-secondary btn-sm">
                                        Edit
                                    </a>

                                    <form action="{{ route('produk.destroy', $p->id) }}"
                                          method="POST"
                                          onsubmit="return confirm('Hapus produk ini?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-danger-outline btn-sm">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="empty-state">
                                    <p>Belum ada produk.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@else

    {{-- TAMPILAN PELANGGAN --}}
    <div class="card">

        <div class="card-header">
            <div>
                <h3>Jelajahi Produk</h3>
                <p>Klik produk untuk melihat detail lengkap atau tambahkan langsung ke keranjang.</p>
            </div>

            <a href="{{ route('keranjang.index') }}"
               class="cart-icon-btn"
               aria-label="Keranjang Belanja"
               title="Keranjang Belanja">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                @if(($cartBadgeCount ?? 0) > 0)
                    <span class="cart-icon-badge">{{ $cartBadgeCount }}</span>
                @endif
            </a>
        </div>

        <div class="catalog-filter-bar">
            <form action="{{ route('produk.index') }}" method="GET" class="catalog-search-form">
                @if($kategori !== '')
                    <input type="hidden" name="kategori" value="{{ $kategori }}">
                @endif

                <input type="search"
                       name="q"
                       class="form-control"
                       placeholder="Cari nama produk, merek, atau SKU..."
                       value="{{ $search }}"
                       aria-label="Cari produk">

                <button type="submit" class="btn btn-primary">Cari</button>

                @if($search !== '' || $kategori !== '')
                    <a href="{{ route('produk.index') }}" class="btn btn-secondary">Reset</a>
                @endif
            </form>

            <div class="category-chips" role="navigation" aria-label="Filter kategori produk">
                <a href="{{ route('produk.index', array_filter(['q' => $search])) }}"
                   class="category-chip {{ $kategori === '' ? 'active' : '' }}">
                    Semua Kategori
                </a>

                @foreach($daftarKategori as $kat)
                    <a href="{{ route('produk.index', array_filter(['kategori' => $kat, 'q' => $search])) }}"
                       class="category-chip {{ $kategori === $kat ? 'active' : '' }}">
                        {{ $kat }}
                    </a>
                @endforeach
            </div>
        </div>

        @if($produk->count() > 0)

            <div class="produk-grid">

                @foreach($produk as $p)
                    <div class="produk-card">
                        <a href="{{ route('produk.show', $p->id) }}" class="produk-card-link">
                            @if($p->foto)
                                <img src="{{ asset('storage/' . $p->foto) }}"
                                     alt="{{ $p->nama }}"
                                     class="produk-image">
                            @else
                                <div class="produk-image-empty">
                                    Tidak ada gambar
                                </div>
                            @endif

                            <div class="produk-info">
                                <span class="produk-kategori-tag">{{ $p->kategori }}</span>
                                <h4>{{ $p->nama }}</h4>

                                <p class="produk-detail">
                                    {{ $p->merek }}
                                </p>

                                <div class="produk-harga">
                                    Rp {{ number_format($p->harga, 0, ',', '.') }}
                                </div>

                                <span class="produk-stok">
                                    {{ $p->stok > 0 ? 'Stok: ' . $p->stok : 'Stok Habis' }}
                                </span>
                            </div>
                        </a>

                        <div class="produk-card-footer">
                            <a href="{{ route('produk.show', $p->id) }}" class="btn btn-secondary btn-sm">
                                Detail
                            </a>

                            <form action="{{ route('keranjang.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="produk_id" value="{{ $p->id }}">
                                <input type="hidden" name="qty" value="1">
                                <button type="submit"
                                        class="btn btn-primary btn-sm"
                                        {{ $p->stok <= 0 ? 'disabled' : '' }}>
                                    {{ $p->stok > 0 ? '+ Keranjang' : 'Habis' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach

            </div>

        @else

            <div class="empty-state">
                <p>
                    @if($search !== '' || $kategori !== '')
                        Tidak ada produk yang cocok dengan pencarian atau kategori tersebut.
                    @else
                        Belum ada produk yang tersedia.
                    @endif
                </p>
                @if($search !== '' || $kategori !== '')
                    <a href="{{ route('produk.index') }}" class="btn btn-secondary" style="margin-top: 12px;">
                        Tampilkan Semua Produk
                    </a>
                @endif
            </div>

        @endif

    </div>

@endif

@endsection
