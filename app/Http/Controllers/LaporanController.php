<?php

namespace App\Http\Controllers;

use App\Services\LaporanService;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function __construct(
        protected LaporanService $laporanService,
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
}
