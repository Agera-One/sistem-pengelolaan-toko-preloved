<?php

namespace App\Services;

use App\Enums\PembelianStatus;
use App\Enums\PenjualanStatus;
use App\Models\Pembelian;
use App\Models\Penjualan;
use Illuminate\Pagination\LengthAwarePaginator;

class LaporanService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator,
    ) {}

    public function rentangDefault(): array
    {
        return [
            'tanggal_mulai' => now()->startOfMonth()->toDateString(),
            'tanggal_selesai' => now()->endOfMonth()->toDateString(),
        ];
    }

    public function resolveFilter(array $query): array
    {
        return [
            'q' => $query['q'] ?? null,
            'status' => $query['status'] ?? null,
            'mulai' => $query['tanggal_mulai'] ?? $this->rentangDefault()['tanggal_mulai'],
            'selesai' => $query['tanggal_selesai'] ?? $this->rentangDefault()['tanggal_selesai'],
        ];
    }

    // === Laporan Penjualan ===
    public function penjualan(array $query): array
    {
        $filter = $this->resolveFilter($query);

        // Base query (all matching transactions)
        $baseQuery = $this->penjualanQuery($filter);

        // KPIs computed over FULL filtered set (not just current page)
        $total = (clone $baseQuery)->sum('total');
        $sudahDiterima = (clone $baseQuery)->whereHas('pembayaran')->sum('total');
        $belumDibayar = (clone $baseQuery)->whereDoesntHave('pembayaran')->sum('total');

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
                'total' => [
                    'label' => 'Total',
                    'value' => $total,
                    'active' => $total > 0,
                ],
                'sudah_diterima' => [
                    'label' => 'Sudah Diterima',
                    'value' => $sudahDiterima,
                    'active' => $sudahDiterima > 0,
                ],
                'belum_dibayar' => [
                    'label' => 'Belum Dibayar',
                    'value' => $belumDibayar,
                    'active' => $belumDibayar > 0,
                ],
            ],
            'kpiDrillDown' => $drilldown,
            'statuses' => PenjualanStatus::cases(),
        ];
    }

    // === Laporan Pembelian ===
    public function pembelian(array $query): array
    {
        $filter = $this->resolveFilter($query);

        $baseQuery = $this->pembelianQuery($filter);

        $total = (clone $baseQuery)->sum('total');
        $sudahDibayar = (clone $baseQuery)->whereHas('pembayaran')->sum('total');
        $belumDibayar = (clone $baseQuery)->whereDoesntHave('pembayaran')->sum('total');

        $transactions = $baseQuery->with(['supplier', 'pembayaran'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $drilldown = $this->drilldown($baseQuery, $query['kpi'] ?? null, ['supplier', 'pembayaran']);

        return [
            'filter' => $filter,
            'transactions' => $transactions,
            'kpi' => [
                'total' => [
                    'label' => 'Total',
                    'value' => $total,
                    'active' => $total > 0,
                ],
                'sudah_dibayar' => [
                    'label' => 'Sudah Dibayar',
                    'value' => $sudahDibayar,
                    'active' => $sudahDibayar > 0,
                ],
                'belum_dibayar' => [
                    'label' => 'Belum Dibayar',
                    'value' => $belumDibayar,
                    'active' => $belumDibayar > 0,
                ],
            ],
            'kpiDrillDown' => $drilldown,
            'statuses' => PembelianStatus::cases(),
        ];
    }

    private function drilldown($baseQuery, ?string $kpi, array $relations): ?array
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
                ->paginate(10, null, 'kpi_page')
                ->withQueryString(),
        ];
    }

    private function penjualanQuery(array $filter): \Illuminate\Database\Eloquent\Builder
    {
        return Penjualan::query()
            ->search($filter['q'])
            ->filter(['status' => $filter['status']])
            ->dateBetween($filter['mulai'], $filter['selesai']);
    }

    private function pembelianQuery(array $filter): \Illuminate\Database\Eloquent\Builder
    {
        $query = Pembelian::query()
            ->search($filter['q'])
            ->filter(['status' => $filter['status']])
            ->dateBetween($filter['mulai'], $filter['selesai']);

        return $query;
    }
}