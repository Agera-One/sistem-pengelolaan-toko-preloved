<?php

namespace App\Models;

use App\Enums\PembelianStatus;
use App\Traits\Filterable;
use App\Traits\HasDateRange;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pembelian extends Model
{
    use Filterable, HasDateRange, Searchable;

    protected array $searchable = ['kode'];

    protected array $searchableRelations = ['supplier' => 'nama'];

    protected array $filterable = ['status'];

    protected $table = 'pembelian';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'status' => PembelianStatus::class,
        ];
    }

    public function scopeBelumBayar(Builder $query): Builder
    {
        return $query->where('status', PembelianStatus::BELUM_BAYAR->value);
    }

    public function scopeSudahBayar(Builder $query): Builder
    {
        return $query->where('status', PembelianStatus::SUDAH_BAYAR->value);
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(PembayaranPembelian::class, 'pembelian_id');
    }

    public function pakaian(): HasMany
    {
        return $this->hasMany(Pakaian::class, 'pembelian_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
