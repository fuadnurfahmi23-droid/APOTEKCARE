@extends('layout.app')

@section('title', 'Pesanan - ApotekCare')

@section('isi')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Pesanan Pelanggan</h4>
            <p class="text-muted mb-0">Pesanan baru masuk otomatis dengan status <strong>Diproses</strong>. Atur statusnya sampai pesanan tiba.</p>
        </div>
        <a href="{{ request()->fullUrl() }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-arrow-clockwise me-1"></i>Muat ulang
        </a>
    </div>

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

    {{-- Tab filter status --}}
    <ul class="nav nav-pills mb-3 gap-1">
        @foreach ($tab as $item)
            <li class="nav-item">
                <a class="nav-link {{ $filter === $item['kode'] ? 'active bg-success' : 'text-success bg-white border' }}"
                   href="{{ route('pesanan', $item['kode'] ? ['status' => $item['kode']] : []) }}">
                    {{ $item['label'] }}
                    <span class="badge {{ $filter === $item['kode'] ? 'bg-white text-success' : 'bg-success' }} ms-1">{{ $item['jumlah'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card-clean p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Waktu</th>
                        <th class="text-center">Item</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                        <th style="min-width: 330px;">Atur Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pesanan as $item)
                        <tr>
                            <td class="fw-semibold">{{ $item->nomor }}</td>
                            <td>
                                {{ $item->user->name }}
                                <small class="text-muted d-block">{{ $item->user->email }}</small>
                            </td>
                            <td>{{ $item->waktu->format('d/m/Y H:i') }}</td>
                            <td class="text-center">{{ (int) $item->jumlah_item }}</td>
                            <td class="text-end fw-semibold">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                            <td><span class="badge {{ $item->badge_status }}">{{ $item->label_status }}</span></td>
                            <td>
                                <form action="{{ route('pesanan.status', $item) }}" method="POST" class="d-flex gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="form-select form-select-sm status-select" style="width: 130px;" aria-label="Status pesanan {{ $item->nomor }}">
                                        @foreach ($daftarStatus as $kode => $label)
                                            <option value="{{ $kode }}" @selected($item->status === $kode)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-success">Simpan</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary btn-detail-pesanan"
                                            data-nomor="{{ $item->nomor }}"
                                            data-pelanggan="{{ $item->user->name }}"
                                            data-waktu="{{ $item->waktu->format('d/m/Y H:i') }}"
                                            data-total="{{ number_format((float) $item->total, 0, ',', '.') }}"
                                            data-bayar="{{ number_format((float) $item->nominal_bayar, 0, ',', '.') }}"
                                            data-items="{{ json_encode($item->ringkasan_item) }}">
                                        Detail
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                Belum ada pesanan{{ $filter ? ' dengan status ini' : '' }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal detail pesanan -->
<div class="modal fade" id="modalPesanan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow" style="border-radius: 16px;">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="pesananNomor"></h5>
                    <small class="text-muted" id="pesananInfo"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table align-middle mb-3">
                    <thead class="table-light">
                        <tr>
                            <th>Obat</th>
                            <th class="text-center">Jumlah</th>
                            <th>Diambil dari batch</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody id="pesananItems"></tbody>
                </table>
                <div class="d-flex justify-content-between"><span class="text-muted">Total</span><strong id="pesananTotal"></strong></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Dibayar</span><strong id="pesananBayar"></strong></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('modalPesanan');
    const modal = new bootstrap.Modal(modalEl);
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    document.querySelectorAll('.btn-detail-pesanan').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const items = JSON.parse(this.dataset.items || '[]');

            document.getElementById('pesananNomor').textContent = this.dataset.nomor;
            document.getElementById('pesananInfo').textContent = this.dataset.pelanggan + ' \u00b7 ' + this.dataset.waktu;
            document.getElementById('pesananTotal').textContent = 'Rp ' + this.dataset.total;
            document.getElementById('pesananBayar').textContent = 'Rp ' + this.dataset.bayar;
            document.getElementById('pesananItems').innerHTML = items.map(function (i) {
                return '<tr><td class="fw-semibold">' + esc(i.nama) + '</td>'
                    + '<td class="text-center">' + esc(i.jumlah) + '</td>'
                    + '<td class="small text-muted">' + esc(i.batch) + '</td>'
                    + '<td class="text-end">' + rp(i.subtotal) + '</td></tr>';
            }).join('');

            modal.show();
        });
    });

    // Daftar menyegarkan diri tiap 30 detik agar pesanan baru langsung terlihat,
    // kecuali admin sedang membuka detail atau baru mengganti pilihan status.
    let sibuk = false;
    document.querySelectorAll('.status-select').forEach((s) => s.addEventListener('change', () => { sibuk = true; }));
    modalEl.addEventListener('show.bs.modal', () => { sibuk = true; });
    modalEl.addEventListener('hidden.bs.modal', () => { sibuk = false; });
    setInterval(() => { if (!sibuk) location.reload(); }, 30000);
});
</script>
@endpush

