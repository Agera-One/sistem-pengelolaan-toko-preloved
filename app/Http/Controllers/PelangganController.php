<?php

namespace App\Http\Controllers;

use App\Http\Requests\PelangganRequest;
use App\Models\Pelanggan;
use App\Services\PelangganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PelangganController extends Controller
{
    public function __construct(protected PelangganService $pelangganService) {}

    public function index(Request $request): View
    {
        return view('pages.pelanggan', $this->pelangganService->index($request->query()));
    }

    public function store(PelangganRequest $request): RedirectResponse
    {
        $this->pelangganService->store($request->validated());

        return redirect()->route('pelanggan.index')->with('success', __('messages.flash.pelanggan.ditambahkan'));
    }

    public function update(PelangganRequest $request, Pelanggan $pelanggan): RedirectResponse
    {
        $this->pelangganService->update($pelanggan, $request->validated());

        return redirect()->route('pelanggan.index')->with('success', __('messages.flash.pelanggan.diperbarui'));
    }

    public function destroy(Pelanggan $pelanggan): RedirectResponse
    {
        $this->pelangganService->destroy($pelanggan);

        return redirect()->route('pelanggan.index')->with('success', __('messages.flash.pelanggan.dihapus'));
    }
}
