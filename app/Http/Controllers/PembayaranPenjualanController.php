<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembayaranPenjualanRequest;
use App\Models\PembayaranPenjualan;
use App\Services\PembayaranPenjualanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PembayaranPenjualanController extends Controller
{
    public function __construct(protected PembayaranPenjualanService $pembayaranPenjualanService) {}

    public function index(Request $request): View
    {
        return view('pages.pembayaran-penjualan', $this->pembayaranPenjualanService->index($request->query()));
    }

    public function store(PembayaranPenjualanRequest $request): JsonResponse
    {
        $this->pembayaranPenjualanService->store($request->validated());

        return response()->json(['ok' => true]);
    }

    public function update(PembayaranPenjualanRequest $request, PembayaranPenjualan $pembayaranPenjualan): JsonResponse
    {
        $this->pembayaranPenjualanService->update($request->validated(), $pembayaranPenjualan);

        return response()->json(['ok' => true]);
    }

    public function destroy(PembayaranPenjualan $pembayaranPenjualan): RedirectResponse
    {
        try {
            $this->pembayaranPenjualanService->destroy($pembayaranPenjualan);

            return redirect()->route('pembayaran-penjualan.index');
        } catch (ValidationException $e) {
            return redirect()->route('pembayaran-penjualan.index')->withErrors($e->errors());
        }
    }
}
