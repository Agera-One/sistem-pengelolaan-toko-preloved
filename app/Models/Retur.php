<?php

namespace App\Models;

use App\Enums\MetodePembayaran;
use App\Traits\Filterable;
use App\Traits\HasDateRange;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Retur extends Model
{
    use Filterable, HasDateRange, Searchable;

    protected array $searchable = ['kode'];

    protected array $searchableRelations = ['penjualan' => 'kode'];

    protected array $filterable = ['metode_refund'];

    protected $table = 'retur';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'metode_refund' => MetodePembayaran::class,
        ];
    }

    public function detailRetur(): HasMany
    {
        return $this->hasMany(DetailRetur::class, 'retur_id');
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function hasResoldItems(): bool
    {
        $this->loadMissing('detailRetur.detailPenjualan.pakaian.detailPenjualan');

        return $this->detailRetur->contains(function (DetailRetur $detail) {
            $pakaian = $detail->detailPenjualan?->pakaian;

            return $pakaian?->detailPenjualan->contains(
                fn (DetailPenjualan $saleDetail) => $saleDetail->id !== $detail->detail_penjualan_id
                    && $saleDetail->id > $detail->detail_penjualan_id
            ) ?? false;
        });
    }
}
