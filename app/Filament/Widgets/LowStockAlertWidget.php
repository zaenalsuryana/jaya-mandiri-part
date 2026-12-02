<?php

namespace App\Filament\Widgets;

use App\Models\VarianProduk;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LowStockAlertWidget extends BaseWidget
{
    protected static ?string $heading = 'Peringatan Stok Menipis (≤ 5 Unit)';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                VarianProduk::query()
                    ->with(['produk.merek', 'produk.kategori'])
                    ->where('stok', '<=', 5)
                    ->orderBy('stok', 'asc')
            )
            ->columns([
                Tables\Columns\TextColumn::make('sku')
                    ->label('Kode SKU')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('produk.nama_produk')
                    ->label('Nama Produk')
                    ->searchable(),

                Tables\Columns\TextColumn::make('nama_varian')
                    ->label('Varian / Tipe'),

                Tables\Columns\TextColumn::make('produk.merek.nama_merek')
                    ->label('Merek')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('harga_beli')
                    ->label('Harga Modal')
                    ->money('IDR', locale: 'id')
                    ->visible(fn (): bool => auth()->user()?->isOwner() ?? false),

                Tables\Columns\TextColumn::make('stok')
                    ->label('Sisa Stok')
                    ->badge()
                    ->color(fn (int $state): string => $state === 0 ? 'danger' : 'warning')
                    ->formatStateUsing(fn (int $state): string => $state === 0 ? 'HABIS (0)' : "{$state} unit"),
            ])
            ->emptyStateHeading('Semua stok aman')
            ->emptyStateDescription('Tidak ada varian sparepart dengan stok di bawah 5 unit.');
    }
}