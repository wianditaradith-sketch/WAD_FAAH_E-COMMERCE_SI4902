
@extends('layouts.app')

@section('title', isset($voucher) ? 'Edit Voucher' : 'Tambah Voucher')

@section('page-title', isset($voucher) ? 'Edit Voucher' : 'Tambah Voucher')

@section('page-subtitle', 'Kelola kode promo dan diskon Tel-Merce')

@section('content')

<div class="card form-card" style="max-width: 750px;">

    <div class="card-header">
        <div>
            <h3>{{ isset($voucher) ? 'Form Edit Voucher' : 'Form Tambah Voucher' }}</h3>
            <p>
                {{ isset($voucher)
                    ? 'Perbarui informasi voucher yang tersedia.'
                    : 'Masukkan informasi voucher baru.' }}
            </p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ isset($voucher) ? route('vouchers.update', $voucher) : route('vouchers.store') }}"
          method="POST">

        @csrf

        @isset($voucher)
            @method('PUT')
        @endisset

        <div class="form-group">
            <label for="kode">Kode Voucher</label>
            <input
                type="text"
                id="kode"
                name="kode"
                class="form-control"
                placeholder="Contoh: PROMO10"
                value="{{ old('kode', $voucher->kode ?? '') }}"
                required
            >
        </div>

        <div class="form-group">
            <label for="jenis">Jenis Diskon</label>
            <select id="jenis" name="jenis" class="form-control" required>
                @foreach (['Persen (%)' => 'Persentase (%)', 'Nominal (Rp)' => 'Nominal (Rp)'] as $val => $label)
                    <option value="{{ $val }}"
                        {{ old('jenis', $voucher->jenis ?? '') == $val ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="nilai">Besar Diskon</label>
            <input
                type="number"
                id="nilai"
                name="nilai"
                class="form-control"
                placeholder="Contoh: 10 atau 15000"
                value="{{ old('nilai', $voucher->nilai ?? '') }}"
                required
                min="0"
            >
            <p class="form-hint">
                Masukkan angka saja. Satuan (% atau Rp) menyesuaikan jenis diskon.
            </p>
        </div>

        <div class="form-group">
            <label for="syarat">Syarat Minimal Belanja (Rp)</label>
            <input
                type="number"
                id="syarat"
                name="syarat"
                class="form-control"
                placeholder="Contoh: 50000"
                value="{{ old('syarat', $voucher->syarat ?? '') }}"
                required
                min="0"
            >
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
            <div class="form-group">
                <label for="berlaku_mulai">Berlaku Mulai (Tanggal &amp; Waktu)</label>
                <input
                    type="datetime-local"
                    id="berlaku_mulai"
                    name="berlaku_mulai"
                    class="form-control"
                    value="{{ old('berlaku_mulai', isset($voucher) && $voucher->berlaku_mulai ? $voucher->berlaku_mulai->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
                    required
                >
            </div>

            <div class="form-group">
                <label for="berlaku_sampai">Berlaku Sampai (Tanggal &amp; Waktu)</label>
                <input
                    type="datetime-local"
                    id="berlaku_sampai"
                    name="berlaku_sampai"
                    class="form-control"
                    value="{{ old('berlaku_sampai', isset($voucher) && $voucher->berlaku_sampai ? $voucher->berlaku_sampai->format('Y-m-d\TH:i') : now()->addDays(7)->format('Y-m-d\TH:i')) }}"
                    required
                >
            </div>
        </div>

        <div class="form-group">
            <label for="kuota">Batas Kuota Pemakaian</label>
            <input
                type="number"
                id="kuota"
                name="kuota"
                class="form-control"
                placeholder="Contoh: 2 (kosongkan jika tanpa batas)"
                value="{{ old('kuota', isset($voucher) ? $voucher->kuota : 2) }}"
                min="1"
            >
            <p class="form-hint">
                Batas maksimal berapa kali voucher ini bisa digunakan (misal: 2 kali). Kosongkan jika tanpa batas kuota.
                @isset($voucher)
                    Saat ini sudah terpakai <strong>{{ $voucher->terpakai }}</strong> kali.
                @endisset
            </p>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                {{ isset($voucher) ? 'Simpan Perubahan' : 'Simpan Voucher' }}
            </button>

            <a href="{{ route('vouchers.index') }}" class="btn btn-secondary">
                Batal
            </a>
        </div>

    </form>

</div>

@endsection
