<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupplierRequest;
use App\Models\Supplier;
use App\Services\SupplierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function __construct(protected SupplierService $supplierService) {}

    public function index(Request $request): View
    {
        return view('pages.supplier', $this->supplierService->index($request->query()));
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $this->supplierService->store($request->validated());

        return redirect()->route('supplier.index')->with('success', __('messages.flash.supplier.ditambahkan'));
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $this->supplierService->update($supplier, $request->validated());

        return redirect()->route('supplier.index')->with('success', __('messages.flash.supplier.diperbarui'));
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $this->supplierService->destroy($supplier);

        return redirect()->route('supplier.index')->with('success', __('messages.flash.supplier.dihapus'));
    }
}
