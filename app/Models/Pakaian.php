<?php

namespace App\Models;

use App\Enums\KategoriPakaian;
use App\Enums\PakaianStatus;
use App\Traits\Filterable;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pakaian extends Model
{
    use Filterable, Searchable;

    protected array $searchable = ['kode', 'nama'];

    protected array $filterable = ['kategori', 'status'];

    protected $table = 'pakaian';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => PakaianStatus::class,
            'kategori' => KategoriPakaian::class,
        ];
    }

    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('status', PakaianStatus::TERSEDIA->value);
    }

    public function scopeTerjual(Builder $query): Builder
    {
        return $query->where('status', PakaianStatus::TERJUAL->value);
    }

    public function detailPenjualan(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'pakaian_id');
    }

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class, 'pembelian_id');
    }

    public function penjualan(): BelongsToMany
    {
        return $this->belongsToMany(Penjualan::class, 'detail_penjualan', 'pakaian_id', 'penjualan_id')
            ->withPivot('harga_jual');
    }
}
