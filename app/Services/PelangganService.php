<?php

namespace App\Services;

use App\Models\Pelanggan;
use Illuminate\Validation\ValidationException;

class PelangganService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator,
    ) {}

    public function index(array $query): array
    {
        return [
            'pelanggan' => Pelanggan::search($query['q'] ?? null)
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            'kode' => $this->codeGenerator->pelanggan(),
        ];
    }

    public function store(array $validated): Pelanggan
    {
        $validated['kode'] = $this->codeGenerator->pelanggan();

        return Pelanggan::create($validated);
    }

    public function update(Pelanggan $pelanggan, array $validated): void
    {
        $pelanggan->update($validated);
    }

    public function destroy(Pelanggan $pelanggan): void
    {
        if ($pelanggan->penjualan()->exists()) {
            throw ValidationException::withMessages([
                'pelanggan' => __('messages.layanan.pelanggan.tidak_bisa_dihapus'),
            ]);
        }

        $pelanggan->delete();
    }
}
