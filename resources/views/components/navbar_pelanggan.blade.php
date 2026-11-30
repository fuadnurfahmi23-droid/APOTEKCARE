<aside class="sidebar-apotek p-3">
    <!-- Logo ApotekCare -->
    <div class="d-flex align-items-center justify-content-between mb-4 px-2 py-2">
        <a href="{{ url('/dashboard') }}" class="d-flex align-items-center gap-2 text-white text-decoration-none">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-white text-success fw-bold" style="width: 32px; height: 32px;">
                <i class="bi bi-plus-lg"></i>
            </span>
            <span class="fw-bold fs-5">ApotekCare</span>
        </a>
        <!-- Ikon X untuk mobile (opsional) -->
        <i class="bi bi-x-lg text-white d-md-none" style="cursor: pointer;"></i>
    </div>

    <!-- Daftar Menu -->
    <nav class="grow">
        <!-- Dashboard -->
        <a href="{{ url('/dashboard_pelanggan') }}" class="sidebar-link {{ request()->is('dashboard_pelanggan') ? 'active' : '' }}">
            <i class="bi bi-grid"></i> Dashboard
        </a>

        <!-- Tampilkan Semua Obat -->
        <a href="{{ url('/keranjang') }}" class="sidebar-link {{ request()->is('keranjang') ? 'active' : '' }}">
            <i class="bi bi-list-ul"></i> keranjang
        </a>

        <a href="{{ url('/list_obat') }}" class="sidebar-link {{ request()->is('list_obat') ? 'active' : '' }}">
            <i class="bi bi-list-ul"></i> obat
        </a>

        <!-- Pesanan Saya -->
        <a href="{{ route('pesanan-saya') }}" class="sidebar-link {{ request()->is('pesanan-saya') ? 'active' : '' }}">
            <i class="bi bi-truck"></i> Pesanan Saya
        </a>


        <hr class="border-light opacity-25 my-3">

        <!-- Logout -->
        <button type="button" class="sidebar-link w-100 border-0 bg-transparent text-start" data-bs-toggle="modal" data-bs-target="#modalLogout">
            <i class="bi bi-box-arrow-right"></i> Logout
        </button>
    </nav>
</aside>
