@extends('layout.app_pelanggan')

@section('title', 'Pesanan Saya - ApotekCare')

@section('isi')
<style>
    .tracker { display: flex; align-items: flex-start; }
    .langkah { flex: 1; text-align: center; position: relative; }
    .langkah::before {
        content: '';
        position: absolute;
        top: 19px;
        left: -50%;
        width: 100%;
        height: 3px;
        background: #e2e8f0;
        z-index: 0;
    }
    .langkah:first-child::before { display: none; }
    .langkah.selesai::before { background: #10b981; }
    .langkah .bulat {
        position: relative;
        z-index: 1;
        width: 40px;
        height: 40px;
        margin: 0 auto 6px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #e2e8f0;
        color: #94a3b8;
        font-size: 1.1rem;
    }
    .langkah.selesai .bulat { background: #10b981; color: #ffffff; }
    .langkah.sekarang .bulat { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0.2); }
    .langkah .judul { font-weight: 600; font-size: 0.85rem; color: #94a3b8; }
    .langkah.selesai .judul { color: #0d5c3e; }
</style>

<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #ecfdf5; color: #10b981; font-size: 1.3rem;">
                <i class="bi bi-truck"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Pesanan Saya</h4>
                <p class="text-muted small mb-0">Pantau status pesanan Anda. Halaman ini diperbarui otomatis.</p>
            </div>
        </div>
        <a href="{{ route('list-obat') }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-capsule me-1"></i> Belanja lagi
        </a>
    </div>

    @forelse ($pesanan as $item)
        <div class="card-clean p-4 mb-3">
            <div class="d-flex justify-content-between flex-wrap gap-2 mb-4">
                <div>
                    <div class="fw-bold">{{ $item->nomor }}</div>
                    <small class="text-muted">{{ $item->waktu->format('d/m/Y H:i') }}</small>
                </div>
                <div class="text-end">
                    <span class="badge {{ $item->badge_status }}">{{ $item->label_status_pelanggan }}</span>
                    <div class="fw-bold text-success mt-1">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</div>
                </div>
            </div>

            <div class="tracker mb-3">
                @foreach ($item->riwayat_status as $langkah)
                    <div class="langkah {{ $langkah['selesai'] ? 'selesai' : '' }} {{ $langkah['sekarang'] ? 'sekarang' : '' }}">
                        <div class="bulat"><i class="bi {{ $langkah['ikon'] }}"></i></div>
                        <div class="judul">{{ $langkah['judul'] }}</div>
                        <small class="text-muted">{{ $langkah['selesai'] && $langkah['waktu'] ? $langkah['waktu']->format('d/m H:i') : '-' }}</small>
                    </div>
                @endforeach
            </div>

            <p class="small fw-semibold text-center mb-3">{{ $item->pesan_status }}</p>

            <div class="border-top pt-3">
                @foreach ($item->ringkasan_item as $barang)
                    <div class="d-flex justify-content-between small py-1">
                        <span>{{ $barang['nama'] }} <span class="text-muted">&times;{{ $barang['jumlah'] }}</span></span>
                        <span>Rp {{ number_format($barang['subtotal'], 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="card-clean p-5 text-center text-muted">
            <i class="bi bi-receipt fs-1"></i>
            <p class="mt-2 mb-3">Belum ada pesanan.</p>
            <a href="{{ route('list-obat') }}" class="btn btn-success btn-sm">Mulai belanja</a>
        </div>
    @endforelse
</div>
@endsection

@push('scripts')
<script>
    // Status diubah oleh admin, jadi segarkan halaman tiap 30 detik.
    setTimeout(() => location.reload(), 30000);
</script>
@endpush
