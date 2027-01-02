<?php

namespace App\Services;

use App\Enums\MetodePembayaran;
use App\Enums\PenjualanStatus;
use App\Models\DetailPenjualan;
use App\Models\DetailRetur;
use App\Models\Penjualan;
use App\Models\Retur;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturService
{
    public function __construct(protected CodeGeneratorService $codeGenerator) {}

    public function index(array $query): array
    {
        return [
            'retur' => Retur::search($query['q'] ?? null)
                ->filter($query)
                ->dateBetween($query['tanggal_mulai'] ?? null, $query['tanggal_selesai'] ?? null)
                ->with(['penjualan.pelanggan', 'user'])
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            'metodeRefunds' => MetodePembayaran::cases(),
        ];
    }

    public function show(Retur $retur): array
    {
        return ['retur' => $retur->load(['detailRetur.detailPenjualan.pakaian', 'penjualan.pelanggan', 'user'])];
    }

    public function create(): array
    {
        $penjualan = Penjualan::query()
            ->sudahBayar()
            ->whereHas('pembayaran')
            ->with(['pelanggan', 'pembayaran', 'detailPenjualan.pakaian', 'detailPenjualan.detailRetur'])
            ->latest('id')
            ->get()
            ->filter(fn (Penjualan $item) => $item->detailPenjualan->contains(fn (DetailPenjualan $detail) => ! $detail->detailRetur));

        return [
            'kode' => $this->codeGenerator->retur(),
            'tanggal' => now()->toDateString(),
            'penjualanId' => null,
            'detailItems' => [],
            'penjualanOptions' => $this->mapPenjualanOptions($penjualan),
        ];
    }

    public function store(array $data, int $userId): Retur
    {
        return DB::transaction(function () use ($data, $userId) {
            $penjualan = Penjualan::query()->with('pembayaran')->lockForUpdate()->findOrFail($data['penjualan_id']);
            $this->assertEligiblePenjualan($penjualan);
            $this->validateKronologi($penjualan, $data['tanggal']);

            $items = $this->lockAndValidateDetails($penjualan, $data['detail_items']);

            $retur = Retur::create([
                'penjualan_id' => $penjualan->id,
                'user_id' => $userId,
                'kode' => $this->codeGenerator->retur(),
                'tanggal' => $data['tanggal'],
                'total_refund' => (int) $items->sum('harga_jual'),
                'metode_refund' => MetodePembayaran::from($data['metode_refund']),
            ]);

            $this->createDetails($retur, $items, $data['detail_items']);

            return $retur->refresh();
        });
    }

    public function edit(Retur $retur): array
    {
        $this->assertMutable($retur);
        $retur->load(['penjualan.pelanggan', 'penjualan.detailPenjualan.pakaian', 'detailRetur.detailPenjualan']);

        return [
            'retur' => $retur,
            'kode' => $retur->kode,
            'tanggal' => $retur->tanggal->toDateString(),
            'penjualanId' => $retur->penjualan_id,
            'detailItems' => $retur->detailRetur->map(fn (DetailRetur $detail) => [
                'detail_penjualan_id' => $detail->detail_penjualan_id,
                'alasan' => $detail->alasan,
            ])->values()->all(),
            'penjualanOptions' => $this->mapPenjualanOptions(collect([$retur->penjualan]), $retur->id),
        ];
    }

    public function update(Retur $retur, array $data): Retur
    {
        return DB::transaction(function () use ($retur, $data) {
            $this->assertMutable($retur);
            $retur->load('penjualan.pembayaran');
            $this->assertEligiblePenjualan($retur->penjualan, $retur->id);
            $this->validateKronologi($retur->penjualan, $data['tanggal']);

            $items = $this->lockAndValidateDetails($retur->penjualan, $data['detail_items'], $retur->id);

            $retur->update([
                'tanggal' => $data['tanggal'],
                'total_refund' => (int) $items->sum('harga_jual'),
                'metode_refund' => MetodePembayaran::from($data['metode_refund']),
            ]);

            $retur->detailRetur()->get()->each->delete();
            $this->createDetails($retur, $items, $data['detail_items']);

            return $retur->refresh();
        });
    }

    public function destroy(Retur $retur): void
    {
        DB::transaction(function () use ($retur) {
            $this->assertMutable($retur);
            $retur->load('detailRetur');
            $retur->detailRetur()->get()->each->delete();
            $retur->delete();
        });
    }

    private function assertEligiblePenjualan(Penjualan $penjualan, ?int $ignoreReturId = null): void
    {
        if ($penjualan->status !== PenjualanStatus::SUDAH_BAYAR) {
            $this->fail('penjualan_id', __('messages.layanan.retur.belum_bayar'));
        }

        $hasOtherRetur = $penjualan->retur()
            ->when($ignoreReturId, fn ($query) => $query->where('id', '!=', $ignoreReturId))
            ->exists();

        if ($hasOtherRetur) {
            $this->fail('penjualan_id', __('messages.layanan.retur.sudah_ada'));
        }
    }

    private function assertMutable(Retur $retur): void
    {
        if ($retur->hasResoldItems()) {
            $this->fail('retur', __('messages.layanan.retur.sudah_dijual_kembali'));
        }
    }

    private function lockAndValidateDetails(Penjualan $penjualan, array $input, ?int $returId = null): Collection
    {
        $ids = collect($input)->pluck('detail_penjualan_id')->map(fn ($id) => (int) $id)->values();
        $details = DetailPenjualan::query()
            ->where('penjualan_id', $penjualan->id)
            ->whereIn('id', $ids)
            ->lockForUpdate()
            ->with('detailRetur')
            ->get()
            ->keyBy('id');

        if ($details->count() !== $ids->unique()->count()) {
            $this->fail('detail_items', __('messages.layanan.retur.bukan_bagian_penjualan'));
        }

        foreach ($ids as $id) {
            $existing = $details->get($id)?->detailRetur;
            if ($existing && $existing->retur_id !== $returId) {
                $this->fail('detail_items', __('messages.layanan.retur.sudah_diretur'));
            }
        }

        return $details->values();
    }

    private function createDetails(Retur $retur, Collection $details, array $input): void
    {
        $alasan = collect($input)->keyBy(fn ($item) => (int) $item['detail_penjualan_id']);

        $retur->detailRetur()->createMany(
            $details->map(fn (DetailPenjualan $detail) => [
                'detail_penjualan_id' => $detail->id,
                'nominal_refund' => $detail->harga_jual,
                'alasan' => $alasan->get($detail->id)['alasan'],
            ])->all()
        );
    }

    private function validateKronologi(Penjualan $penjualan, string $tanggalRetur): void
    {
        $tanggalRetur = Carbon::parse($tanggalRetur)->startOfDay();
        $tanggalPenjualan = $penjualan->tanggal->copy()->startOfDay();
        $tanggalPembayaran = $penjualan->pembayaran?->tanggal?->copy()->startOfDay();
        $batas = min(now()->startOfDay()->timestamp, $tanggalPenjualan->copy()->addDays(5)->timestamp);

        if ($tanggalRetur->lt($tanggalPenjualan)) {
            $this->fail('tanggal', __('messages.layanan.retur.sebelum_penjualan'));
        }

        if ($tanggalPembayaran && $tanggalRetur->lt($tanggalPembayaran)) {
            $this->fail('tanggal', __('messages.layanan.retur.sebelum_pembayaran'));
        }

        if ($tanggalRetur->timestamp > $batas) {
            $this->fail('tanggal', __('messages.layanan.retur.maksimal_lima_hari'));
        }
    }

    private function mapPenjualanOptions(Collection $penjualan, ?int $returId = null): array
    {
        return $penjualan->map(fn (Penjualan $item) => [
            'id' => $item->id,
            'label' => "{$item->kode} — {$item->pelanggan->nama}",
            'tanggal' => $item->tanggal->toDateString(),
            'pembayaranTanggal' => $item->pembayaran?->tanggal?->toDateString(),
            'items' => $item->detailPenjualan
                ->filter(fn (DetailPenjualan $detail) => ! $detail->detailRetur || $detail->detailRetur->retur_id === $returId)
                ->map(fn (DetailPenjualan $detail) => [
                    'id' => $detail->id,
                    'kode' => $detail->pakaian->kode,
                    'nama' => $detail->pakaian->nama,
                    'harga' => (int) $detail->harga_jual,
                ])->values()->all(),
        ])->values()->all();
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
