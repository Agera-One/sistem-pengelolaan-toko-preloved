<?php

namespace App\Http\Controllers;

use App\Http\Requests\Retur\StoreRequest;
use App\Http\Requests\Retur\UpdateRequest;
use App\Models\Retur;
use App\Services\ReturService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReturController extends Controller
{
    public function __construct(protected ReturService $returService) {}

    public function index(Request $request)
    {
        return view('pages.retur.index', $this->returService->index($request->query()));
    }

    public function show(Retur $retur)
    {
        return view('pages.retur.detail', $this->returService->show($retur));
    }

    public function create()
    {
        return view('pages.retur.create', $this->returService->create());
    }

    public function store(StoreRequest $request)
    {
        $this->returService->store($request->validated(), auth()->id());

        return redirect()->route('retur.index')->with('success', 'Data retur berhasil ditambahkan');
    }

    public function edit(Retur $retur)
    {
        try {
            return view('pages.retur.edit', $this->returService->edit($retur));
        } catch (ValidationException $e) {
            return redirect()->route('retur.index')->withErrors($e->errors());
        }
    }

    public function update(UpdateRequest $request, Retur $retur)
    {
        try {
            $this->returService->update($retur, $request->validated());

            return redirect()->route('retur.index')->with('success', 'Data retur berhasil diperbarui');
        } catch (ValidationException $e) {
            return redirect()->route('retur.edit', $retur)->withErrors($e->errors());
        }
    }

    public function destroy(Retur $retur)
    {
        try {
            $this->returService->destroy($retur);

            return redirect()->route('retur.index')->with('success', 'Data retur berhasil dihapus');
        } catch (ValidationException $e) {
            return redirect()->route('retur.index')->withErrors($e->errors());
        }
    }
}
