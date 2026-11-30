<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Transaksi extends Model
{
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_DIANTAR = 'diantar';
    public const STATUS_SAMPAI = 'sampai';

    /** Urutan tahap pesanan. */
    public const DAFTAR_STATUS = [self::STATUS_DIPROSES, self::STATUS_DIANTAR, self::STATUS_SAMPAI];

    /** Label yang dilihat admin. */
    public const LABEL_ADMIN = [
        self::STATUS_DIPROSES => 'Diproses',
        self::STATUS_DIANTAR => 'Diantar',
        self::STATUS_SAMPAI => 'Sampai',
    ];

    protected $fillable = [
        'nomor', 'waktu', 'user_id', 'total', 'nominal_bayar', 'kembalian',
        'status', 'diantar_at', 'sampai_at',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'diantar_at' => 'datetime',
            'sampai_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class);
    }

    /**
     * Ubah status pesanan (oleh admin). Waktu "diantar" dan "sampai" ikut diatur:
     * terisi saat tahap itu tercapai, dikosongkan lagi jika admin mengoreksi mundur.
     */
    public function ubahStatus(string $status): void
    {
        $tahap = array_search($status, self::DAFTAR_STATUS, true) + 1;

        $this->update([
            'status' => $status,
            'diantar_at' => $tahap >= 2 ? ($this->diantar_at ?? now()) : null,
            'sampai_at' => $tahap >= 3 ? ($this->sampai_at ?? now()) : null,
        ]);
    }

    public function getLabelStatusAttribute(): string
    {
        return self::LABEL_ADMIN[$this->status] ?? ucfirst((string) $this->status);
    }

    /** Label yang dilihat pelanggan. */
    public function getLabelStatusPelangganAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DIANTAR => 'Sedang diantar',
            self::STATUS_SAMPAI => 'Pesanan sampai',
            default => 'Mempersiapkan pesanan',
        };
    }

    public function getPesanStatusAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DIANTAR => 'Pesanan Anda sedang dalam perjalanan menuju Anda.',
            self::STATUS_SAMPAI => 'Pesanan sudah sampai. Terima kasih sudah berbelanja di ApotekCare!',
            default => 'Pesanan Anda sudah kami terima dan sedang dipersiapkan.',
        };
    }

    public function getBadgeStatusAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DIANTAR => 'bg-info text-dark',
            self::STATUS_SAMPAI => 'bg-success',
            default => 'bg-warning text-dark',
        };
    }

    /** Tahap saat ini: 1 = diproses, 2 = diantar, 3 = sampai. */
    public function getTahapStatusAttribute(): int
    {
        $indeks = array_search($this->status, self::DAFTAR_STATUS, true);

        return $indeks === false ? 1 : $indeks + 1;
    }

    /** Tiga langkah pelacakan untuk ditampilkan ke pelanggan. */
    public function getRiwayatStatusAttribute(): array
    {
        $tahap = $this->tahap_status;

        $langkah = [
            ['judul' => 'Mempersiapkan', 'ikon' => 'bi-box-seam', 'waktu' => $this->waktu],
            ['judul' => 'Diantar', 'ikon' => 'bi-truck', 'waktu' => $this->diantar_at],
            ['judul' => 'Sampai', 'ikon' => 'bi-house-check', 'waktu' => $this->sampai_at],
        ];

        return array_map(
            fn (array $item, int $indeks) => $item + [
                'selesai' => $indeks + 1 <= $tahap,
                'sekarang' => $indeks + 1 === $tahap,
            ],
            $langkah,
            array_keys($langkah),
        );
    }

    /**
     * Ringkasan item per obat beserta batch yang dipakai (FEFO).
     * Butuh relasi details.obat dan details.batch sudah dimuat.
     */
    public function getRingkasanItemAttribute(): Collection
    {
        return $this->details->groupBy('obat_id')->map(fn (Collection $baris) => [
            'nama' => $baris->first()->obat->nama,
            'jumlah' => (int) $baris->sum('jumlah'),
            'subtotal' => (float) $baris->sum('subtotal'),
            'batch' => $baris->map(fn ($d) => $d->batch->nomor_batch.' ('.$d->jumlah.')')->implode(', '),
        ])->values();
    }
}
