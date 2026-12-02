<?php

namespace App\Filament\Widgets;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\VarianProduk;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $isOwner = auth()->user()?->isOwner() ?? false;

        $omzetHariIni = Sale::where('status', 'COMPLETED')
            ->whereDate('tanggal_jual', today())
            ->sum('total_harga');

        $piutangTempo = Sale::where('status', 'COMPLETED')
            ->whereIn('status_pembayaran', ['UNPAID', 'PARTIAL'])
            ->sum('total_harga');

        $stokMenipis = VarianProduk::where('stok', '<=', 5)->count();

        $stats = [
            Stat::make('Omzet Hari Ini', 'Rp ' . number_format($omzetHariIni, 0, ',', '.'))
                ->description('Transaksi selesai hari ini')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
        ];

        if ($isOwner) {
            $labaKotorHariIni = SaleItem::whereHas('sale', function ($query) {
                $query->where('status', 'COMPLETED')
                    ->whereDate('tanggal_jual', today());
            })
                ->sum(DB::raw('(harga_jual - harga_modal_saat_jual) * jumlah'));

            $stats[] = Stat::make('Estimasi Laba Hari Ini', 'Rp ' . number_format($labaKotorHariIni, 0, ',', '.'))
                ->description('Selisih harga jual & modal')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('info');
        }

        $stats[] = Stat::make('Piutang Bengkel (Tempo)', 'Rp ' . number_format($piutangTempo, 0, ',', '.'))
            ->description('Nota belum lunas / DP')
            ->descriptionIcon('heroicon-m-clock')
            ->color($piutangTempo > 0 ? 'warning' : 'gray');

        $stats[] = Stat::make('Stok Menipis (≤ 5)', $stokMenipis . ' Varian')
            ->description('Perlu segera restock ke supplier')
            ->descriptionIcon('heroicon-m-exclamation-triangle')
            ->color($stokMenipis > 0 ? 'danger' : 'success');

        return $stats;
    }
}