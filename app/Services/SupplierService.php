<?php

namespace App\Services;

use App\Models\Supplier;
use Illuminate\Validation\ValidationException;

class SupplierService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator,
    ) {}

    public function index(array $query): array
    {
        return [
            'supplier' => Supplier::search($query['q'] ?? null)
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            'kode' => $this->codeGenerator->supplier(),
        ];
    }

    public function store(array $validated): Supplier
    {
        $validated['kode'] = $this->codeGenerator->supplier();

        return Supplier::create($validated);
    }

    public function update(Supplier $supplier, array $validated): void
    {
        $supplier->update($validated);
    }

    public function destroy(Supplier $supplier): void
    {
        if ($supplier->pembelian()->exists()) {
            throw ValidationException::withMessages([
                'supplier' => __('messages.layanan.supplier.tidak_bisa_dihapus'),
            ]);
        }

        $supplier->delete();
    }
}
