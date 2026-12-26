<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_retur', function (Blueprint $table) {
            $table->unique('detail_penjualan_id', 'detail_retur_detail_penjualan_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('detail_retur', function (Blueprint $table) {
            $table->dropUnique('detail_retur_detail_penjualan_id_unique');
        });
    }
};
