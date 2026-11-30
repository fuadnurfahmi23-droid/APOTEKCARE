@extends('layout.app_pelanggan')

@section('title', 'Keranjang - ApotekCare')

@section('isi')
<div class="container-fluid">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #ecfdf5; color: #10b981; font-size: 1.3rem;">
                <i class="bi bi-cart3"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Keranjang</h4>
                <p class="text-muted small mb-0">Centang obat yang ingin dibayar, lalu proses pembayaran.</p>
            </div>
        </div>
        <a href="{{ route('list-obat') }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Tambah obat lain
        </a>
    </div>

    <div class="row g-4">
        {{-- ===== Kiri: produk yang sudah dimasukkan ke keranjang (ceklist) ===== --}}
        <div class="col-lg-7">
            <div class="card-clean p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Produk di Keranjang</h6>
                    @if ($items->isNotEmpty())
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" id="cekSemua" checked>
                            <label class="form-check-label small" for="cekSemua">Pilih semua</label>
                        </div>
                    @endif
                </div>

                @forelse ($items as $item)
                    @php
                        $obat = $item['obat'];
                        $harga = (int) round($obat->harga_jual);
                    @endphp
                    <div class="item-row d-flex align-items-center gap-3 py-3 border-bottom {{ $item['tersedia'] ? '' : 'opacity-50' }}"
                         data-id="{{ $obat->id }}"
                         data-nama="{{ $obat->nama }}"
                         data-harga="{{ $harga }}"
                         data-qty="{{ $item['qty'] }}"
                         data-stok="{{ $item['stok'] }}">
                        <input class="form-check-input cek-item mt-0" type="checkbox"
                               {{ $item['tersedia'] ? 'checked' : 'disabled' }}
                               aria-label="Pilih {{ $obat->nama }}">

                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ $obat->nama }}</div>
                            <small class="text-muted">
                                {{ $obat->kode }} &middot; Rp {{ number_format($harga, 0, ',', '.') }} / {{ $obat->satuan }}
                                @if ($item['tersedia'])
                                    &middot; Stok {{ $item['stok'] }}
                                @else
                                    &middot; <span class="text-danger fw-semibold">Habis</span>
                                @endif
                            </small>
                        </div>

                        <div class="input-group input-group-sm" style="width: 112px;">
                            <button type="button" class="btn btn-outline-secondary btn-kurang" {{ $item['tersedia'] ? '' : 'disabled' }}>&minus;</button>
                            <span class="form-control text-center qty-text">{{ $item['qty'] }}</span>
                            <button type="button" class="btn btn-outline-secondary btn-tambah" {{ $item['tersedia'] ? '' : 'disabled' }}>+</button>
                        </div>

                        <div class="fw-semibold text-success text-end subtotal-text" style="min-width: 96px;">
                            Rp {{ number_format($harga * $item['qty'], 0, ',', '.') }}
                        </div>

                        <button type="button" class="btn btn-sm text-danger p-0 btn-hapus" title="Hapus dari keranjang">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                @empty
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-cart-x fs-1"></i>
                        <p class="mt-2 mb-3">Keranjang masih kosong.</p>
                        <a href="{{ route('list-obat') }}" class="btn btn-success btn-sm">Lihat daftar obat</a>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- ===== Kanan: keranjang pembayaran (hanya obat yang diceklis) ===== --}}
        <div class="col-lg-5">
            <div class="card-clean p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <h6 class="fw-bold mb-3">Keranjang Pembayaran</h6>

                    <table class="table table-sm align-middle mb-3">
                        <thead class="table-light">
                            <tr>
                                <th>Obat</th>
                                <th class="text-center">Qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="isiKeranjang">
                            <tr><td colspan="3" class="text-center text-muted py-3">Belum ada item dipilih</td></tr>
                        </tbody>
                    </table>

                    <div class="d-flex justify-content-between align-items-center border-top pt-3 mb-3">
                        <span class="fw-semibold">Total Pembayaran</span>
                        <h4 class="fw-bold text-success mb-0" id="totalBayarText">Rp 0</h4>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold" for="inputUangBayar">Uang Bayar</label>
                        <input type="number" min="0" id="inputUangBayar" class="form-control" placeholder="Masukkan nominal bayar">
                    </div>
                    <div class="d-flex justify-content-between small mt-2">
                        <span class="text-muted">Kembalian</span>
                        <span class="fw-bold text-success" id="kembalianText">Rp 0</span>
                    </div>

                    <div id="pesanError" class="alert alert-danger py-2 small mt-3 mb-0 d-none"></div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button type="button" id="btnBatal" class="btn btn-outline-danger w-50">Batal</button>
                    <button type="button" id="btnBayar" class="btn btn-success w-50 fw-semibold">Bayar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Struk Berhasil -->
<div class="modal fade" id="modalStruk" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow text-center p-4" style="border-radius: 18px;">
            <div class="mx-auto mb-2 d-flex align-items-center justify-content-center rounded-circle" style="width: 48px; height: 48px; background: #ecfdf5; color: #10b981; font-size: 1.4rem;">
                <i class="bi bi-check-lg"></i>
            </div>
            <h5 class="fw-bold mb-1">Pembayaran Berhasil</h5>
            <p class="text-muted small mb-3">Stok obat sudah diperbarui.</p>
            <div class="bg-light rounded-3 p-3 text-start small mb-3" id="detailStruk"></div>
            <button type="button" class="btn btn-success w-100" data-bs-dismiss="modal">Selesai</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const csrf = @json(csrf_token());
const urlUbah = @json(route('keranjang.ubah', ['obat' => '__ID__']));
const urlHapus = @json(route('keranjang.hapus', ['obat' => '__ID__']));
const urlBayar = @json(route('keranjang.bayar'));

const formatRp = (angka) => 'Rp ' + Math.round(angka).toLocaleString('id-ID');
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

const inputBayar = document.getElementById('inputUangBayar');
const pesanError = document.getElementById('pesanError');
const cekSemua = document.getElementById('cekSemua');
const baris = () => [...document.querySelectorAll('.item-row')];
const barisTercentang = () => baris().filter((r) => r.querySelector('.cek-item').checked);

function tampilkanError(teks) {
    pesanError.textContent = teks || '';
    pesanError.classList.toggle('d-none', !teks);
}

async function kirim(url, method, body) {
    const res = await fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: body ? JSON.stringify(body) : undefined,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
        const pesan = data.errors ? Object.values(data.errors)[0][0] : (data.message || 'Terjadi kesalahan, coba lagi.');
        throw new Error(pesan);
    }
    return data;
}

// Keranjang kanan dihitung ulang dari baris yang diceklis di sebelah kiri
function hitungUlang() {
    const dipilih = barisTercentang();
    const tbody = document.getElementById('isiKeranjang');
    let total = 0;

    if (dipilih.length === 0) {
        tbody.innerHTML = '<tr><td colspan="3" class="text-center text-muted py-3">Belum ada item dipilih</td></tr>';
    } else {
        tbody.innerHTML = dipilih.map((r) => {
            const sub = Number(r.dataset.harga) * Number(r.dataset.qty);
            total += sub;
            return `<tr>
                <td>${esc(r.dataset.nama)}</td>
                <td class="text-center">${esc(r.dataset.qty)}</td>
                <td class="text-end">${formatRp(sub)}</td>
            </tr>`;
        }).join('');
    }

    document.getElementById('totalBayarText').textContent = formatRp(total);
    document.getElementById('totalBayarText').dataset.total = total;
    hitungKembalian();

    if (cekSemua) {
        const aktif = baris().filter((r) => !r.querySelector('.cek-item').disabled);
        cekSemua.checked = aktif.length > 0 && aktif.every((r) => r.querySelector('.cek-item').checked);
    }
}

function hitungKembalian() {
    const total = Number(document.getElementById('totalBayarText').dataset.total || 0);
    const bayar = parseInt(inputBayar.value) || 0;
    const selisih = bayar - total;
    document.getElementById('kembalianText').textContent =
        selisih >= 0 ? formatRp(selisih) : 'Kurang ' + formatRp(Math.abs(selisih));
}

function setQty(row, qty) {
    row.dataset.qty = qty;
    row.querySelector('.qty-text').textContent = qty;
    row.querySelector('.subtotal-text').textContent = formatRp(Number(row.dataset.harga) * qty);
}

baris().forEach((row) => {
    const id = row.dataset.id;

    row.querySelector('.cek-item').addEventListener('change', hitungUlang);

    async function ubah(qtyBaru) {
        tampilkanError('');
        try {
            const data = await kirim(urlUbah.replace('__ID__', id), 'PATCH', { jumlah: qtyBaru });
            row.dataset.stok = data.stok;
            setQty(row, data.jumlah);
            if (data.message) tampilkanError(data.message);
            hitungUlang();
        } catch (e) {
            tampilkanError(e.message);
        }
    }

    row.querySelector('.btn-tambah').addEventListener('click', () => ubah(Number(row.dataset.qty) + 1));
    row.querySelector('.btn-kurang').addEventListener('click', () => {
        if (Number(row.dataset.qty) > 1) ubah(Number(row.dataset.qty) - 1);
    });

    row.querySelector('.btn-hapus').addEventListener('click', async () => {
        tampilkanError('');
        try {
            await kirim(urlHapus.replace('__ID__', id), 'DELETE');
            row.remove();
            if (baris().length === 0) return location.reload();
            hitungUlang();
        } catch (e) {
            tampilkanError(e.message);
        }
    });
});

if (cekSemua) {
    cekSemua.addEventListener('change', () => {
        baris().forEach((r) => {
            const cek = r.querySelector('.cek-item');
            if (!cek.disabled) cek.checked = cekSemua.checked;
        });
        hitungUlang();
    });
}

inputBayar.addEventListener('input', hitungKembalian);

document.getElementById('btnBatal').addEventListener('click', () => {
    baris().forEach((r) => { r.querySelector('.cek-item').checked = false; });
    inputBayar.value = '';
    tampilkanError('');
    hitungUlang();
});

document.getElementById('btnBayar').addEventListener('click', async () => {
    tampilkanError('');
    const dipilih = barisTercentang();
    const total = Number(document.getElementById('totalBayarText').dataset.total || 0);
    const bayar = parseInt(inputBayar.value) || 0;

    if (dipilih.length === 0) return tampilkanError('Centang minimal satu obat yang ingin dibayar.');
    if (bayar < total) return tampilkanError('Nominal uang bayar kurang!');

    const tombol = document.getElementById('btnBayar');
    tombol.disabled = true;

    try {
        const data = await kirim(urlBayar, 'POST', {
            obat_id: dipilih.map((r) => Number(r.dataset.id)),
            uang_bayar: bayar,
        });

        document.getElementById('detailStruk').innerHTML =
            `<div class="d-flex justify-content-between mb-2"><span class="text-muted">No Transaksi</span><strong>${esc(data.nomor)}</strong></div>` +
            data.items.map((i) =>
                `<div class="d-flex justify-content-between"><span>${esc(i.nama)} (${esc(i.jumlah)}x)</span><span>${formatRp(i.subtotal)}</span></div>`
            ).join('') +
            `<hr class="my-2">` +
            `<div class="d-flex justify-content-between mb-1"><span class="text-muted">Total</span><strong>${formatRp(data.total)}</strong></div>` +
            `<div class="d-flex justify-content-between mb-1"><span class="text-muted">Bayar</span><strong>${formatRp(data.bayar)}</strong></div>` +
            `<div class="d-flex justify-content-between"><span class="text-muted">Kembalian</span><strong class="text-success">${formatRp(data.kembalian)}</strong></div>`;

        const modal = document.getElementById('modalStruk');
        modal.addEventListener('hidden.bs.modal', () => location.reload(), { once: true });
        new bootstrap.Modal(modal).show();
    } catch (e) {
        tampilkanError(e.message);
        tombol.disabled = false;
    }
});

hitungUlang();
</script>
@endpush
