<?php

namespace App\Services;

use App\Enums\MetodePembayaran;
use App\Enums\PembelianStatus;
use App\Enums\PenjualanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

abstract class PembayaranService
{
    public function __construct(
        protected CodeGeneratorService $codeGenerator,
    ) {}

    abstract protected function modelPembayaran(): string;

    abstract protected function modelTransaksi(): string;

    abstract protected function relasiPihak(): string;

    abstract protected function kunciTransaksi(): string;

    abstract protected function fieldTransaksi(): string;

    abstract protected function statusBelumBayar(): PembelianStatus|PenjualanStatus;

    abstract protected function generateKode(): string;

    public function index(array $query): array
    {
        $modelPembayaran = $this->modelPembayaran();
        $modelTransaksi = $this->modelTransaksi();

        return [
            'pembayaran' => $modelPembayaran::query()
                ->denganRelasi()
                ->search($query['q'] ?? null)
                ->filter($query)
                ->dateBetween($query['tanggal_mulai'] ?? null, $query['tanggal_selesai'] ?? null)
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            $this->kunciTransaksi() => $modelTransaksi::query()
                ->where('status', $this->statusBelumBayar()->value)
                ->with($this->relasiPihak())
                ->latest('id')
                ->get(),
            'kode' => $this->generateKode(),
            'metode' => MetodePembayaran::cases(),
        ];
    }

    public function store(array $validated): Model
    {
        return DB::transaction(function () use ($validated) {
            $modelTransaksi = $this->modelTransaksi();
            $transaksi = $modelTransaksi::query()->findOrFail($validated[$this->fieldTransaksi()]);
            $validated['kode'] = $this->generateKode();
            $validated['nominal'] = $transaksi->total;
            $modelPembayaran = $this->modelPembayaran();

            return $modelPembayaran::query()->create($validated);
        });
    }

    public function update(array $validated, Model $pembayaran): void
    {
        DB::transaction(function () use ($validated, $pembayaran) {
            $modelTransaksi = $this->modelTransaksi();
            $transaksi = $modelTransaksi::query()->findOrFail($validated[$this->fieldTransaksi()]);
            $validated['nominal'] = $transaksi->total;
            $pembayaran->update($validated);
        });
    }

    public function destroy(Model $pembayaran): void
    {
        $this->pastikanBolehDihapus($pembayaran);
        $pembayaran->delete();
    }

    protected function pastikanBolehDihapus(Model $pembayaran): void {}
}
