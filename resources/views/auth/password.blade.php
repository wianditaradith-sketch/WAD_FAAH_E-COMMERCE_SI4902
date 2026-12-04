@extends('layouts.app')

@section('title', 'Ubah Password')
@section('page-title', 'Pengaturan Keamanan Akun')
@section('page-subtitle', 'Perbarui kata sandi akun Anda sendiri')

@section('content')

<div class="card form-card" style="max-width: 650px;">

    <div class="card-header">
        <div>
            <h3>Ubah Kata Sandi</h3>
            <p>Akun: <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }})</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('password.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="current_password">Kata Sandi Saat Ini</label>
            <input type="password"
                   id="current_password"
                   name="current_password"
                   class="form-control"
                   placeholder="Masukkan kata sandi saat ini"
                   required>
            @error('current_password')
                <small class="error-message" style="color: var(--danger);">{{ $message }}</small>
            @enderror
        </div>

        <div class="form-group">
            <label for="password">Kata Sandi Baru</label>
            <input type="password"
                   id="password"
                   name="password"
                   class="form-control"
                   placeholder="Minimal 6 karakter"
                   required>
            @error('password')
                <small class="error-message" style="color: var(--danger);">{{ $message }}</small>
            @enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
            <input type="password"
                   id="password_confirmation"
                   name="password_confirmation"
                   class="form-control"
                   placeholder="Ulangi kata sandi baru"
                   required>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                Simpan Kata Sandi Baru
            </button>

            <a href="{{ auth()->user()->role === 'admin' ? route('dashboard') : route('produk.index') }}"
               class="btn btn-secondary">
                Kembali
            </a>
        </div>
    </form>

</div>

@endsection
