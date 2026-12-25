<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks dukungan filter laporan (tanggal / status / join)
 * pada tabel transaksi dan inventori.
 *
 * Semua nama indeks eksplisit dan konsisten agar aman
 * digunakan baik di SQLite (tes) maupun MySQL (produksi).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Pembelian: filter tanggal, status, join supplier
        Schema::table('pembelian', function (Blueprint $table) {
            if (! Schema::hasIndex('pembelian', 'idx_pembelian_tanggal')) {
                $table->index('tanggal', 'idx_pembelian_tanggal');
            }
            if (! Schema::hasIndex('pembelian', 'idx_pembelian_status')) {
                $table->index('status', 'idx_pembelian_status');
            }
            if (! Schema::hasIndex('pembelian', 'idx_pembelian_supplier_id')) {
                $table->index('supplier_id', 'idx_pembelian_supplier_id');
            }
            if (! Schema::hasIndex('pembelian', 'idx_pembelian_tanggal_status')) {
                $table->index(['tanggal', 'status'], 'idx_pembelian_tanggal_status');
            }
        });

        // Penjualan: filter tanggal, status, join pelanggan
        Schema::table('penjualan', function (Blueprint $table) {
            if (! Schema::hasIndex('penjualan', 'idx_penjualan_tanggal')) {
                $table->index('tanggal', 'idx_penjualan_tanggal');
            }
            if (! Schema::hasIndex('penjualan', 'idx_penjualan_status')) {
                $table->index('status', 'idx_penjualan_status');
            }
            if (! Schema::hasIndex('penjualan', 'idx_penjualan_pelanggan_id')) {
                $table->index('pelanggan_id', 'idx_penjualan_pelanggan_id');
            }
            if (! Schema::hasIndex('penjualan', 'idx_penjualan_tanggal_status')) {
                $table->index(['tanggal', 'status'], 'idx_penjualan_tanggal_status');
            }
        });

        // Detail penjualan: join penjualan & pakaian (pergerian stok terjual)
        Schema::table('detail_penjualan', function (Blueprint $table) {
            if (! Schema::hasIndex('detail_penjualan', 'idx_detail_penjualan_penjualan_id')) {
                $table->index('penjualan_id', 'idx_detail_penjualan_penjualan_id');
            }
            if (! Schema::hasIndex('detail_penjualan', 'idx_detail_penjualan_pakaian_id')) {
                $table->index('pakaian_id', 'idx_detail_penjualan_pakaian_id');
            }
        });

        // Detail retur: join retur & detail_penjualan (pergerian stok diretur)
        Schema::table('detail_retur', function (Blueprint $table) {
            if (! Schema::hasIndex('detail_retur', 'idx_detail_retur_retur_id')) {
                $table->index('retur_id', 'idx_detail_retur_retur_id');
            }
            if (! Schema::hasIndex('detail_retur', 'idx_detail_retur_detail_penjualan_id')) {
                $table->index('detail_penjualan_id', 'idx_detail_retur_detail_penjualan_id');
            }
        });

        // Pembayaran pembelian: filter tanggal, join pembelian
        Schema::table('pembayaran_pembelian', function (Blueprint $table) {
            if (! Schema::hasIndex('pembayaran_pembelian', 'idx_pembayaran_pembelian_tanggal')) {
                $table->index('tanggal', 'idx_pembayaran_pembelian_tanggal');
            }
            if (! Schema::hasIndex('pembayaran_pembelian', 'idx_pembayaran_pembelian_pembelian_id')) {
                $table->index('pembelian_id', 'idx_pembayaran_pembelian_pembelian_id');
            }
        });

        // Pembayaran penjualan: filter tanggal, join penjualan
        Schema::table('pembayaran_penjualan', function (Blueprint $table) {
            if (! Schema::hasIndex('pembayaran_penjualan', 'idx_pembayaran_penjualan_tanggal')) {
                $table->index('tanggal', 'idx_pembayaran_penjualan_tanggal');
            }
            if (! Schema::hasIndex('pembayaran_penjualan', 'idx_pembayaran_penjualan_penjualan_id')) {
                $table->index('penjualan_id', 'idx_pembayaran_penjualan_penjualan_id');
            }
        });

        // Retur: filter tanggal, join penjualan
        Schema::table('retur', function (Blueprint $table) {
            if (! Schema::hasIndex('retur', 'idx_retur_tanggal')) {
                $table->index('tanggal', 'idx_retur_tanggal');
            }
            if (! Schema::hasIndex('retur', 'idx_retur_penjualan_id')) {
                $table->index('penjualan_id', 'idx_retur_penjualan_id');
            }
        });

        // Pakaian: filter status, join pembelian (snapshot stok)
        Schema::table('pakaian', function (Blueprint $table) {
            if (! Schema::hasIndex('pakaian', 'idx_pakaian_status')) {
                $table->index('status', 'idx_pakaian_status');
            }
            if (! Schema::hasIndex('pakaian', 'idx_pakaian_pembelian_id')) {
                $table->index('pembelian_id', 'idx_pakaian_pembelian_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pembelian', function (Blueprint $table) {
            foreach (['idx_pembelian_tanggal', 'idx_pembelian_status', 'idx_pembelian_supplier_id', 'idx_pembelian_tanggal_status'] as $index) {
                if (Schema::hasIndex('pembelian', $index)) {
                    $table->dropIndex($index);
                }
            }
        });

        Schema::table('penjualan', function (Blueprint $table) {
            foreach (['idx_penjualan_tanggal', 'idx_penjualan_status', 'idx_penjualan_pelanggan_id', 'idx_penjualan_tanggal_status'] as $index) {
                if (Schema::hasIndex('penjualan', $index)) {
                    $table->dropIndex($index);
                }
            }
        });

        Schema::table('detail_penjualan', function (Blueprint $table) {
            foreach (['idx_detail_penjualan_penjualan_id', 'idx_detail_penjualan_pakaian_id'] as $index) {
                if (Schema::hasIndex('detail_penjualan', $index)) {
                    $table->dropIndex($index);
                }
            }
        });

        Schema::table('detail_retur', function (Blueprint $table) {
            foreach (['idx_detail_retur_retur_id', 'idx_detail_retur_detail_penjualan_id'] as $index) {
                if (Schema::hasIndex('detail_retur', $index)) {
                    $table->dropIndex($index);
                }
            }
        });

        Schema::table('pembayaran_pembelian', function (Blueprint $table) {
            foreach (['idx_pembayaran_pembelian_tanggal', 'idx_pembayaran_pembelian_pembelian_id'] as $index) {
                if (Schema::hasIndex('pembayaran_pembelian', $index)) {
                    $table->dropIndex($index);
                }
            }
        });

        Schema::table('pembayaran_penjualan', function (Blueprint $table) {
            foreach (['idx_pembayaran_penjualan_tanggal', 'idx_pembayaran_penjualan_penjualan_id'] as $index) {
                if (Schema::hasIndex('pembayaran_penjualan', $index)) {
                    $table->dropIndex($index);
                }
            }
        });

        Schema::table('retur', function (Blueprint $table) {
            foreach (['idx_retur_tanggal', 'idx_retur_penjualan_id'] as $index) {
                if (Schema::hasIndex('retur', $index)) {
                    $table->dropIndex($index);
                }
            }
        });

        Schema::table('pakaian', function (Blueprint $table) {
            foreach (['idx_pakaian_status', 'idx_pakaian_pembelian_id'] as $index) {
                if (Schema::hasIndex('pakaian', $index)) {
                    $table->dropIndex($index);
                }
            }
        });
    }
};
