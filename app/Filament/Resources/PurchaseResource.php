<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PurchaseResource\Pages;
use App\Models\Purchase;
use App\Models\VarianProduk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PurchaseResource extends Resource
{
    protected static ?string $model = Purchase::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationGroup = 'Transaksi';
    protected static ?string $modelLabel = 'Pembelian Stok (PO)';

    public static function canViewAny(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pembelian')
                    ->schema([
                        Forms\Components\Select::make('pemasok_id')
                            ->relationship('pemasok', 'nama')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label('Pemasok / Supplier'),

                        Forms\Components\DatePicker::make('tanggal_beli')
                            ->required()
                            ->default(now())
                            ->label('Tanggal Pembelian'),

                        Forms\Components\Select::make('status')
                            ->options([
                                'PENDING' => 'Menunggu (Draft / Dipesan)',
                                'RECEIVED' => 'Diterima / Selesai (Tambah Stok)',
                                'CANCELLED' => 'Dibatalkan',
                            ])
                            ->required()
                            ->default('PENDING')
                            ->helperText('Ubah ke "Diterima / Selesai" setelah barang fisik sampai untuk menambah stok otomatis.')
                            ->label('Status Pembelian'),

                        Forms\Components\TextInput::make('total_biaya')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->readOnly()
                            ->required()
                            ->label('Total Biaya'),
                    ])->columns(2),

                Forms\Components\Section::make('Daftar Item Produk')
                    ->schema([
                        Forms\Components\Repeater::make('purchaseItems')
                            ->relationship('purchaseItems')
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                self::hitungTotalBiaya($get, $set);
                            })
                            ->schema([
                                Forms\Components\Select::make('varian_produk_id')
                                    ->label('Varian Produk (SKU)')
                                    ->options(function () {
                                        return VarianProduk::with('produk')
                                            ->get()
                                            ->mapWithKeys(function ($varian) {
                                                $namaProduk = $varian->produk?->nama_produk ?? 'Produk';
                                                return [
                                                    $varian->id => "{$namaProduk} - {$varian->nama_varian} [{$varian->sku}]",
                                                ];
                                            });
                                    })
                                    ->required()
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                        $varian = VarianProduk::find($state);
                                        $harga = $varian ? (float) $varian->harga_beli : 0;
                                        $qty = (int) ($get('jumlah') ?: 1);

                                        $set('harga_beli', $harga);
                                        $set('subtotal', $harga * $qty);
                                    })
                                    ->columnSpan(2),

                                Forms\Components\TextInput::make('jumlah')
                                    ->numeric()
                                    ->required()
                                    ->minValue(1)
                                    ->default(1)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                        $qty = (int) ($state ?: 0);
                                        $harga = (float) ($get('harga_beli') ?: 0);
                                        $set('subtotal', $qty * $harga);
                                    })
                                    ->label('Jumlah (Qty)'),

                                Forms\Components\TextInput::make('harga_beli')
                                    ->numeric()
                                    ->required()
                                    ->prefix('Rp')
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                        $harga = (float) ($state ?: 0);
                                        $qty = (int) ($get('jumlah') ?: 0);
                                        $set('subtotal', $qty * $harga);
                                    })
                                    ->label('Harga Beli Satuan'),

                                Forms\Components\TextInput::make('subtotal')
                                    ->numeric()
                                    ->required()
                                    ->prefix('Rp')
                                    ->default(0)
                                    ->readOnly()
                                    ->label('Subtotal'),
                            ])
                            ->columns(5)
                            ->columnSpanFull()
                            ->defaultItems(1)
                            ->label('Item Barang'),
                    ]),

                Forms\Components\Section::make('Catatan Tambahan')
                    ->schema([
                        Forms\Components\Textarea::make('catatan')
                            ->columnSpanFull()
                            ->placeholder('Catatan atau nomor nota dari supplier...'),
                    ]),
            ]);
    }

    protected static function hitungTotalBiaya(Get $get, Set $set): void
    {
        $items = $get('purchaseItems') ?? [];
        $total = collect($items)->sum(function ($item) {
            $qty = (int) ($item['jumlah'] ?? 0);
            $harga = (float) ($item['harga_beli'] ?? 0);
            return $qty * $harga;
        });

        $set('total_biaya', $total);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kode_purchase')
                    ->searchable()
                    ->sortable()
                    ->label('No. PO'),
                Tables\Columns\TextColumn::make('pemasok.nama')
                    ->searchable()
                    ->sortable()
                    ->label('Pemasok'),
                Tables\Columns\TextColumn::make('tanggal_beli')
                    ->date()
                    ->sortable()
                    ->label('Tanggal'),
                Tables\Columns\TextColumn::make('total_biaya')
                    ->money('IDR')
                    ->sortable()
                    ->label('Total Biaya'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'RECEIVED' => 'success',
                        'PENDING' => 'warning',
                        'CANCELLED' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPurchases::route('/'),
            'create' => Pages\CreatePurchase::route('/create'),
            'edit' => Pages\EditPurchase::route('/{record}/edit'),
        ];
    }
}