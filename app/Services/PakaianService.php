<?php

namespace App\Services;

use App\Enums\KategoriPakaian;
use App\Enums\PakaianStatus;
use App\Models\Pakaian;
use Illuminate\Validation\ValidationException;

class PakaianService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator,
    ) {}

    public function index(array $query): array
    {
        return [
            'pakaian' => Pakaian::search($query['q'] ?? null)
                ->filter($query)
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            'statuses' => PakaianStatus::cases(),
            'kategori' => KategoriPakaian::cases(),
        ];
    }

    public function destroy(Pakaian $pakaian): void
    {
        if ($pakaian->detailPenjualan()->exists()) {
            throw ValidationException::withMessages([
                'pakaian' => 'Pakaian tidak dapat dihapus karena sudah memiliki riwayat penjualan.',
            ]);
        }

        $pakaian->delete();
    }
}
