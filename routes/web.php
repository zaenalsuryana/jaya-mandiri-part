<?php

use App\Models\Sale;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/sales/{sale}/print', function (Sale $sale) {
    $sale->load(['pelanggan', 'user', 'items.varianProduk.produk']);

    return view('prints.sale-invoice', compact('sale'));
})->middleware('auth')->name('sales.print');