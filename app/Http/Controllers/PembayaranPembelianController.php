<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembayaranPembelianRequest;
use App\Models\PembayaranPembelian;
use App\Services\PembayaranPembelianService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembayaranPembelianController extends Controller
{
    public function __construct(protected PembayaranPembelianService $pembayaranPembelianService) {}

    public function index(Request $request): View
    {
        return view('pages.pembayaran-pembelian', $this->pembayaranPembelianService->index($request->query()));
    }

    public function store(PembayaranPembelianRequest $request): JsonResponse
    {
        $this->pembayaranPembelianService->store($request->validated());

        return response()->json(['ok' => true]);
    }

    public function update(PembayaranPembelianRequest $request, PembayaranPembelian $pembayaranPembelian): JsonResponse
    {
        $this->pembayaranPembelianService->update($request->validated(), $pembayaranPembelian);

        return response()->json(['ok' => true]);
    }

    public function destroy(PembayaranPembelian $pembayaranPembelian): RedirectResponse
    {
        $this->pembayaranPembelianService->destroy($pembayaranPembelian);

        return redirect()->route('pembayaran-pembelian.index');
    }
}
