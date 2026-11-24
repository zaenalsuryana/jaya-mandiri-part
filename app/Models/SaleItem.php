<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'varian_produk_id',
        'jumlah',
        'harga_modal_saat_jual',
        'harga_jual',
        'diskon_item',
        'subtotal',
    ];

    protected static function booted()
    {
        static::saving(function ($item) {
            $item->subtotal = max(0, ($item->jumlah * $item->harga_jual) - ($item->diskon_item ?? 0));

            if (empty($item->harga_modal_saat_jual) && $item->varian_produk_id) {
                $varian = VarianProduk::find($item->varian_produk_id);
                $item->harga_modal_saat_jual = $varian?->harga_beli ?? 0;
            }
        });
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function varianProduk()
    {
        return $this->belongsTo(VarianProduk::class);
    }
}
