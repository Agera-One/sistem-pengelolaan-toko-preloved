<?php

namespace App\Http\Controllers;

use App\Services\Laporan\LaporanArusKasService;
use App\Services\Laporan\LaporanLabaRugiService;
use App\Services\Laporan\LaporanNotaService;
use App\Services\Laporan\LaporanPihakService;
use App\Services\Laporan\LaporanStokService;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function __construct(
        protected LaporanNotaService $laporanService,
        protected LaporanArusKasService $phase2B,
        protected LaporanLabaRugiService $labaRugi,
        protected LaporanPihakService $laporanPihak,
        protected LaporanStokService $laporanStok,
    ) {}

    public function index()
    {
        return view('pages.laporan.index');
    }

    public function penjualan(Request $request)
    {
        return view('pages.laporan.penjualan', $this->laporanService->penjualan($request->query()));
    }

    public function pembelian(Request $request)
    {
        return view('pages.laporan.pembelian', $this->laporanService->pembelian($request->query()));
    }

    public function bukuHarian(Request $request)
    {
        return view('pages.laporan.buku-harian', $this->phase2B->bukuHarian($request->query()));
    }

    public function semuaTransaksi(Request $request)
    {
        return view('pages.laporan.semua-transaksi', $this->phase2B->semuaTransaksi($request->query()));
    }

    public function labaRugi(Request $request)
    {
        return view('pages.laporan.laba-rugi', $this->labaRugi->labaRugi($request->query()));
    }

    public function semuaPihak(Request $request)
    {
        return view('pages.laporan.semua-pihak', $this->laporanPihak->semuaPihak($request->query()));
    }

    public function supplier(Request $request)
    {
        return view('pages.laporan.supplier', $this->laporanPihak->supplier($request->query()));
    }

    public function pelanggan(Request $request)
    {
        return view('pages.laporan.pelanggan', $this->laporanPihak->pelanggan($request->query()));
    }

    public function stokPakaian(Request $request)
    {
        return view('pages.laporan.stok-pakaian', $this->laporanStok->stokPakaian($request->query()));
    }
}
