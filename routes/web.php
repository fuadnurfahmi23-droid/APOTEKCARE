<?php

use App\Http\Controllers\pagescontroler;
use App\Http\Controllers\pelangganController;
use App\Http\Controllers\PesananController;
use Illuminate\Support\Facades\Route;

// Halaman Login & Register
    Route::get('/', [pagescontroler::class, 'login'])->name('login');
    Route::post('/login', [pagescontroler::class, 'authenticate']);
    Route::get('/register', [pagescontroler::class, 'showRegister']);
    Route::post('/register', [pagescontroler::class, 'register']);
    Route::get('/dashboard', [pagescontroler::class, 'dasboard'])->name('dashboard');


// Halaman yang butuh Login (Grup Auth)
Route::post('/logout', [pagescontroler::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth', 'role:admin')->group(function () {
    // Menu Dasar
    Route::get('/profil', [pagescontroler::class, 'profil'])->name('profil');

    // Menu Kasir & Riwayat (Jika masih dipakai)
    Route::get('/kasir', [pagescontroler::class, 'kasir'])->name('kasir');
    Route::get('/riwayat', [pagescontroler::class, 'riwayat'])->name('riwayat');
    Route::get('/mengelola', [pagescontroler::class, 'mengelola'])->name('mengelola');
    Route::post('/mengelola', [pagescontroler::class, 'simpanObatModal'])->name('mengelola.simpan');
    Route::put('/mengelola/{obat}', [pagescontroler::class, 'updateObat'])->whereNumber('obat')->name('mengelola.update');
    Route::get('/obat/{obat}', [pagescontroler::class, 'detailObat'])->whereNumber('obat')->name('obat.detail');

    // ==========================================
    // MENU BARU (Sesuai Sidebar Inventory/Investor)
    // ==========================================
    Route::get('/semua-obat', [pagescontroler::class, 'semuaObat'])->name('semua-obat');
    Route::get('/daftar-obat', [pagescontroler::class, 'daftarObat'])->name('daftar-obat');
    Route::post('/daftar-obat', [pagescontroler::class, 'simpanObat'])->name('daftar-obat.simpan');
    Route::get('/tambah-stok', [pagescontroler::class, 'tambahStok'])->name('tambah-stok');
    Route::post('/tambah-stok', [pagescontroler::class, 'simpanStok'])->name('tambah-stok.simpan');
    Route::get('/hapus-obat', [pagescontroler::class, 'hapusObat'])->name('hapus-obat');
    Route::delete('/hapus-obat/{obat}', [pagescontroler::class, 'hapusObatDariDaftar'])->name('hapus-obat.hapus');
    Route::get('/prioritas-obat', [pagescontroler::class, 'prioritasObat'])->name('prioritas-obat');

    // Pesanan pelanggan: admin yang mengatur statusnya (diproses -> diantar -> sampai)
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan');
    Route::patch('/pesanan/{transaksi}/status', [PesananController::class, 'ubahStatus'])->whereNumber('transaksi')->name('pesanan.status');
});

Route::middleware('auth', 'role:public')->group(function () {
    Route::get('/dashboard_pelanggan', [pelangganController::class, 'dasboard_pelanggan'])->name('dashboard-pelanggan');
    Route::get('/list_obat', [pelangganController::class, 'list_obat'])->name('list-obat');
    Route::get('/pesanan-saya', [pelangganController::class, 'pesananSaya'])->name('pesanan-saya');

    // Keranjang (disimpan di session) & pembayaran
    Route::get('/keranjang', [pelangganController::class, 'keranjang'])->name('keranjang');
    Route::post('/keranjang/tambah/{obat}', [pelangganController::class, 'tambahKeranjang'])->whereNumber('obat')->name('keranjang.tambah');
    Route::post('/keranjang/bayar', [pelangganController::class, 'bayar'])->name('keranjang.bayar');
    Route::patch('/keranjang/{obat}', [pelangganController::class, 'ubahJumlah'])->whereNumber('obat')->name('keranjang.ubah');
    Route::delete('/keranjang/{obat}', [pelangganController::class, 'hapusDariKeranjang'])->whereNumber('obat')->name('keranjang.hapus');
});
