<?php

namespace App\Services;

use App\Models\Pakaian;
use App\Models\Pelanggan;
use App\Models\PembayaranPembelian;
use App\Models\PembayaranPenjualan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Retur;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;

class CodeGeneratorService
{
    private const PREFIX_PAKAIAN = 'PAK';

    private const PREFIX_SUPPLIER = 'SPL';

    private const PREFIX_PELANGGAN = 'PLG';

    private const PREFIX_PEMBELIAN = 'BEL';

    private const PREFIX_PEMBAYARAN_PEMBELIAN = 'KLR';

    private const PREFIX_PENJUALAN = 'JUA';

    private const PREFIX_PEMBAYARAN_PENJUALAN = 'MSK';

    private const PREFIX_RETUR = 'RTR';

    public function generate(Model|string $model, string $column, string $prefix): string
    {
        return $this->generateBatch($model, $column, $prefix, 1)[0];
    }

    public function generateBatch(Model|string $model, string $column, string $prefix, int $count): array
    {
        if ($count < 1) {
            return [];
        }

        $period = now()->format('Ym');
        $query = $model instanceof Model ? $model->newQuery() : $model::query();

        $last = $query
            ->where($column, 'like', "{$prefix}-{$period}-%")
            ->latest($column)
            ->lockForUpdate()
            ->value($column);

        $start = $last ? ((int) substr($last, -4)) + 1 : 1;

        return array_map(
            fn (int $number) => sprintf('%s-%s-%04d', $prefix, $period, $number),
            range($start, $start + $count - 1)
        );
    }

    public function pakaian(int $count): array
    {
        return $this->generateBatch(Pakaian::class, 'kode', self::PREFIX_PAKAIAN, $count);
    }

    public function supplier(): string
    {
        return $this->generate(Supplier::class, 'kode', self::PREFIX_SUPPLIER);
    }

    public function pelanggan(): string
    {
        return $this->generate(Pelanggan::class, 'kode', self::PREFIX_PELANGGAN);
    }

    public function pembelian(): string
    {
        return $this->generate(Pembelian::class, 'kode', self::PREFIX_PEMBELIAN);
    }

    public function pembayaranPembelian(): string
    {
        return $this->generate(PembayaranPembelian::class, 'kode', self::PREFIX_PEMBAYARAN_PEMBELIAN);
    }

    public function penjualan(): string
    {
        return $this->generate(Penjualan::class, 'kode', self::PREFIX_PENJUALAN);
    }

    public function pembayaranPenjualan(): string
    {
        return $this->generate(PembayaranPenjualan::class, 'kode', self::PREFIX_PEMBAYARAN_PENJUALAN);
    }

    public function retur(): string
    {
        return $this->generate(Retur::class, 'kode', self::PREFIX_RETUR);
    }
}
