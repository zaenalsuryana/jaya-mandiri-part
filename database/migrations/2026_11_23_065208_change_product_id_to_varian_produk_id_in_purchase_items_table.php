<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn('product_id');
            $table->foreignId('varian_produk_id')
                ->after('purchase_id')
                ->constrained('varian_produks')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropForeign(['varian_produk_id']);
            $table->dropColumn('varian_produk_id');
            $table->unsignedBigInteger('product_id')->nullable()->after('purchase_id');
        });
    }
};
