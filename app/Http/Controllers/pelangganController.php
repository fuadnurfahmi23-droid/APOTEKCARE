<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use Illuminate\Http\Request;

class pelangganController extends Controller
{
    public function keranjang(Request $request){
        $obats = Obat::query()
            ->with(['batches' => fn ($query) => $query->tersedia()])
            ->cari($request->string('q')->toString())
            ->orderBy('nama')
            ->get();

        return view('layout.pelanggan', compact('obats'));
    }

    public function dasboard_pelanggan(){
        return view('pelanggan.dashboard');
    }

    public function list_obat(){
        $obats = Obat::query()
            ->withSum(['batches as stok_tersedia' => fn ($q) => $q->tersedia()], 'sisa_stok')
            ->withMin(['batches as expired_terdekat' => fn ($q) => $q->tersedia()], 'tanggal_kedaluwarsa')
            ->orderBy('nama')
            ->get();

        $kategoris = Obat::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        return view('pelanggan.toko', compact('obats', 'kategoris'));
    }
}
