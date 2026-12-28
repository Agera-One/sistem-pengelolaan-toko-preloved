<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pembelian\StoreRequest;
use App\Http\Requests\Pembelian\UpdateRequest;
use App\Models\Pembelian;
use App\Services\PembelianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PembelianController extends Controller
{
    public function __construct(protected PembelianService $pembelianService) {}

    public function index(Request $request)
    {
        return view('pages.pembelian.index', $this->pembelianService->index($request->query()));
    }

    public function show(Pembelian $pembelian)
    {
        return view('pages.pembelian.detail', $this->pembelianService->show($pembelian));
    }

    public function create()
    {
        return view('pages.pembelian.create', $this->pembelianService->create());
    }

    public function store(StoreRequest $request)
    {
        $this->pembelianService->store($request->validated(), auth()->id());

        return redirect()->route('pembelian.index')->with('success', 'Data pembelian berhasil di tambahkan');
    }

    public function edit(Pembelian $pembelian)
    {
        try {
            return view('pages.pembelian.edit', $this->pembelianService->edit($pembelian));
        } catch (ValidationException $e) {
            return $this->redirectWithErrors($e);
        }
    }

    public function update(UpdateRequest $request, Pembelian $pembelian)
    {
        try {
            $this->pembelianService->update($pembelian, $request->validated());

            return redirect()->route('pembelian.index')->with('success', 'Data pembelian berhasil di perbarui');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors($e);
        }
    }

    public function destroy(Pembelian $pembelian)
    {
        try {
            $this->pembelianService->destroy($pembelian);

            return redirect()->route('pembelian.index');
        } catch (ValidationException $e) {
            return $this->redirectWithErrors($e);
        }
    }

    private function redirectWithErrors(ValidationException $e): RedirectResponse
    {
        return redirect()->route('pembelian.index')
            ->withErrors($e->errors())
            ->with('error', collect($e->errors())->flatten()->first());
    }
}
