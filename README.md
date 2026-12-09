# Jaya Mandiri Part - Inventory & POS System

Sistem Informasi Manajemen Inventaris dan Point of Sale (POS) untuk **Jaya Mandiri Part** yang dibangun menggunakan **Laravel 11** dan **Filament Admin v3**.

## Fitur Utama
- **Manajemen Produk & Varian (SKU):** Pengelolaan kategori, merek, produk, dan varian SKU beserta harga beli (modal), harga jual eceran (*retail*), dan harga jual grosir (*wholesale*).
- **Point of Sale (POS) & Harga Bertingkat Otomatis:** Pembuatan nomor faktur otomatis (`INV-YYMMDD-XXXX`), penyesuaian kategori harga otomatis ke **Grosir** saat memilih pelanggan bertipe **Bengkel**, diskon per item maupun diskon nota, serta dukungan pembayaran **Tunai (Cash)**, **Transfer Bank**, **QRIS**, dan **Tempo**.
- **Otomatisasi Stok & Purchase Order (PO):** Validasi stok sebelum transaksi selesai (`COMPLETED`), pemotongan stok otomatis saat penjualan selesai, pengembalian stok otomatis saat transaksi dibatalkan (`CANCELLED`), serta pencatatan pembelian dari pemasok (*Purchase Order*) untuk penambahan stok masuk.
- **Hak Akses (RBAC) & Jejak Audit Kasir:** Pemisahan peran **Owner** dan **Kasir**, pencatatan otomatis nama kasir (`user_id`) pada setiap transaksi, filter riwayat transaksi berdasarkan kasir, serta fitur pelunasan piutang bengkel.
- **Cetak Struk Thermal 58mm:** Tampilan cetak nota transaksi yang dioptimalkan untuk printer thermal lebar **58mm (EP5809AI)** lengkap dengan rincian item, total pembayaran, dan nama kasir.

## Teknologi yang Digunakan
- **Backend:** PHP & Laravel 11
- **Admin & POS Panel:** Filament Admin v3 (TALL Stack)
- **Database:** SQLite / MySQL (Eloquent ORM)

## Instalasi Lokal
```bash
git clone [https://github.com/zaenalsuryana/jaya-mandiri-part.git](https://github.com/zaenalsuryana/jaya-mandiri-part.git)
cd jaya-mandiri-part
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve