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

    // === Laporan Penjualan ===
    public function penjualan(array $query): array
    {
        $filter = $this->support->resolveFilter($query, false, ['status' => $query['status'] ?? null]);

        $baseQuery = $this->penjualanQuery($filter);

        // KPIs computed over FULL filtered set (not just current page)
        $total = (int) (clone $baseQuery)->sum('total');
        $sudahDiterima = (int) (clone $baseQuery)->whereHas('pembayaran')->sum('total');
        $belumDibayar = (int) (clone $baseQuery)->whereDoesntHave('pembayaran')->sum('total');

        // Table rows (paginated)
        $transactions = $baseQuery->with(['pelanggan', 'pembayaran'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Drill-down (paginated subset)
        $drilldown = $this->drilldown($baseQuery, $query['kpi'] ?? null, ['pelanggan', 'pembayaran']);

        return [
            'filter' => $filter,
            'transactions' => $transactions,
            'kpi' => [
                'total' => $this->support->kpi('Total', $total),
                'sudah_diterima' => $this->support->kpi('Sudah Diterima', $sudahDiterima),
                'belum_dibayar' => $this->support->kpi('Belum Dibayar', $belumDibayar),
            ],
            'kpiDrillDown' => $drilldown,
            'statuses' => PenjualanStatus::cases(),
        ];
    }

    // === Laporan Pembelian ===
    public function pembelian(array $query): array
    {
        $filter = $this->support->resolveFilter($query, false, ['status' => $query['status'] ?? null]);

        $baseQuery = $this->pembelianQuery($filter);

        $total = (int) (clone $baseQuery)->sum('total');
        $sudahDibayar = (int) (clone $baseQuery)->whereHas('pembayaran')->sum('total');
        $belumDibayar = (int) (clone $baseQuery)->whereDoesntHave('pembayaran')->sum('total');

        $transactions = $baseQuery->with(['supplier', 'pembayaran'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $drilldown = $this->drilldown($baseQuery, $query['kpi'] ?? null, ['supplier', 'pembayaran']);

        return [
            'filter' => $filter,
            'transactions' => $transactions,
            'kpi' => [
                'total' => $this->support->kpi('Total', $total),
                'sudah_dibayar' => $this->support->kpi('Sudah Dibayar', $sudahDibayar),
                'belum_dibayar' => $this->support->kpi('Belum Dibayar', $belumDibayar),
            ],
            'kpiDrillDown' => $drilldown,
            'statuses' => PembelianStatus::cases(),
        ];
    }

    private function drilldown(Builder $baseQuery, ?string $kpi, array $relations): ?array
    {
        if ($kpi === null) {
            return null;
        }

        $query = clone $baseQuery;
        if ($kpi === 'sudah_diterima' || $kpi === 'sudah_dibayar') {
            $query->whereHas('pembayaran');
        } elseif ($kpi === 'belum_dibayar') {
            $query->whereDoesntHave('pembayaran');
        }

        return [
            'kpi' => $kpi,
            'transaksi' => $query
                ->with($relations)
                ->latest('id')
                ->paginate(10, ['*'], 'kpi_page')
                ->withQueryString(),
        ];
    }

    private function penjualanQuery(array $filter): Builder
    {
        return Penjualan::query()
            ->search($filter['q'])
            ->filter(['status' => $filter['status']])
            ->dateBetween($filter['mulai'], $filter['selesai']);
    }

    private function pembelianQuery(array $filter): Builder
    {
        return Pembelian::query()
            ->search($filter['q'])
            ->filter(['status' => $filter['status']])
            ->dateBetween($filter['mulai'], $filter['selesai']);
    }
}
