<?php

namespace App\Http\Controllers;

use App\Http\Requests\Retur\StoreRequest;
use App\Http\Requests\Retur\UpdateRequest;
use App\Models\Retur;
use App\Services\ReturService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReturController extends Controller
{
    public function __construct(protected ReturService $returService) {}

    public function index(Request $request): View
    {
        return view('pages.retur.index', $this->returService->index($request->query()));
    }

    public function show(Retur $retur): View
    {
        return view('pages.retur.detail', $this->returService->show($retur));
    }

    public function create(): View
    {
        return view('pages.retur.create', $this->returService->create());
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $this->returService->store($request->validated(), auth()->id());

        return redirect()->route('retur.index')->with('success', __('messages.flash.retur.ditambahkan'));
    }

    public function edit(Retur $retur): View|RedirectResponse
    {
        try {
            return view('pages.retur.edit', $this->returService->edit($retur));
        } catch (ValidationException $e) {
            return redirect()->route('retur.index')->withErrors($e->errors());
        }
    }

    public function update(UpdateRequest $request, Retur $retur): RedirectResponse
    {
        try {
            $this->returService->update($retur, $request->validated());

            return redirect()->route('retur.index')->with('success', __('messages.flash.retur.diperbarui'));
        } catch (ValidationException $e) {
            return redirect()->route('retur.edit', $retur)->withErrors($e->errors());
        }
    }

    public function destroy(Retur $retur): RedirectResponse
    {
        try {
            $this->returService->destroy($retur);

            return redirect()->route('retur.index')->with('success', __('messages.flash.retur.dihapus'));
        } catch (ValidationException $e) {
            return redirect()->route('retur.index')->withErrors($e->errors());
        }
    }
}
