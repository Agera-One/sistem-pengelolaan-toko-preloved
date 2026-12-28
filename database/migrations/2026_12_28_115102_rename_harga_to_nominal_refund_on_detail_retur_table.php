<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_retur', function (Blueprint $table) {
            $table->renameColumn('harga', 'nominal_refund');
        });
    }

    public function down(): void
    {
        Schema::table('detail_retur', function (Blueprint $table) {
            $table->renameColumn('nominal_refund', 'harga');
        });
    }
};
