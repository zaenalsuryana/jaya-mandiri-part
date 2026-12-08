<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SaleResource\Pages;
use App\Models\Pelanggan;
use App\Models\Sale;
use App\Models\VarianProduk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SaleResource extends Resource
{
    protected static ?string $model = Sale::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationGroup = 'Transaksi';

    protected static ?string $navigationLabel = 'Penjualan / Kasir (POS)';

    protected static ?string $modelLabel = 'Penjualan';

    protected static ?string $pluralModelLabel = 'Penjualan';

    protected static ?int $navigationSort = 2;

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Transaksi')
                    ->schema([
                        Forms\Components\TextInput::make('kode_invoice')
                            ->label('No. Invoice')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Otomatis saat disimpan'),

                        // [BARU 1/3] Menampilkan nama kasir pada form buat, detail, maupun edit transaksi
                        Forms\Components\Placeholder::make('kasir_name')
                            ->label('Kasir')
                            ->content(fn (?Sale $record): string => $record?->user?->name ?? auth()->user()?->name ?? '-'),
                        // [AKHIR BARU 1/3]

                        Forms\Components\DateTimePicker::make('tanggal_jual')
                            ->label('Tanggal & Waktu')
                            ->default(now())
                            ->required(),

                        Forms\Components\Select::make('pelanggan_id')
                            ->label('Pelanggan / Bengkel')
                            ->relationship('pelanggan', 'nama')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                $pelanggan = Pelanggan::find($state);
                                $tipeHarga = ($pelanggan && ($pelanggan->tingkat_harga === 'WHOLESALE' || $pelanggan->tipe === 'WORKSHOP'))
                                    ? 'WHOLESALE'
                                    : 'RETAIL';

                                $set('tipe_harga', $tipeHarga);
                                self::recalculateAllItemsPrice($get, $set, $tipeHarga);
                            })
                            ->helperText('Kosongkan untuk pelanggan umum (Ecer). Memilih Bengkel otomatis mengubah harga ke Grosir.'),

                        Forms\Components\Select::make('tipe_harga')
                            ->label('Kategori Harga')
                            ->options([
                                'RETAIL' => 'Harga Ecer (Umum)',
                                'WHOLESALE' => 'Harga Grosir (Bengkel)',
                            ])
                            ->default('RETAIL')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                self::recalculateAllItemsPrice($get, $set, $state);
                            }),

                        Forms\Components\Select::make('status')
                            ->label('Status Transaksi')
                            ->options([
                                'DRAFT' => 'Draft (Belum Potong Stok)',
                                'COMPLETED' => 'Selesai (Potong Stok)',
                                'CANCELLED' => 'Dibatalkan (Kembalikan Stok)',
                            ])
                            ->default('COMPLETED')
                            ->required(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Daftar Barang (Keranjang)')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->relationship()
                            ->label('Item Penjualan')
                            ->schema([
                                Forms\Components\Select::make('varian_produk_id')
                                    ->label('Produk / Varian (SKU)')
                                    ->options(function () {
                                        return VarianProduk::with('produk')
                                            ->get()
                                            ->mapWithKeys(function ($varian) {
                                                $namaProduk = $varian->produk?->nama_produk ?? 'Produk';
                                                return [
                                                    $varian->id => "{$namaProduk} - {$varian->nama_varian} [{$varian->sku}] (Stok: {$varian->stok})",
                                                ];
                                            });
                                    })
                                    ->searchable()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                        $varian = VarianProduk::find($state);
                                        if (! $varian) {
                                            return;
                                        }

                                        $tipeHarga = $get('../../tipe_harga') ?? 'RETAIL';
                                        $harga = $tipeHarga === 'WHOLESALE' ? $varian->harga_grosir : $varian->harga_jual;
                                        $qty = (int) ($get('jumlah') ?: 1);
                                        $diskonItem = (float) ($get('diskon_item') ?: 0);

                                        $set('harga_modal_saat_jual', $varian->harga_beli);
                                        $set('harga_jual', $harga);
                                        $set('subtotal', max(0, ($qty * $harga) - $diskonItem));
                                        self::updateTotals($get, $set, '../../');
                                    })
                                    ->columnSpan(4),

                                Forms\Components\TextInput::make('jumlah')
                                    ->label('Qty')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                        $harga = (float) ($get('harga_jual') ?: 0);
                                        $diskonItem = (float) ($get('diskon_item') ?: 0);
                                        $set('subtotal', max(0, ((int) $state * $harga) - $diskonItem));
                                        self::updateTotals($get, $set, '../../');
                                    })
                                    ->columnSpan(2),

                                Forms\Components\TextInput::make('harga_jual')
                                    ->label('Harga Satuan')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                        $qty = (int) ($get('jumlah') ?: 1);
                                        $diskonItem = (float) ($get('diskon_item') ?: 0);
                                        $set('subtotal', max(0, ($qty * (float) $state) - $diskonItem));
                                        self::updateTotals($get, $set, '../../');
                                    })
                                    ->columnSpan(2),

                                Forms\Components\TextInput::make('diskon_item')
                                    ->label('Diskon Item')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->default(0)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                        $qty = (int) ($get('jumlah') ?: 1);
                                        $harga = (float) ($get('harga_jual') ?: 0);
                                        $set('subtotal', max(0, ($qty * $harga) - (float) $state));
                                        self::updateTotals($get, $set, '../../');
                                    })
                                    ->columnSpan(2),

                                Forms\Components\TextInput::make('subtotal')
                                    ->label('Subtotal')
                                    ->numeric()
                                    ->prefix('Rp')
                                    ->readOnly()
                                    ->default(0)
                                    ->columnSpan(2),

                                Forms\Components\Hidden::make('harga_modal_saat_jual')
                                    ->default(0),
                            ])
                            ->columns(12)
                            ->defaultItems(1)
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                self::updateTotals($get, $set, '');
                            }),
                    ]),

                Forms\Components\Section::make('Pembayaran & Ringkasan')
                    ->schema([
                        Forms\Components\Select::make('metode_pembayaran')
                            ->label('Metode Pembayaran')
                            ->options([
                                'CASH' => 'Tunai (Cash)',
                                'TRANSFER' => 'Transfer Bank',
                                'QRIS' => 'QRIS',
                                'TEMPO' => 'Tempo / Piutang Bengkel',
                            ])
                            ->default('CASH')
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set) {
                                if ($state === 'TEMPO') {
                                    $set('status_pembayaran', 'UNPAID');
                                } else {
                                    $set('status_pembayaran', 'PAID');
                                }
                            }),

                        Forms\Components\Select::make('status_pembayaran')
                            ->label('Status Pembayaran')
                            ->options([
                                'PAID' => 'Lunas (Paid)',
                                'PARTIAL' => 'Bayar Sebagian (DP)',
                                'UNPAID' => 'Belum Lunas / Tempo',
                            ])
                            ->default('PAID')
                            ->required(),

                        Forms\Components\TextInput::make('subtotal')
                            ->label('Subtotal Barang')
                            ->numeric()
                            ->prefix('Rp')
                            ->readOnly()
                            ->default(0),

                        Forms\Components\TextInput::make('diskon')
                            ->label('Diskon Nota')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                self::updateTotals($get, $set, '');
                            }),

                        Forms\Components\TextInput::make('total_harga')
                            ->label('Grand Total')
                            ->numeric()
                            ->prefix('Rp')
                            ->readOnly()
                            ->default(0),

                        Forms\Components\TextInput::make('jumlah_bayar')
                            ->label('Jumlah Dibayar')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                $total = (float) ($get('total_harga') ?: 0);
                                $bayar = (float) ($state ?: 0);
                                $set('kembalian', max(0, $bayar - $total));
                            }),

                        Forms\Components\TextInput::make('kembalian')
                            ->label('Kembalian')
                            ->numeric()
                            ->prefix('Rp')
                            ->readOnly()
                            ->default(0),

                        Forms\Components\Textarea::make('catatan')
                            ->label('Catatan Transaksi')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    protected static function recalculateAllItemsPrice(Get $get, Set $set, string $tipeHarga): void
    {
        $items = $get('items') ?? [];
        $subtotalAll = 0;

        foreach ($items as $key => $item) {
            if (! empty($item['varian_produk_id'])) {
                $varian = VarianProduk::find($item['varian_produk_id']);
                if ($varian) {
                    $harga = $tipeHarga === 'WHOLESALE' ? $varian->harga_grosir : $varian->harga_jual;
                    $qty = (int) ($item['jumlah'] ?? 1);
                    $diskonItem = (float) ($item['diskon_item'] ?? 0);
                    $sub = max(0, ($qty * $harga) - $diskonItem);

                    $set("items.{$key}.harga_jual", $harga);
                    $set("items.{$key}.subtotal", $sub);
                    $subtotalAll += $sub;
                }
            }
        }

        $diskonNota = (float) ($get('diskon') ?: 0);
        $total = max(0, $subtotalAll - $diskonNota);
        $bayar = (float) ($get('jumlah_bayar') ?: 0);

        $set('subtotal', $subtotalAll);
        $set('total_harga', $total);
        $set('kembalian', max(0, $bayar - $total));
    }

    protected static function updateTotals(Get $get, Set $set, string $prefix = ''): void
    {
        $items = $get($prefix . 'items') ?? [];
        $subtotalAll = 0;

        foreach ($items as $item) {
            $subtotalAll += (float) ($item['subtotal'] ?? 0);
        }

        $diskonNota = (float) ($get($prefix . 'diskon') ?: 0);
        $total = max(0, $subtotalAll - $diskonNota);
        $bayar = (float) ($get($prefix . 'jumlah_bayar') ?: 0);

        $set($prefix . 'subtotal', $subtotalAll);
        $set($prefix . 'total_harga', $total);
        $set($prefix . 'kembalian', max(0, $bayar - $total));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kode_invoice')
                    ->label('No. Invoice')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('tanggal_jual')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                // [BARU 2/3] Kolom nama kasir yang memproses transaksi
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Kasir')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                // [AKHIR BARU 2/3]

                Tables\Columns\TextColumn::make('pelanggan.nama')
                    ->label('Pelanggan')
                    ->default('Pelanggan Umum')
                    ->searchable(),

                Tables\Columns\TextColumn::make('tipe_harga')
                    ->label('Kategori Harga')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'WHOLESALE' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => $state === 'WHOLESALE' ? 'Grosir' : 'Ecer'),

                Tables\Columns\TextColumn::make('total_harga')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status_pembayaran')
                    ->label('Pembayaran')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'PAID' => 'success',
                        'PARTIAL' => 'warning',
                        'UNPAID' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'COMPLETED' => 'success',
                        'DRAFT' => 'warning',
                        'CANCELLED' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'DRAFT' => 'Draft',
                        'COMPLETED' => 'Selesai',
                        'CANCELLED' => 'Dibatalkan',
                    ]),
                Tables\Filters\SelectFilter::make('status_pembayaran')
                    ->options([
                        'PAID' => 'Lunas',
                        'PARTIAL' => 'Bayar Sebagian',
                        'UNPAID' => 'Belum Lunas / Tempo',
                    ]),

                // [BARU 3/3] Filter transaksi berdasarkan kasir
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Kasir')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                // [AKHIR BARU 3/3]
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('print')
                    ->label('Cetak Nota')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn (Sale $record): string => route('sales.print', $record))
                    ->openUrlInNewTab(),

                Tables\Actions\Action::make('markAsPaid')
                    ->label('Lunasi')
                    ->icon('heroicon-o-check-circle')
                    ->color('warning')
                    ->visible(fn (Sale $record): bool => in_array($record->status_pembayaran, ['UNPAID', 'PARTIAL']) && $record->status === 'COMPLETED')
                    ->requiresConfirmation()
                    ->modalHeading('Konfirmasi Pelunasan Piutang')
                    ->modalDescription(fn (Sale $record): string => "Tandai nota {$record->kode_invoice} sebesar Rp " . number_format($record->total_harga, 0, ',', '.') . " sebagai LUNAS?")
                    ->form([
                        Forms\Components\Select::make('metode_pembayaran')
                            ->label('Metode Pelunasan')
                            ->options([
                                'CASH' => 'Tunai (Cash)',
                                'TRANSFER' => 'Transfer Bank',
                                'QRIS' => 'QRIS',
                            ])
                            ->default('CASH')
                            ->required(),
                    ])
                    ->action(function (Sale $record, array $data): void {
                        $record->update([
                            'status_pembayaran' => 'PAID',
                            'metode_pembayaran' => $data['metode_pembayaran'],
                            'jumlah_bayar' => $record->total_harga,
                            'kembalian' => 0,
                        ]);
                    })
                    ->successNotificationTitle('Piutang nota berhasil dilunasi'),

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
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSales::route('/'),
            'create' => Pages\CreateSale::route('/create'),
            'edit' => Pages\EditSale::route('/{record}/edit'),
        ];
    }
}