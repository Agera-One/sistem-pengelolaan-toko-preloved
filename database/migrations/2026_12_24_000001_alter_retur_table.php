<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retur', function (Blueprint $table) {
            $table->string('metode_refund')->nullable()->change();
            $table->unique('penjualan_id', 'retur_penjualan_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('retur', function (Blueprint $table) {
            $table->string('metode_refund')->nullable(false)->change();
            $table->dropUnique('retur_penjualan_id_unique');
        });
    }
};
