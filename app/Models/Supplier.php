<?php

namespace App\Models;

use App\Traits\HasInisial;
use App\Traits\Searchable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use HasInisial, Searchable;

    protected array $searchable = ['kode', 'nama', 'nomor_telepon', 'kabupaten_kota'];

    protected $table = 'supplier';

    protected $guarded = [];

    public function pembelian(): HasMany
    {
        return $this->hasMany(Pembelian::class, 'supplier_id');
    }
}
