<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Pengelolaan pesanan oleh admin. */
class PesananController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('status');
        if (! in_array($filter, Transaksi::DAFTAR_STATUS, true)) {
            $filter = null;
        }

        $pesanan = Transaksi::query()
            ->with(['user', 'details.obat', 'details.batch'])
            ->withSum('details as jumlah_item', 'jumlah')
            ->when($filter, fn ($query) => $query->where('status', $filter))
            // Pesanan yang belum selesai ditampilkan paling atas
            ->orderByRaw("case status when 'diproses' then 0 when 'diantar' then 1 else 2 end")
            ->latest('waktu')
            ->get();

        $jumlah = Transaksi::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $tab = collect([['kode' => null, 'label' => 'Semua', 'jumlah' => $jumlah->sum()]])
            ->concat(collect(Transaksi::LABEL_ADMIN)->map(fn (string $label, string $kode) => [
                'kode' => $kode,
                'label' => $label,
                'jumlah' => $jumlah[$kode] ?? 0,
            ])->values());

        return view('index', [
            'pesanan' => $pesanan,
            'tab' => $tab,
            'filter' => $filter,
            'daftarStatus' => Transaksi::LABEL_ADMIN,
        ]);
    }

    public function ubahStatus(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Transaksi::DAFTAR_STATUS)],
        ]);

        $transaksi->ubahStatus($validated['status']);

        return back()->with('success', "Pesanan {$transaksi->nomor} sekarang berstatus {$transaksi->label_status}.");
    }
}
