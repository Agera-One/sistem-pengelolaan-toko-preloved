<?php

namespace App\Services\Laporan;

use App\Enums\PembelianStatus;
use App\Enums\PenjualanStatus;
use App\Models\Pembelian;
use App\Models\Penjualan;
use Illuminate\Database\Eloquent\Builder;

class LaporanNotaService
{
    public function __construct(
        protected LaporanSupport $support,
    ) {}

    public function penjualan(array $query): array
    {
        return $this->laporan(
            $query,
            Penjualan::query(),
            'sudah_diterima',
            __('laporan.kpi.sudah_diterima'),
            ['pelanggan', 'pembayaran'],
            PenjualanStatus::cases(),
        );
    }

    public function pembelian(array $query): array
    {
        return $this->laporan(
            $query,
            Pembelian::query(),
            'sudah_dibayar',
            __('laporan.kpi.sudah_dibayar'),
            ['supplier', 'pembayaran'],
            PembelianStatus::cases(),
        );
    }

    private function laporan(
        array $query,
        Builder $baseQuery,
        string $kunciSudah,
        string $labelSudah,
        array $relations,
        array $statuses,
    ): array {
        $filter = $this->support->resolveFilter($query, false, ['status' => $query['status'] ?? null]);

        $baseQuery = $baseQuery
            ->search($filter['q'])
            ->filter(['status' => $filter['status']])
            ->dateBetween($filter['mulai'], $filter['selesai']);

        $total = (int) (clone $baseQuery)->sum('total');
        $sudah = (int) (clone $baseQuery)->whereHas('pembayaran')->sum('total');
        $belum = (int) (clone $baseQuery)->whereDoesntHave('pembayaran')->sum('total');

        return [
            'filter' => $filter,
            'transactions' => (clone $baseQuery)
                ->with($relations)
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            'kpi' => [
                'total' => $this->support->kpi(__('laporan.kpi.total'), $total),
                $kunciSudah => $this->support->kpi($labelSudah, $sudah),
                'belum_dibayar' => $this->support->kpi(__('laporan.kpi.belum_dibayar'), $belum),
            ],
            'kpiDrillDown' => $this->drilldown(clone $baseQuery, $query['kpi'] ?? null, $relations),
            'statuses' => $statuses,
        ];
    }

    private function drilldown(Builder $baseQuery, ?string $kpi, array $relations): ?array
    {
        if ($kpi === null) {
            return null;
        }

        if ($kpi === 'sudah_diterima' || $kpi === 'sudah_dibayar') {
            $baseQuery->whereHas('pembayaran');
        } elseif ($kpi === 'belum_dibayar') {
            $baseQuery->whereDoesntHave('pembayaran');
        }

        return [
            'kpi' => $kpi,
            'transaksi' => $baseQuery
                ->with($relations)
                ->latest('id')
                ->paginate(10, ['*'], 'kpi_page')
                ->withQueryString(),
        ];
    }
}
