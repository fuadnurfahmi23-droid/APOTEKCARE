<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class pelangganController extends Controller
{
    /** Key session keranjang: [obat_id => jumlah]. */
    private const SESSION_KERANJANG = 'keranjang';

    // ===== Halaman =====

    public function dasboard_pelanggan(Request $request)
    {
        $user = $request->user();
        $isi = $this->isiKeranjang();

        // Ringkasan keranjang (harga selalu dari database)
        $itemKeranjang = Obat::query()
            ->whereIn('id', array_keys($isi))
            ->orderBy('nama')
            ->get()
            ->map(fn (Obat $obat) => [
                'nama'     => $obat->nama,
                'qty'      => $isi[$obat->id],
                'subtotal' => $isi[$obat->id] * (float) $obat->harga_jual,
            ]);

        // Riwayat belanja milik pelanggan ini saja
        $riwayat = $user->transaksis()
            ->withSum('details as jumlah_item', 'jumlah')
            ->latest('waktu')
            ->limit(5)
            ->get();

        // Kategori yang masih punya obat siap dijual (ada batch tersedia)
        $kategoris = Obat::query()
            ->whereHas('batches', fn ($q) => $q->tersedia())
            ->select('kategori', DB::raw('count(*) as jumlah'))
            ->groupBy('kategori')
            ->orderBy('kategori')
            ->get();

        return view('pelanggan.dashboard', [
            'itemKeranjang'   => $itemKeranjang,
            'totalKeranjang'  => $itemKeranjang->sum('subtotal'),
            'riwayat'         => $riwayat,
            'jumlahTransaksi' => $user->transaksis()->count(),
            'totalBelanja'    => (float) $user->transaksis()->sum('total'),
            'kategoris'       => $kategoris,
            'produkTersedia'  => $kategoris->sum('jumlah'),
        ]);
    }

    public function list_obat()
    {
        $obats = Obat::query()
            ->withSum(['batches as stok_tersedia' => fn ($q) => $q->tersedia()], 'sisa_stok')
            ->withMin(['batches as expired_terdekat' => fn ($q) => $q->tersedia()], 'tanggal_kedaluwarsa')
            ->orderBy('nama')
            ->get();

        $kategoris = Obat::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        return view('pelanggan.toko', compact('obats', 'kategoris'));
    }

    public function keranjang()
    {
        $isi = $this->isiKeranjang();

        $obats = Obat::query()
            ->whereIn('id', array_keys($isi))
            ->withSum(['batches as stok_tersedia' => fn ($q) => $q->tersedia()], 'sisa_stok')
            ->orderBy('nama')
            ->get();

        $items = $obats->map(function (Obat $obat) use ($isi) {
            $stok = (int) $obat->stok_tersedia;
            $tersedia = $stok > 0;

            return [
                'obat'     => $obat,
                'stok'     => $stok,
                'tersedia' => $tersedia,
                // jumlah di keranjang tidak boleh melebihi stok yang sekarang ada
                'qty'      => $tersedia ? min($isi[$obat->id], $stok) : $isi[$obat->id],
            ];
        })->values();

        // Buang obat yang sudah dihapus dari database & sesuaikan jumlah dengan stok terbaru
        session([self::SESSION_KERANJANG => $items->mapWithKeys(fn ($i) => [$i['obat']->id => $i['qty']])->all()]);

        return view('layout.pelanggan', compact('items'));
    }

    public function pesananSaya(Request $request)
    {
        $pesanan = $request->user()->transaksis()
            ->with(['details.obat', 'details.batch'])
            ->latest('waktu')
            ->get();

        return view('pelanggan.pesanan', compact('pesanan'));
    }

    // ===== Aksi keranjang (dipanggil lewat fetch/JSON) =====

    public function tambahKeranjang(Request $request, Obat $obat): JsonResponse
    {
        $jumlah = max(1, $request->integer('jumlah', 1));
        $stok = $obat->total_stok;

        if ($stok <= 0) {
            return response()->json(['message' => "{$obat->nama} sedang habis."], 422);
        }

        $keranjang = $this->isiKeranjang();
        $sudahAda = $keranjang[$obat->id] ?? 0;

        if ($sudahAda + $jumlah > $stok) {
            return response()->json([
                'message' => "Stok {$obat->nama} hanya {$stok}, di keranjang sudah ada {$sudahAda}.",
            ], 422);
        }

        $keranjang[$obat->id] = $sudahAda + $jumlah;
        session([self::SESSION_KERANJANG => $keranjang]);

        return response()->json([
            'message'     => "{$obat->nama} ditambahkan ke keranjang.",
            'jumlah_item' => count($keranjang),
        ]);
    }

    public function ubahJumlah(Request $request, Obat $obat): JsonResponse
    {
        $validated = $request->validate(['jumlah' => 'required|integer|min:1']);

        $keranjang = $this->isiKeranjang();

        if (! isset($keranjang[$obat->id])) {
            return response()->json(['message' => 'Obat tidak ada di keranjang.'], 404);
        }

        $stok = $obat->total_stok;
        $jumlah = min($validated['jumlah'], max($stok, 1));

        $keranjang[$obat->id] = $jumlah;
        session([self::SESSION_KERANJANG => $keranjang]);

        return response()->json([
            'jumlah'  => $jumlah,
            'stok'    => $stok,
            'message' => $validated['jumlah'] > $jumlah ? "Stok {$obat->nama} hanya {$stok}." : null,
        ]);
    }

    public function hapusDariKeranjang(Obat $obat): JsonResponse
    {
        $keranjang = $this->isiKeranjang();
        unset($keranjang[$obat->id]);
        session([self::SESSION_KERANJANG => $keranjang]);

        return response()->json(['jumlah_item' => count($keranjang)]);
    }

    // ===== Pembayaran =====

    /**
     * Bayar obat yang DICEKLIST saja. Jumlah diambil dari keranjang (session) dan harga dari
     * database, bukan dari kiriman browser. Stok dikurangi dari batch dengan kedaluwarsa
     * terdekat (FEFO); jika satu batch tidak cukup, sisanya diambil dari batch berikutnya.
     */
    public function bayar(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'obat_id'    => 'required|array|min:1',
            'obat_id.*'  => 'integer|distinct',
            'uang_bayar' => 'required|numeric|min:0',
        ], [
            'obat_id.required' => 'Centang minimal satu obat yang ingin dibayar.',
            'obat_id.min'      => 'Centang minimal satu obat yang ingin dibayar.',
        ]);

        $keranjang = $this->isiKeranjang();

        // Hanya obat yang benar-benar ada di keranjang. Urut id agar penguncian baris konsisten.
        $ids = collect($validated['obat_id'])
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => isset($keranjang[$id]))
            ->sort()
            ->values();

        if ($ids->isEmpty()) {
            throw ValidationException::withMessages(['obat_id' => 'Obat yang dipilih tidak ada di keranjang.']);
        }

        $uangBayar = (float) $validated['uang_bayar'];

        $transaksi = DB::transaction(function () use ($ids, $keranjang, $uangBayar, $request) {
            $obats = Obat::query()->whereIn('id', $ids)->get()->keyBy('id');

            $baris = [];
            $total = 0.0;

            foreach ($ids as $id) {
                $obat = $obats->get($id);
                $butuh = $keranjang[$id];

                if (! $obat) {
                    throw ValidationException::withMessages(['obat_id' => 'Salah satu obat sudah tidak tersedia.']);
                }

                // Batch yang belum kedaluwarsa, kedaluwarsa terdekat dulu; dikunci agar aman dari
                // pembelian bersamaan oleh pelanggan lain.
                $batches = $obat->batches()->tersedia()->fefo()->lockForUpdate()->get();
                $stok = (int) $batches->sum('sisa_stok');

                if ($stok < $butuh) {
                    throw ValidationException::withMessages([
                        'obat_id' => "Stok {$obat->nama} tidak cukup (tersedia {$stok}, diminta {$butuh}).",
                    ]);
                }

                $harga = (float) $obat->harga_jual;
                $sisaButuh = $butuh;

                foreach ($batches as $batch) {
                    if ($sisaButuh <= 0) {
                        break;
                    }

                    $ambil = min((int) $batch->sisa_stok, $sisaButuh);
                    $batch->decrement('sisa_stok', $ambil);
                    $sisaButuh -= $ambil;

                    $baris[] = [
                        'obat_id'       => $obat->id,
                        'batch_obat_id' => $batch->id,
                        'jumlah'        => $ambil,
                        'harga_satuan'  => $harga,
                        'subtotal'      => $ambil * $harga,
                    ];
                }

                $total += $butuh * $harga;
            }

            if ($uangBayar < $total) {
                // Melempar exception membatalkan seluruh pengurangan stok di atas.
                throw ValidationException::withMessages([
                    'uang_bayar' => 'Uang bayar kurang Rp '.number_format($total - $uangBayar, 0, ',', '.').'.',
                ]);
            }

            $transaksi = Transaksi::create([
                'nomor'         => 'TRX-'.now()->format('ymdHis').'-'.Str::upper(Str::random(4)),
                'waktu'         => now(),
                'user_id'       => $request->user()->id,
                'total'         => $total,
                'nominal_bayar' => $uangBayar,
                'kembalian'     => $uangBayar - $total,
                'status'        => Transaksi::STATUS_DIPROSES, // langsung masuk ke daftar pesanan admin
            ]);

            $transaksi->details()->createMany($baris);

            return $transaksi;
        });

        // Yang sudah dibayar keluar dari keranjang; yang tidak diceklis tetap tinggal.
        session([self::SESSION_KERANJANG => array_diff_key($keranjang, array_flip($ids->all()))]);

        $transaksi->load('details.obat', 'details.batch');

        return response()->json([
            'nomor'     => $transaksi->nomor,
            'total'     => (float) $transaksi->total,
            'bayar'     => (float) $transaksi->nominal_bayar,
            'kembalian' => (float) $transaksi->kembalian,
            'items'     => $transaksi->details->groupBy('obat_id')->map(fn ($rows) => [
                'nama'     => $rows->first()->obat->nama,
                'jumlah'   => $rows->sum('jumlah'),
                'subtotal' => (float) $rows->sum('subtotal'),
            ])->values(),
        ]);
    }

    // ===== Helper =====

    /** @return array<int, int> obat_id => jumlah */
    private function isiKeranjang(): array
    {
        return collect(session(self::SESSION_KERANJANG, []))
            ->mapWithKeys(fn ($jumlah, $id) => [(int) $id => max(1, (int) $jumlah)])
            ->all();
    }
}
