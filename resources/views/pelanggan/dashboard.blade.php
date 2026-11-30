@extends('layout.app_pelanggan')

@section('title', 'Dashboard - ApotekCare')

@section('isi')
<style>
    .banner-selamat {
        background: linear-gradient(135deg, #0d5c3e, #10b981);
        color: #ffffff;
        padding: 28px 32px;
        border-radius: 16px;
        margin-bottom: 24px;
    }
    .stat-ikon {
        width: 48px;
        height: 48px;
        font-size: 1.3rem;
        flex-shrink: 0;
    }
    .kategori-chip {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 14px;
        border: 1px solid #edf2f0;
        border-radius: 10px;
        background: #f9fbfa;
        color: #0d5c3e;
        font-weight: 500;
        font-size: 0.9rem;
    }
</style>

<div class="container-fluid">
    {{-- ===== Banner sambutan ===== --}}
    <div class="banner-selamat d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <span class="badge bg-white text-success mb-2">ApotekCare</span>
            <h3 class="fw-bold mb-1">Halo, {{ Auth::user()->name }}!</h3>
            <p class="mb-0 opacity-75 small">Cari obat yang Anda butuhkan, masukkan ke keranjang, lalu bayar dengan mudah.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('list-obat') }}" class="btn btn-light text-success fw-semibold px-3 py-2">
                <i class="bi bi-capsule me-1"></i>Belanja Obat
            </a>
            <a href="{{ route('keranjang') }}" class="btn btn-outline-light fw-semibold px-3 py-2">
                <i class="bi bi-cart me-1"></i>Keranjang
            </a>
        </div>
    </div>

    {{-- ===== Kartu statistik ===== --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-clean p-3 d-flex align-items-center gap-3 h-100">
                <div class="stat-ikon rounded-3 d-flex align-items-center justify-content-center" style="background: #ecfdf5; color: #10b981;">
                    <i class="bi bi-capsule"></i>
                </div>
                <div>
                    <small class="text-muted d-block">Obat Tersedia</small>
                    <h4 class="fw-bold mb-0 text-success">{{ $produkTersedia }} <span class="fs-6 fw-normal text-muted">Produk</span></h4>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card-clean p-3 d-flex align-items-center gap-3 h-100">
                <div class="stat-ikon rounded-3 d-flex align-items-center justify-content-center" style="background: #fffbeb; color: #f59e0b;">
                    <i class="bi bi-cart3"></i>
                </div>
                <div>
                    <small class="text-muted d-block">Di Keranjang</small>
                    <h4 class="fw-bold mb-0 text-warning">{{ $itemKeranjang->count() }} <span class="fs-6 fw-normal text-muted">Obat</span></h4>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card-clean p-3 d-flex align-items-center gap-3 h-100">
                <div class="stat-ikon rounded-3 d-flex align-items-center justify-content-center" style="background: #eff6ff; color: #3b82f6;">
                    <i class="bi bi-receipt"></i>
                </div>
                <div>
                    <small class="text-muted d-block">Transaksi Saya</small>
                    <h4 class="fw-bold mb-0 text-primary">{{ $jumlahTransaksi }} <span class="fs-6 fw-normal text-muted">Kali</span></h4>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card-clean p-3 d-flex align-items-center gap-3 h-100">
                <div class="stat-ikon rounded-3 d-flex align-items-center justify-content-center" style="background: #f5f3ff; color: #8b5cf6;">
                    <i class="bi bi-wallet2"></i>
                </div>
                <div>
                    <small class="text-muted d-block">Total Belanja</small>
                    <h5 class="fw-bold mb-0" style="color: #8b5cf6;">Rp {{ number_format($totalBelanja, 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- ===== Kiri: riwayat belanja ===== --}}
        <div class="col-lg-7">
            <div class="card-clean p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Riwayat Belanja Terakhir</h6>
                    <a href="{{ route('pesanan-saya') }}" class="small text-success text-decoration-none fw-semibold">Lacak pesanan</a>
                </div>

                @if ($riwayat->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-receipt fs-1"></i>
                        <p class="mt-2 mb-3">Anda belum pernah berbelanja.</p>
                        <a href="{{ route('list-obat') }}" class="btn btn-success btn-sm">Mulai belanja</a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No Transaksi</th>
                                    <th>Waktu</th>
                                    <th class="text-center">Item</th>
                                    <th>Status</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($riwayat as $transaksi)
                                    <tr>
                                        <td class="fw-semibold">{{ $transaksi->nomor }}</td>
                                        <td>{{ $transaksi->waktu->format('d/m/Y H:i') }}</td>
                                        <td class="text-center">{{ (int) $transaksi->jumlah_item }}</td>
                                        <td><span class="badge {{ $transaksi->badge_status }}">{{ $transaksi->label_status_pelanggan }}</span></td>
                                        <td class="text-end text-success fw-semibold">Rp {{ number_format((float) $transaksi->total, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- ===== Kanan: keranjang ringkas + kategori ===== --}}
        <div class="col-lg-5">
            <div class="card-clean p-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Keranjang Saya</h6>
                    <a href="{{ route('keranjang') }}" class="small text-success text-decoration-none fw-semibold">Lihat semua</a>
                </div>

                @forelse ($itemKeranjang->take(4) as $item)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                        <span>{{ $item['nama'] }} <span class="text-muted">&times;{{ $item['qty'] }}</span></span>
                        <span class="fw-semibold">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-muted small text-center py-3 mb-0">Keranjang masih kosong.</p>
                @endforelse

                @if ($itemKeranjang->count() > 4)
                    <p class="small text-muted mt-2 mb-0">dan {{ $itemKeranjang->count() - 4 }} obat lainnya</p>
                @endif

                @if ($itemKeranjang->isNotEmpty())
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <span class="fw-semibold">Perkiraan total</span>
                        <span class="fw-bold text-success">Rp {{ number_format($totalKeranjang, 0, ',', '.') }}</span>
                    </div>
                    <a href="{{ route('keranjang') }}" class="btn btn-success w-100 mt-3">
                        <i class="bi bi-credit-card me-1"></i>Lanjut ke Pembayaran
                    </a>
                @endif
            </div>

            <div class="card-clean p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Kategori Obat</h6>
                    <a href="{{ route('list-obat') }}" class="small text-success text-decoration-none fw-semibold">Lihat obat</a>
                </div>

                @forelse ($kategoris as $kategori)
                    <a href="{{ route('list-obat') }}" class="kategori-chip text-decoration-none mb-2">
                        <span><i class="bi bi-tag me-2"></i>{{ $kategori->kategori }}</span>
                        <span class="badge bg-success">{{ $kategori->jumlah }}</span>
                    </a>
                @empty
                    <p class="text-muted small text-center py-3 mb-0">Belum ada obat yang tersedia.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
