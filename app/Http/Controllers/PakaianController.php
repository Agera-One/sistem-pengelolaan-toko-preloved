<?php

namespace App\Http\Controllers;

use App\Http\Requests\PakaianRequest;
use App\Models\Pakaian;
use App\Services\PakaianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PakaianController extends Controller
{
    public function __construct(protected PakaianService $pakaianService) {}

    public function index(Request $request): View
    {
        return view('pages.pakaian', $this->pakaianService->index($request->query()));
    }

    public function update(PakaianRequest $request, Pakaian $pakaian): RedirectResponse
    {
        $this->pakaianService->update($pakaian, $request->validated());

        return redirect()->route('pakaian.index')->with('success', __('messages.flash.pakaian.diperbarui'));
    }

    public function destroy(Pakaian $pakaian): RedirectResponse
    {
        try {
            $this->pakaianService->destroy($pakaian);

            return redirect()->route('pakaian.index')->with('success', __('messages.flash.pakaian.dihapus'));
        } catch (ValidationException $e) {
            return redirect()->route('pakaian.index')->withErrors($e->errors());
        }
    }
}
