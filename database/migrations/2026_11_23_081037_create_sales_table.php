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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('kode_invoice')->unique();
            $table->foreignId('pelanggan_id')->nullable()->constrained('pelanggans')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('tanggal_jual');
            $table->enum('tipe_harga', ['RETAIL', 'WHOLESALE'])->default('RETAIL');
            $table->enum('metode_pembayaran', ['CASH', 'TRANSFER', 'QRIS', 'TEMPO'])->default('CASH');
            $table->enum('status_pembayaran', ['PAID', 'UNPAID', 'PARTIAL'])->default('PAID');
            $table->enum('status', ['DRAFT', 'COMPLETED', 'CANCELLED'])->default('COMPLETED');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('diskon', 15, 2)->default(0);
            $table->decimal('total_harga', 15, 2)->default(0);
            $table->decimal('jumlah_bayar', 15, 2)->default(0);
            $table->decimal('kembalian', 15, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->boolean('is_stock_deducted')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
