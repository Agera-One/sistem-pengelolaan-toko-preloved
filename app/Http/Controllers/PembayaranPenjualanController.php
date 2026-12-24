<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembayaranPenjualanRequest;
use App\Models\PembayaranPenjualan;
use App\Services\PembayaranPenjualanService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PembayaranPenjualanController extends Controller
{
    public function __construct(protected PembayaranPenjualanService $pembayaranPenjualanService) {}

    public function index(Request $request)
    {
        return view('pages.pembayaran-penjualan', $this->pembayaranPenjualanService->index($request->query()));
    }

    public function store(PembayaranPenjualanRequest $request)
    {
        $this->pembayaranPenjualanService->store($request->validated());

        return response()->json(['ok' => true]);
    }

    public function update(PembayaranPenjualanRequest $request, PembayaranPenjualan $pembayaranPenjualan)
    {
        $this->pembayaranPenjualanService->update($request->validated(), $pembayaranPenjualan);

        return response()->json(['ok' => true]);
    }

    public function destroy(PembayaranPenjualan $pembayaranPenjualan)
    {
        try {
            if ($pembayaranPenjualan->penjualan->retur()->exists()) {
                throw ValidationException::withMessages([
                    'pembayaran_penjualan' => 'Pembayaran tidak dapat dihapus karena penjualannya sudah memiliki retur.',
                ]);
            }

            $pembayaranPenjualan->delete();

            return redirect()->route('pembayaran-penjualan.index');
        } catch (ValidationException $e) {
            return redirect()->route('pembayaran-penjualan.index')->withErrors($e->errors());
        }
    }
}
