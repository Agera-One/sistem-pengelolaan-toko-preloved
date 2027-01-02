<?php

namespace App\Services;

use App\Enums\KategoriPakaian;
use App\Enums\PakaianStatus;
use App\Models\Pakaian;
use Illuminate\Validation\ValidationException;

class PakaianService
{
    public function index(array $query): array
    {
        return [
            'pakaian' => Pakaian::search($query['q'] ?? null)
                ->filter($query)
                ->with('pembelian')
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            'statuses' => PakaianStatus::cases(),
            'kategori' => KategoriPakaian::cases(),
        ];
    }

    public function update(Pakaian $pakaian, array $validated): void
    {
        $pakaian->update($validated);
    }

    public function destroy(Pakaian $pakaian): void
    {
        if ($pakaian->detailPenjualan()->exists()) {
            throw ValidationException::withMessages([
                'pakaian' => __('messages.layanan.pakaian.tidak_bisa_dihapus'),
            ]);
        }

        $pakaian->delete();
    }
}
