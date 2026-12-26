<?php

namespace App\Http\Controllers;

use App\Http\Requests\PelangganRequest;
use App\Models\Pelanggan;
use App\Services\PelangganService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PelangganController extends Controller
{
    public function __construct(protected PelangganService $pelangganService) {}

    public function index(Request $request)
    {
        return view('pages.pelanggan', $this->pelangganService->index($request->query()));
    }

    public function store(PelangganRequest $request)
    {
        $this->pelangganService->store($request->validated());

        return redirect()->route('pelanggan.index')->with('success', 'Data pelanggan berhasil di tambahkan');
    }

    public function update(PelangganRequest $request, Pelanggan $pelanggan)
    {
        $pelanggan->update($request->validated());

        return redirect()->route('pelanggan.index')->with('success', 'Data pelanggan berhasil di perbarui');
    }

    public function destroy(Pelanggan $pelanggan)
    {
        if ($pelanggan->penjualan()->exists()) {
            throw ValidationException::withMessages([
                'pelanggan' => 'Pelanggan tidak dapat dihapus karena memiliki riwayat penjualan.',
            ]);
        }

        $pelanggan->delete();

        return redirect()->route('pelanggan.index')->with('success', 'Data pelanggan berhasil di hapus');
    }
}
