<?php

namespace App\Http\Controllers;

use App\Services\LaporanPhase2BService;
use App\Services\LaporanService;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function __construct(
        protected LaporanService $laporanService,
        protected LaporanPhase2BService $phase2B,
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
        return view('pages.laporan.laba-rugi', $this->phase2B->labaRugi($request->query()));
    }
}
