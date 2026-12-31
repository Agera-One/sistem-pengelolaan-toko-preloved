<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenjualanRequest;
use App\Models\Penjualan;
use App\Services\PenjualanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenjualanController extends Controller
{
    public function __construct(protected PenjualanService $penjualanService) {}

    public function index(Request $request): View
    {
        return view('pages.penjualan.index', $this->penjualanService->index($request->query()));
    }

    public function show(Penjualan $penjualan): View
    {
        return view('pages.penjualan.detail', $this->penjualanService->show($penjualan));
    }

    public function create(): View
    {
        return view('pages.penjualan.create', $this->penjualanService->create());
    }

    public function store(PenjualanRequest $request): RedirectResponse
    {
        $this->penjualanService->store($request->validated(), auth()->id());

        return redirect()->route('penjualan.index')->with('success', __('messages.flash.penjualan.ditambahkan'));
    }

    public function edit(Penjualan $penjualan): View
    {
        return view('pages.penjualan.edit', $this->penjualanService->edit($penjualan));
    }

    public function update(PenjualanRequest $request, Penjualan $penjualan): RedirectResponse
    {
        $this->penjualanService->update($penjualan, $request->validated());

        return redirect()->route('penjualan.index')->with('success', __('messages.flash.penjualan.diperbarui'));
    }

    public function destroy(Penjualan $penjualan): RedirectResponse
    {
        try {
            $this->penjualanService->destroy($penjualan);

            return redirect()->route('penjualan.index')->with('success', __('messages.flash.penjualan.dihapus'));
        } catch (ValidationException $e) {
            return redirect()->route('penjualan.index')->withErrors($e->errors());
        }
    }
}
