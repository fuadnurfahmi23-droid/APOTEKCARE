@extends('layout.app_pelanggan')

@section('title', 'Daftar Obat - ApotekCare')

@section('isi')
<style>
    .judul-banner {
        background: linear-gradient(135deg, #0d5c3e, #10b981);
        color: #ffffff;
        padding: 28px 32px;
        border-radius: 16px;
        margin-bottom: 24px;
    }
    .produck-wrapper {
        display: flex;
        gap: 24px;
        align-items: flex-start;
    }
    .kategory-sidebar {
        width: 240px;
        background: #ffffff;
        border: 1px solid #edf2f0;
        border-radius: 14px;
        padding: 20px;
        flex-shrink: 0;
    }
    .category-btn {
        width: 100%;
        text-align: left;
        background: transparent;
        border: none;
        padding: 10px 14px;
        border-radius: 10px;
        color: #4b5563;
        font-weight: 500;
        font-size: 0.92rem;
        margin-bottom: 6px;
        transition: all 0.2s;
    }
    .category-btn:hover {
        background: #f3faf7;
        color: #0d5c3e;
    }
    .category-btn.active {
        background: #ecfdf5;
        color: #059669;
        font-weight: 600;
    }
    .list-produck {
        flex-grow: 1;
        min-width: 0;
    }
    .produk-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        gap: 18px;
    }
    .produk-card {
        background: #ffffff;
        border: 1px solid #edf2f0;
        border-radius: 14px;
        overflow: hidden;
        transition: transform 0.2s, box-shadow 0.2s;
        display: flex;
        flex-direction: column;
    }
    .produk-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.05);
        border-color: #10b981;
    }
    .produk-image {
        height: 110px;
        background: #f3faf7;
        color: #10b981;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.4rem;
    }
    .produk-info {
        padding: 16px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }
    .produk-category {
        font-size: 0.75rem;
        font-weight: 600;
        color: #059669;
        background: #ecfdf5;
        padding: 3px 10px;
        border-radius: 20px;
        align-self: flex-start;
        margin-bottom: 8px;
    }
    .produk-info h6 {
        font-weight: 700;
        margin-bottom: 6px;
    }
    .produk-info p {
        font-size: 0.84rem;
        color: #6b7280;
        flex-grow: 1;
        margin-bottom: 12px;
    }
    .produk-price {
        font-weight: 700;
        color: #0d5c3e;
        font-size: 1.05rem;
        margin-bottom: 12px;
    }
    @media (max-width: 768px) {
        .produck-wrapper { flex-direction: column; }
        .kategory-sidebar { width: 100%; }
    }
</style>

<div class="container-fluid">
    @if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <!-- Banner Judul -->
    <div class="judul-banner d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <span class="badge bg-white text-success mb-2">ApotekCare Inventory</span>
            <h3 class="fw-bold mb-1">ketersediaan Produck</h3>
            <p class="mb-0 opacity-75 small">Silahkan pilih produck yang di butuhkan</p>
        </div>
        <a href="{{ route('keranjang') }}" class="btn btn-light text-success fw-semibold px-3 py-2">
            <i class="bi bi-cart me-1"></i>Keranjang
            <span class="badge bg-success ms-1" id="badgeKeranjang">{{ count(session('keranjang', [])) }}</span>
        </a>
    </div>

    <div class="produck-wrapper">
        <!-- BAGIAN KATEGORI -->
        <aside class="kategory-sidebar shadow-sm">
            <h6 class="fw-bold mb-3">Kategori Obat</h6>
            <button class="category-btn active" data-category="semua">
                <i class="bi bi-grid me-2"></i> Semua Produk
            </button>
            @foreach ($kategoris as $kategori)
                <button class="category-btn" data-category="{{ strtolower($kategori) }}">
                    <i class="bi bi-tag me-2"></i> {{ $kategori }}
                </button>
            @endforeach
        </aside>

        <!-- BAGIAN DAFTAR PRODUK -->
        <div class="list-produck">
            <!-- PENCARIAN -->
            <div class="mb-4">
                <div class="input-group shadow-sm">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input type="text" id="searchProduk" class="form-control border-start-0 py-2" placeholder="Cari nama atau kode obat...">
                </div>
            </div>

            <!-- HEADER DAFTAR -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="fw-bold mb-0">Daftar Produk</h5>
                    <small class="text-muted">Pilihan produk kesehatan ApotekCare</small>
                </div>
                <span class="badge bg-success px-3 py-2" id="jumlahProduk">{{ $obats->count() }} Produk</span>
            </div>

            <!-- KARTU PRODUK -->
            <div class="produk-grid" id="produkGrid">
    @foreach ($obats as $obat)
        @php
            $stok = (int) $obat->stok_tersedia;
            $kat = strtolower($obat->kategori);
            $ikon = match ($kat) {
                'vitamin' => 'bi-heart-pulse',
                'antibiotik' => 'bi-bandaid',
                'alat kesehatan' => 'bi-thermometer-half',
                default => 'bi-capsule',
            };
            $expired = $obat->expired_terdekat
                ? \Carbon\Carbon::parse($obat->expired_terdekat)->format('d/m/Y')
                : '-';
            $harga = 'Rp ' . number_format($obat->harga_jual, 0, ',', '.');
        @endphp

        <div class="produk-card" data-category="{{ $kat }}" data-name="{{ strtolower($obat->nama . ' ' . $obat->kode) }}">
            <div class="produk-image"><i class="bi {{ $ikon }}"></i></div>
            <div class="produk-info">
                <span class="produk-category">{{ $obat->kategori }}</span>
                <h6>{{ $obat->nama }}</h6>
                <p>{{ $obat->deskripsi }}</p>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="produk-price mb-0">{{ $harga }}</span>
                    <small class="{{ $stok <= $obat->batas_minimum ? 'text-danger fw-semibold' : 'text-muted' }}">
                        Stok: {{ $stok }}
                    </small>
                </div>
                <div class="d-flex gap-2">
    <button class="btn btn-outline-success btn-sm flex-fill detail-btn"
        data-name="{{ $obat->nama }}"
        data-category="{{ $obat->kategori }}"
        data-stok="{{ $stok }} {{ $obat->satuan }}"
        data-expired="{{ $expired }}"
        data-description="{{ $obat->deskripsi }}"
        data-price="{{ $harga }}">
        Lihat Detail
    </button>
    <button type="button" class="btn btn-success btn-sm tambah-keranjang-btn"
        title="{{ $stok > 0 ? 'Tambah ke keranjang' : 'Stok habis' }}"
        data-url="{{ route('keranjang.tambah', $obat) }}"
        {{ $stok > 0 ? '' : 'disabled' }}>
        <i class="bi bi-cart-plus"></i>
    </button>
</div>
            </div>
        </div>
    @endforeach
</div>

<div id="produkKosong" class="text-center py-5 {{ $obats->isEmpty() ? '' : 'd-none' }} bg-white rounded-4 border mt-3">
    <i class="bi bi-search fs-1 text-muted"></i>
    <p class="text-muted mb-0 mt-2">Produk tidak ditemukan.</p>
</div>
    </div>
</div>

<!-- MODAL DETAIL PRODUK -->
<div class="modal fade" id="modalDetail" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow" style="border-radius: 16px;">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Detail Produk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <span id="detailKategori" class="badge bg-success-subtle text-success mb-2"></span>
                <h5 id="detailNama" class="fw-bold mb-1"></h5>
                <p id="detailDeskripsi" class="text-muted small mb-3"></p>
                <div class="p-3 rounded-3 bg-light d-flex justify-content-between mb-3">
                    <div>
                        <small class="text-muted d-block">Sisa Stok</small>
                        <strong id="detailStok"></strong>
                    </div>
                    <div>
                        <small class="text-muted d-block">Kedaluwarsa Terdekat</small>
                        <strong id="detailExpired"></strong>
                    </div>
                    <div>
                        <small class="text-muted d-block">Harga Jual</small>
                        <strong id="detailHarga" class="text-success"></strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button class="btn btn-secondary w-100" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Notifikasi keranjang -->
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="toastKeranjang" class="toast align-items-center border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body" id="toastPesan"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrf = @json(csrf_token());
    const searchInput = document.getElementById('searchProduk');
    const products = document.querySelectorAll('.produk-card');
    const categoryButtons = document.querySelectorAll('.category-btn');
    const jumlahProduk = document.getElementById('jumlahProduk');
    const produkKosong = document.getElementById('produkKosong');
    let activeCategory = 'semua';

    function filterProduk() {
        const keyword = searchInput.value.toLowerCase().trim();
        let total = 0;

        products.forEach(function (product) {
            const cocokNama = product.dataset.name.toLowerCase().includes(keyword);
            const cocokKategori = activeCategory === 'semua' || product.dataset.category.toLowerCase() === activeCategory;

            product.classList.toggle('d-none', !(cocokNama && cocokKategori));
            if (cocokNama && cocokKategori) total++;
        });

        jumlahProduk.textContent = total + ' Produk';
        produkKosong.classList.toggle('d-none', total > 0);
    }

    searchInput.addEventListener('input', filterProduk);

    categoryButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            categoryButtons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            activeCategory = this.dataset.category;
            filterProduk();
        });
    });

    // ===== Lihat Detail =====
    const modalDetail = new bootstrap.Modal(document.getElementById('modalDetail'));
    document.querySelectorAll('.detail-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('detailNama').textContent = this.dataset.name;
            document.getElementById('detailKategori').textContent = this.dataset.category;
            document.getElementById('detailDeskripsi').textContent = this.dataset.description;
            document.getElementById('detailHarga').textContent = this.dataset.price;
            document.getElementById('detailStok').textContent = this.dataset.stok;
            document.getElementById('detailExpired').textContent = this.dataset.expired;
            modalDetail.show();
        });
    });

    // ===== Tambah ke keranjang =====
    const toastEl = document.getElementById('toastKeranjang');
    const toast = new bootstrap.Toast(toastEl, { delay: 2500 });

    function tampilkanToast(pesan, sukses) {
        document.getElementById('toastPesan').textContent = pesan;
        toastEl.classList.toggle('text-bg-success', sukses);
        toastEl.classList.toggle('text-bg-danger', !sukses);
        toast.show();
    }

    document.querySelectorAll('.tambah-keranjang-btn').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            btn.disabled = true;
            try {
                const res = await fetch(btn.dataset.url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ jumlah: 1 }),
                });
                const data = await res.json().catch(() => ({}));

                if (!res.ok) {
                    tampilkanToast(data.message || 'Gagal menambahkan ke keranjang.', false);
                } else {
                    document.getElementById('badgeKeranjang').textContent = data.jumlah_item;
                    tampilkanToast(data.message, true);
                }
            } catch (e) {
                tampilkanToast('Gagal menambahkan ke keranjang.', false);
            } finally {
                btn.disabled = false;
            }
        });
    });
});
</script>
@endpush
