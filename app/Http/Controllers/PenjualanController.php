<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenjualanRequest;
use App\Models\Penjualan;
use App\Services\PenjualanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PenjualanController extends Controller
{
    public function __construct(protected PenjualanService $penjualanService) {}

    public function index(Request $request)
    {
        return view('pages.penjualan.index', $this->penjualanService->index($request->query()));
    }

    public function show(Penjualan $penjualan)
    {
        return view('pages.penjualan.detail', $this->penjualanService->show($penjualan));
    }

    public function create()
    {
        return view('pages.penjualan.create', $this->penjualanService->create());
    }

    public function store(PenjualanRequest $request)
    {
        try {
            $this->penjualanService->store($request->validated(), auth()->id());

            return redirect()->route('penjualan.index')->with('success', 'Data penjualan berhasil di tambahkan');
        } catch (ValidationException $e) {
            return redirect()->route('penjualan.create')
                ->withErrors($e->errors())
                ->withInput();
        }
    }

    public function edit(Penjualan $penjualan)
    {
        try {
            return view('pages.penjualan.edit', $this->penjualanService->edit($penjualan));
        } catch (ValidationException $e) {
            return $this->redirectWithErrors($e);
        }
    }

    public function update(PenjualanRequest $request, Penjualan $penjualan)
    {
        try {
            $this->penjualanService->update($penjualan, $request->validated());

            return redirect()->route('penjualan.index')->with('success', 'Data penjualan berhasil di perbarui');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors($e);
        }
    }

    public function destroy(Penjualan $penjualan)
    {
        try {
            $this->penjualanService->destroy($penjualan);

            return redirect()->route('penjualan.index')->with('success', 'Data penjualan berhasil di hapus');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors($e);
        }
    }

    private function redirectWithErrors(ValidationException $e): RedirectResponse
    {
        return redirect()->route('penjualan.index')
            ->withErrors($e->errors())
            ->with('error', collect($e->errors())->flatten()->first());
    }
}
