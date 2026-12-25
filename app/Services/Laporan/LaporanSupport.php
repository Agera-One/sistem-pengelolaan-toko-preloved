<?php

namespace App\Services\Laporan;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class LaporanSupport
{
    public function rentangDefault(bool $today = false): array
    {
        $start = $today ? now()->toDateString() : now()->startOfMonth()->toDateString();
        $end = $today ? $start : now()->endOfMonth()->toDateString();

        return [
            'tanggal_mulai' => $start,
            'tanggal_selesai' => $end,
        ];
    }

    public function resolveFilter(array $query, bool $today = false, array $extra = []): array
    {
        $default = $this->rentangDefault($today);

        return array_merge([
            'q' => $query['q'] ?? null,
            'mulai' => $query['tanggal_mulai'] ?? $default['tanggal_mulai'],
            'selesai' => $query['tanggal_selesai'] ?? $default['tanggal_selesai'],
        ], $extra);
    }

    public function kpi(string $label, int $value): array
    {
        return ['label' => $label, 'value' => $value, 'active' => $value > 0];
    }

    public function paginateCollection(Collection $items, int $perPage = 10, string $pageName = 'page', ?array $query = null): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage($pageName);

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => $query ?? request()->query()]
        );
    }
}
