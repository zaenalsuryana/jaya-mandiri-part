<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_invoice',
        'pelanggan_id',
        'user_id',
        'tanggal_jual',
        'tipe_harga',
        'metode_pembayaran',
        'status_pembayaran',
        'status',
        'subtotal',
        'diskon',
        'total_harga',
        'jumlah_bayar',
        'kembalian',
        'catatan',
        'is_stock_deducted',
    ];

    protected $casts = [
        'tanggal_jual' => 'datetime',
        'is_stock_deducted' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function ($sale) {
            if (empty($sale->kode_invoice)) {
                $prefix = 'INV-' . now()->format('ymd') . '-';
                $lastSale = self::where('kode_invoice', 'like', $prefix . '%')
                    ->orderBy('id', 'desc')
                    ->first();

                $nextNumber = $lastSale
                    ? ((int) substr($lastSale->kode_invoice, -4)) + 1
                    : 1;

                $sale->kode_invoice = $prefix . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
            }

            if (empty($sale->user_id) && Auth::check()) {
                $sale->user_id = Auth::id();
            }
        });
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }

    /**
     * Kasir atau pengguna yang memproses transaksi penjualan.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function deductStock(): void
    {
        if ($this->status !== 'COMPLETED' || $this->is_stock_deducted) {
            return;
        }

        DB::transaction(function () {
            $this->load('items.varianProduk.produk');

            foreach ($this->items as $item) {
                $varian = $item->varianProduk;
                if (! $varian) {
                    continue;
                }

                if ($varian->stok < $item->jumlah) {
                    $namaProduk = $varian->produk?->nama_produk ?? 'Produk';
                    throw ValidationException::withMessages([
                        'items' => "Stok {$namaProduk} ({$varian->nama_varian}) tidak mencukupi! Sisa stok: {$varian->stok}, diminta: {$item->jumlah}.",
                    ]);
                }

                $varian->decrement('stok', $item->jumlah);
            }

            $this->updateQuietly(['is_stock_deducted' => true]);
        });
    }

    public function restoreStock(): void
    {
        if ($this->status !== 'CANCELLED' || ! $this->is_stock_deducted) {
            return;
        }

        DB::transaction(function () {
            $this->load('items.varianProduk');

            foreach ($this->items as $item) {
                if ($item->varianProduk) {
                    $item->varianProduk->increment('stok', $item->jumlah);
                }
            }

            $this->updateQuietly(['is_stock_deducted' => false]);
        });
    }
}