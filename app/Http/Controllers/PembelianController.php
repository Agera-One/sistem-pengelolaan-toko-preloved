<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pembelian\StoreRequest;
use App\Http\Requests\Pembelian\UpdateRequest;
use App\Models\Pembelian;
use App\Services\PembelianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembelianController extends Controller
{
    public function __construct(protected PembelianService $pembelianService) {}

    public function index(Request $request): View
    {
        return view('pages.pembelian.index', $this->pembelianService->index($request->query()));
    }

    public function show(Pembelian $pembelian): View
    {
        return view('pages.pembelian.detail', $this->pembelianService->show($pembelian));
    }

    public function create(): View
    {
        return view('pages.pembelian.create', $this->pembelianService->create());
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $this->pembelianService->store($request->validated(), auth()->id());

        return redirect()->route('pembelian.index')->with('success', __('messages.flash.pembelian.ditambahkan'));
    }

    public function edit(Pembelian $pembelian): View
    {
        return view('pages.pembelian.edit', $this->pembelianService->edit($pembelian));
    }

    public function update(UpdateRequest $request, Pembelian $pembelian): RedirectResponse
    {
        $this->pembelianService->update($pembelian, $request->validated());

        return redirect()->route('pembelian.index')->with('success', __('messages.flash.pembelian.diperbarui'));
    }

    public function destroy(Pembelian $pembelian): RedirectResponse
    {
        if (! $this->pembelianService->destroy($pembelian)) {
            return redirect()->route('pembelian.index')->with('error', __('messages.layanan.pembelian.tidak_bisa_dihapus'));
        }

        return redirect()->route('pembelian.index');
    }
}
