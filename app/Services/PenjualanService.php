<?php

namespace App\Services;

use App\Enums\PenjualanStatus;
use App\Models\DetailPenjualan;
use App\Models\Pakaian;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenjualanService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator,
    ) {}

    public function index(array $query): array
    {
        return [
            'penjualan' => Penjualan::search($query['q'] ?? null)
                ->filter($query)
                ->dateBetween($query['tanggal_mulai'] ?? null, $query['tanggal_selesai'] ?? null)
                ->with(['pelanggan', 'user'])
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            'pelanggan' => Pelanggan::orderBy('nama')->get(),
            'statuses' => PenjualanStatus::cases(),
        ];
    }

    public function show(Penjualan $penjualan): array
    {
        $penjualan->loadMissing(['pelanggan', 'pakaian', 'pembayaran']);

        $sudahBayar = $penjualan->status === PenjualanStatus::SUDAH_BAYAR;

        return [
            'penjualan' => $penjualan,
            'sudahBayar' => $sudahBayar,
            'pembayaran' => $sudahBayar ? $penjualan->pembayaran : null,
        ];
    }

    public function create(): array
    {
        $pakaian = Pakaian::tersedia()
            ->latest('id')
            ->get();

        return array_merge($this->dataForm($pakaian), [
            'kode' => $this->codeGenerator->penjualan(),
            'pelanggan' => Pelanggan::orderBy('nama')->get(),
        ]);
    }

    public function store(array $data, int $userId): Penjualan
    {
        return DB::transaction(function () use ($data, $userId) {
            $items = collect($data['items']);
            $totals = $this->hitungTotal($items, $data['ongkir']);

            $pakaianIds = $items->pluck('pakaian_id')->map(fn ($id) => (int) $id)->unique()->all();

            Pakaian::tersedia()
                ->whereIn('id', $pakaianIds)
                ->lockForUpdate()
                ->get();

            $penjualan = Penjualan::create([
                'tanggal' => $data['tanggal'],
                'kode' => $this->codeGenerator->penjualan(),
                'pelanggan_id' => $data['pelanggan_id'],
                'user_id' => $userId,
            ] + $totals);

            $this->simpanDetail($penjualan, $items);

            return $penjualan;
        });
    }

    public function edit(Penjualan $penjualan): array
    {
        $pakaian = Pakaian::query()
            ->where(function (Builder $query) use ($penjualan) {
                $query->tersedia()
                    ->orWhereIn('id', $penjualan->pakaian()->pluck('pakaian.id'));
            })
            ->latest('id')
            ->get();

        $items = $penjualan->detailPenjualan()
            ->get(['pakaian_id', 'harga_jual'])
            ->map(fn (DetailPenjualan $detail) => [
                'pakaian_id' => $detail->pakaian_id,
                'harga_jual' => (int) $detail->harga_jual,
            ])
            ->all();

        $ongkir = (int) $penjualan->ongkir;

        return array_merge($this->dataForm($pakaian, $items), [
            'penjualan' => $penjualan,
            'pelanggan' => Pelanggan::orderBy('nama')->get(),
            'tanggal' => $penjualan->tanggal->toDateString(),
            'pelangganId' => $penjualan->pelanggan_id,
            'ongkirAwal' => $ongkir > 0 ? number_format($ongkir, 0, ',', '.') : '',
        ]);
    }

    public function update(Penjualan $penjualan, array $data): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $data) {
            $items = collect($data['items']);
            $totals = $this->hitungTotal($items, $data['ongkir']);

            $penjualan->update([
                'tanggal' => $data['tanggal'],
                'pelanggan_id' => $data['pelanggan_id'],
            ] + $totals);

            $penjualan->detailPenjualan()->get()->each->delete();

            $this->simpanDetail($penjualan, $items);

            return $penjualan;
        });
    }

    public function destroy(Penjualan $penjualan): void
    {
        if ($penjualan->retur()->exists()) {
            throw ValidationException::withMessages([
                'penjualan' => __('messages.layanan.penjualan.tidak_bisa_dihapus'),
            ]);
        }

        DB::transaction(function () use ($penjualan) {
            $penjualan->detailPenjualan()->get()->each->delete();
            $penjualan->delete();
        });
    }

    protected function hitungTotal(Collection $items, int|string $ongkir): array
    {
        $subtotal = (int) $items->sum('harga_jual');
        $ongkir = (int) $ongkir;

        return [
            'subtotal' => $subtotal,
            'ongkir' => $ongkir,
            'total' => $subtotal + $ongkir,
        ];
    }

    protected function simpanDetail(Penjualan $penjualan, Collection $items): void
    {
        $penjualan->detailPenjualan()->createMany(
            $items->map(fn (array $item) => [
                'pakaian_id' => $item['pakaian_id'],
                'harga_jual' => $item['harga_jual'],
            ])->all()
        );
    }

    protected function dataForm(Collection $pakaian, array $items = []): array
    {
        $pakaianById = $pakaian->keyBy(fn (Pakaian $item) => $item->getKey());
        $sumber = collect(old('items') ?: $items ?: [[]]);

        $rows = $sumber
            ->map(fn ($item, $index) => $this->buatBaris($index, (array) $item, $pakaianById))
            ->all();
        $rows[] = $this->buatBaris('__INDEX__', [], $pakaianById, true);

        return [
            'rows' => $rows,
            'pakaianOptions' => $pakaian->map(fn (Pakaian $item) => [
                'id' => $item->getKey(),
                'label' => "{$item->kode} — {$item->nama}",
                'kategori' => $item->kategori?->value,
                'lingkar' => $this->angkaForm($item->lingkar),
                'panjang' => $this->angkaForm($item->panjang),
                'harga_jual' => (int) $item->harga_jual,
                'harga_beli' => (int) $item->harga_beli,
            ])->values()->all(),
            'tanggal' => now()->toDateString(),
            'pelangganId' => null,
            'ongkirAwal' => '',
        ];
    }

    private function buatBaris(int|string $index, array $item, Collection $pakaianById, bool $template = false): array
    {
        $pakaianId = $item['pakaian_id'] ?? null;
        $pakaian = filled($pakaianId) ? $pakaianById->get($pakaianId) : null;

        $harga = $item['harga_jual'] ?? null;
        if (blank($harga) && $pakaian) {
            $harga = (int) $pakaian->harga_jual;
        }

        return [
            'index' => $index,
            'template' => $template,
            'pakaian_id' => $pakaianId,
            'kategori' => $pakaian?->kategori?->value,
            'lingkar' => $pakaian ? $this->angkaForm($pakaian->lingkar) : '',
            'panjang' => $pakaian ? $this->angkaForm($pakaian->panjang) : '',
            'harga_beli' => $pakaian ? (int) $pakaian->harga_beli : null,
            'harga_jual' => blank($harga)
                ? ''
                : number_format((int) preg_replace('/\D/', '', (string) $harga), 0, ',', '.'),
        ];
    }

    private function angkaForm(mixed $nilai): float|string
    {
        return $nilai === null || $nilai === '' ? '' : (float) $nilai;
    }
}
