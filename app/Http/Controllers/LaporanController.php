<?php

namespace App\Http\Controllers;

use App\Services\Laporan\LaporanArusKasService;
use App\Services\Laporan\LaporanLabaRugiService;
use App\Services\Laporan\LaporanNotaService;
use App\Services\Laporan\LaporanPihakService;
use App\Services\Laporan\LaporanStokService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(
        protected LaporanNotaService $laporanNotaService,
        protected LaporanArusKasService $laporanArusKasService,
        protected LaporanLabaRugiService $laporanLabaRugiService,
        protected LaporanPihakService $laporanPihakService,
        protected LaporanStokService $laporanStokService,
    ) {}

    public function index(): View
    {
        return view('pages.laporan.index');
    }

    public function penjualan(Request $request): View
    {
        return view('pages.laporan.penjualan', $this->laporanNotaService->penjualan($request->query()));
    }

    public function pembelian(Request $request): View
    {
        return view('pages.laporan.pembelian', $this->laporanNotaService->pembelian($request->query()));
    }

    public function bukuHarian(Request $request): View
    {
        return view('pages.laporan.buku-harian', $this->laporanArusKasService->bukuHarian($request->query()));
    }

    public function semuaTransaksi(Request $request): View
    {
        return view('pages.laporan.semua-transaksi', $this->laporanArusKasService->semuaTransaksi($request->query()));
    }

    public function labaRugi(Request $request): View
    {
        return view('pages.laporan.laba-rugi', $this->laporanLabaRugiService->labaRugi($request->query()));
    }

    public function semuaPihak(Request $request): View
    {
        return view('pages.laporan.semua-pihak', $this->laporanPihakService->semuaPihak($request->query()));
    }

    public function supplier(Request $request): View
    {
        return view('pages.laporan.supplier', $this->laporanPihakService->supplier($request->query()));
    }

    public function pelanggan(Request $request): View
    {
        return view('pages.laporan.pelanggan', $this->laporanPihakService->pelanggan($request->query()));
    }

    public function stokPakaian(Request $request): View
    {
        return view('pages.laporan.stok-pakaian', $this->laporanStokService->stokPakaian($request->query()));
    }
}
