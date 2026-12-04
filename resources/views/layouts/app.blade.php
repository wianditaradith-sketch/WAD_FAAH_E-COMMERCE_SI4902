<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Tel-Merce') | Tel-U E-Commerce</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
</head>
<body>

<div class="app-shell" id="appShell">

    <aside class="sidebar" id="sidebar">

        <a href="{{ auth()->user()->role === 'admin' ? route('dashboard') : route('produk.index') }}"
           class="sidebar-brand">
            <div class="brand-icon">T</div>
            <div>
                <h2>Tel-Merce</h2>
                <p>Tel-U E-Commerce</p>
            </div>
        </a>

        <div class="sidebar-menu">
            <p class="menu-label">MENU UTAMA</p>

            @if(auth()->user()->role === 'admin')
                <a href="{{ route('dashboard') }}"
                   class="menu-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span>▦</span> Dashboard
                </a>
            @endif

            <a href="{{ route('produk.index') }}"
               class="menu-link {{ request()->routeIs('produk.*') ? 'active' : '' }}">
                <span>▣</span> Katalog Produk
            </a>

            @if(auth()->user()->role !== 'admin')
                <a href="{{ route('keranjang.index') }}"
                   class="menu-link {{ request()->routeIs('keranjang.*') ? 'active' : '' }}">
                    <span>🛒</span> Keranjang
                    @if(($cartBadgeCount ?? 0) > 0)
                        <span class="nav-badge">{{ $cartBadgeCount }}</span>
                    @endif
                </a>
            @endif

            <a href="{{ route('ekspedisi.index') }}"
               class="menu-link {{ request()->routeIs('ekspedisi.*') ? 'active' : '' }}">
                <span>➤</span> Ekspedisi
            </a>

            @if(auth()->user()->role !== 'admin')
                <a href="{{ route('vouchers.index') }}"
                   class="menu-link {{ request()->routeIs('vouchers.*') ? 'active' : '' }}">
                    <span>◇</span> Voucher
                </a>
            @endif

            @if(auth()->user()->role === 'admin')
                <p class="menu-label">MANAJEMEN</p>

                <a href="{{ route('vouchers.index') }}"
                   class="menu-link {{ request()->routeIs('vouchers.*') ? 'active' : '' }}">
                    <span>◇</span> Voucher
                </a>

                <a href="{{ route('pelanggan.index') }}"
                   class="menu-link {{ request()->routeIs('pelanggan.*') ? 'active' : '' }}">
                    <span>♧</span> Pelanggan
                </a>

                <a href="{{ route('alamat.index') }}"
                   class="menu-link {{ request()->routeIs('alamat.*') ? 'active' : '' }}">
                    <span>⌖</span> Alamat Pengiriman
                </a>

                <p class="menu-label">AKUN SAYA</p>

                <a href="{{ route('password.edit') }}"
                   class="menu-link {{ request()->routeIs('password.*') ? 'active' : '' }}">
                    <span>⚙</span> Ubah Password
                </a>
            @else
                <p class="menu-label">AKUN SAYA</p>

                <a href="{{ route('pelanggan.index') }}"
                   class="menu-link {{ request()->routeIs('pelanggan.*') ? 'active' : '' }}">
                    <span>♙</span> Profil Saya
                </a>

                <a href="{{ route('password.edit') }}"
                   class="menu-link {{ request()->routeIs('password.*') ? 'active' : '' }}">
                    <span>⚙</span> Ubah Password
                </a>

                <a href="{{ route('alamat.index') }}"
                   class="menu-link {{ request()->routeIs('alamat.*') ? 'active' : '' }}">
                    <span>⌖</span> Alamat Saya
                </a>
            @endif
        </div>

    </aside>

    <div class="main-area">

        <header class="main-header">
            <div class="header-left">
                <button type="button" class="hamburger-btn"
                        id="sidebarToggle" aria-label="Tampilkan atau sembunyikan menu">
                    ☰
                </button>

                <div>
                    <h1>@yield('page-title', 'Selamat Datang')</h1>
                    <p>@yield('page-subtitle', 'Tel-U E-Commerce')</p>
                </div>
            </div>

            <div class="header-actions">
                <a href="{{ route('password.edit') }}" class="header-user" title="Pengaturan Password Akun">
                    <div class="header-user-avatar">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div class="header-user-info">
                        <strong>{{ auth()->user()->name }}</strong>
                        <span>{{ auth()->user()->role === 'admin' ? 'Administrator' : 'Pelanggan' }}</span>
                    </div>
                </a>

                <form action="{{ route('logout') }}" method="POST" id="logoutForm">
                    @csrf
                    <button type="button" id="logoutTriggerBtn" class="logout-header-btn">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="main-content">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if(session('pesan'))
                <div class="alert {{ session('pesan_tipe') === 'hapus' ? 'alert-danger' : 'alert-success' }}">{{ session('pesan') }}</div>
            @endif

            @if($errors->has('cart'))
                <div class="alert alert-danger">{{ $errors->first('cart') }}</div>
            @endif

            @yield('content')
        </main>
    </div>

</div>

<dialog id="logoutConfirmModal" class="confirm-modal" aria-labelledby="logoutModalTitle">
    <div class="confirm-modal-box">
        <h3 id="logoutModalTitle">Konfirmasi Keluar Akun</h3>
        <p>Apakah Anda yakin ingin keluar dari akun <strong>{{ auth()->user()->name }}</strong>?</p>
        <div class="confirm-modal-actions">
            <button type="button" id="cancelLogoutBtn" class="btn btn-secondary">Batal</button>
            <button type="button" id="confirmLogoutBtn" class="btn btn-danger-solid">Ya, Keluar</button>
        </div>
    </div>
</dialog>

<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const appShell = document.getElementById('appShell');

    if (sidebarToggle && appShell) {
        sidebarToggle.addEventListener('click', function () {
            appShell.classList.toggle('sidebar-hidden');
        });
    }

    const logoutTriggerBtn = document.getElementById('logoutTriggerBtn');
    const logoutConfirmModal = document.getElementById('logoutConfirmModal');
    const cancelLogoutBtn = document.getElementById('cancelLogoutBtn');
    const confirmLogoutBtn = document.getElementById('confirmLogoutBtn');
    const logoutForm = document.getElementById('logoutForm');

    if (logoutTriggerBtn && logoutForm) {
        logoutTriggerBtn.addEventListener('click', function () {
            if (logoutConfirmModal && typeof logoutConfirmModal.showModal === 'function') {
                logoutConfirmModal.showModal();
            } else if (confirm('Apakah Anda yakin ingin keluar dari akun?')) {
                logoutForm.submit();
            }
        });
    }

    if (cancelLogoutBtn && logoutConfirmModal) {
        cancelLogoutBtn.addEventListener('click', function () {
            logoutConfirmModal.close();
        });
    }

    if (confirmLogoutBtn && logoutForm) {
        confirmLogoutBtn.addEventListener('click', function () {
            logoutForm.submit();
        });
    }
</script>

</body>
</html>
