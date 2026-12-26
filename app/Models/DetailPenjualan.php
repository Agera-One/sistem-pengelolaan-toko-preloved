<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DetailPenjualan extends Model
{
    protected $table = 'detail_penjualan';

    public $timestamps = false;

    protected $guarded = [];

    public function pakaian(): BelongsTo
    {
        return $this->belongsTo(Pakaian::class, 'pakaian_id');
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function detailRetur(): HasOne
    {
        return $this->hasOne(DetailRetur::class, 'detail_penjualan_id');
    }
}
