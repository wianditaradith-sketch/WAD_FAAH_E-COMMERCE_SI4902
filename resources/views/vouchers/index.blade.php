@extends('layouts.app')

@section('title', 'Voucher')
@section('page-title', auth()->user()->role === 'admin' ? 'Manajemen Voucher' : 'Voucher Promo')
@section('page-subtitle', auth()->user()->role === 'admin' ? 'Kelola promo dan potongan harga Tel-Merce' : 'Lihat kode promo aktif beserta masa berlakunya di Tel-Merce')

@section('content')

<div class="card">

    <div class="card-header">
        <div>
            <h3>Daftar Voucher</h3>
            <p>
                {{ auth()->user()->role === 'admin'
                    ? 'Data voucher promo beserta masa berlakunya di Tel-Merce.'
                    : 'Gunakan kode voucher aktif di halaman Keranjang saat checkout.' }}
            </p>
        </div>

        @if(auth()->user()->role === 'admin')
            <a href="{{ route('vouchers.create') }}" class="btn btn-primary">
                + Tambah Voucher
            </a>
        @else
            <a href="{{ route('keranjang.index') }}" class="btn btn-secondary">
                Buka Keranjang
            </a>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode Voucher</th>
                    <th>Jenis</th>
                    <th>Nilai Diskon</th>
                    <th>Syarat Minimum</th>
                    <th>Masa Berlaku</th>
                    <th>Kuota</th>
                    <th>Status</th>
                    <th style="width: 140px;">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($vouchers as $v)
                    @php
                        $status = $v->statusLabel();
                        $statusClass = match ($status) {
                            'Belum Mulai' => 'status-badge-upcoming',
                            'Kadaluarsa' => 'status-badge-expired',
                            'Kuota Habis' => 'status-badge-exhausted',
                            default => 'status-badge-active',
                        };
                    @endphp
                    <tr>
                        <td>
                            <span class="code-tag">{{ $v->kode }}</span>
                        </td>

                        <td>{{ $v->jenis }}</td>

                        <td>
                            {{ $v->jenis == 'Persen (%)'
                                ? $v->nilai . '%'
                                : 'Rp ' . number_format($v->nilai, 0, ',', '.') }}
                        </td>

                        <td>
                            Rp {{ number_format($v->syarat, 0, ',', '.') }}
                        </td>

                        <td>
                            @if ($v->berlaku_mulai || $v->berlaku_sampai)
                                {{ $v->berlaku_mulai ? $v->berlaku_mulai->format('d M Y, H:i') : '-' }}
                                <br>
                                <small style="color: var(--text-muted);">
                                    s/d {{ $v->berlaku_sampai ? $v->berlaku_sampai->format('d M Y, H:i') : '-' }}
                                </small>
                            @else
                                Tanpa batas
                            @endif
                        </td>

                        <td>
                            @if ($v->kuota !== null)
                                <strong>{{ $v->terpakai }} / {{ $v->kuota }}</strong>
                                <div style="font-size: 11px; color: var(--text-muted);">
                                    Sisa: {{ $v->sisaKuota() }}
                                </div>
                            @else
                                Tanpa batas
                                @if ($v->terpakai > 0)
                                    <div style="font-size: 11px; color: var(--text-muted);">
                                        Terpakai: {{ $v->terpakai }}
                                    </div>
                                @endif
                            @endif
                        </td>

                        <td>
                            <span class="status-badge {{ $statusClass }}">{{ $status }}</span>
                        </td>

                        <td>
                            @if(auth()->user()->role === 'admin')
                                <div class="action-buttons">
                                    <a href="{{ route('vouchers.edit', $v) }}"
                                       class="btn btn-secondary btn-sm">
                                        Edit
                                    </a>

                                    <form action="{{ route('vouchers.destroy', $v) }}"
                                          method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus voucher ini?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn btn-danger-outline btn-sm">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            @elseif($v->isAvailable())
                                <a href="{{ route('keranjang.index', ['kode' => $v->kode]) }}"
                                   class="btn btn-primary btn-sm">
                                    Gunakan
                                </a>
                            @else
                                <span style="color: var(--text-light);">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <p>Belum ada data voucher yang terdaftar.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>

@endsection
