<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_purchase',
        'pemasok_id',
        'tanggal_beli',
        'status',
        'total_biaya',
        'catatan',
    ];

    protected static function booted()
    {
        static::creating(function ($purchase) {
            if (empty($purchase->kode_purchase)) {
                $datePrefix = date('ymd');
                $count = self::whereDate('created_at', today())->count() + 1;
                $purchase->kode_purchase = 'PO-' . $datePrefix . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
            }
        });

        static::updated(function ($purchase) {
            if ($purchase->wasChanged('status') && $purchase->status === 'RECEIVED') {
                $purchase->terimaBarangDanTambahStok();
            }
        });
    }

    public function terimaBarangDanTambahStok(): void
    {
        DB::transaction(function () {
            $this->load('purchaseItems.varianProduk');

            foreach ($this->purchaseItems as $item) {
                $varian = $item->varianProduk;
                if (! $varian) {
                    continue;
                }

                $stokLama = (int) $varian->stok;
                $hargaLama = (float) $varian->harga_beli;
                $qtyMasuk = (int) $item->jumlah;
                $hargaMasuk = (float) $item->harga_beli;

                $totalStokBaru = $stokLama + $qtyMasuk;

                // Hitung harga modal rata-rata bergerak (Moving Average)
                if ($totalStokBaru > 0) {
                    $hargaModalBaru = (($stokLama * $hargaLama) + ($qtyMasuk * $hargaMasuk)) / $totalStokBaru;
                } else {
                    $hargaModalBaru = $hargaMasuk;
                }

                $varian->update([
                    'stok' => $totalStokBaru,
                    'harga_beli' => round($hargaModalBaru, 2),
                ]);
            }
        });
    }

    public function pemasok()
    {
        return $this->belongsTo(Pemasok::class);
    }

    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class);
    }
}