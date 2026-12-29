@extends('layouts.app')

@section('title', 'Detail Retur')

@section('content')
<div class="mx-auto max-w-6xl">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('retur.index') }}" aria-label="Kembali ke daftar retur"
                class="flex h-11 w-11 items-center justify-center rounded-[10px] border border-stone-300 bg-white text-stone-900 shadow-sm transition hover:bg-stone-50 hover:border-stone-400 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/25">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <h1 class="text-[28px] font-extrabold text-stone-900">Detail Retur</h1>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-8 flex flex-col gap-5">
            <!-- Kartu 1: Informasi Retur -->
            <section class="rounded-2xl border border-stone-300 bg-white p-6 shadow-[0_4px_20px_-2px_rgb(0_0_0/0.05)]">
                <h2 class="mb-5 text-[16px] font-bold text-stone-900">Informasi Retur</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Kode Retur -->
                    <div>
                        <label class="mb-2 block text-[12px] font-semibold text-stone-900">Kode Retur</label>
                        <div class="flex items-center rounded-[10px] border border-stone-300 bg-stone-100 px-3 h-[42px]">
                            <span class="flex-1 text-[14px] font-semibold text-stone-900 tabular-nums">{{ $retur->kode }}</span>
                        </div>
                    </div>
                    <!-- Tanggal Retur -->
                    <div>
                        <label class="mb-2 block text-[12px] font-semibold text-stone-900">Tanggal Retur</label>
                        <div class="flex items-center rounded-[10px] border border-stone-300 bg-stone-100 px-3 h-[42px]">
                            <span class="flex-1 text-[14px] font-semibold text-stone-900">{{ $retur->tanggal->translatedFormat('d F Y') }}</span>
                        </div>
                    </div>
                    <!-- Kode Penjualan -->
                    <div>
                        <label class="mb-2 block text-[12px] font-semibold text-stone-900">Kode Penjualan</label>
                        <div class="flex items-center rounded-[10px] border border-stone-300 bg-stone-100 px-3 h-[42px]">
                            <a href="{{ route('penjualan.show', $retur->penjualan) }}" class="flex-1 text-[14px] font-semibold text-brand hover:text-brand-hover hover:underline truncate">
                                {{ $retur->penjualan->kode }}
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Kartu 2: Daftar Pakaian -->
            <section class="rounded-2xl border border-stone-300 bg-white p-6 shadow-[0_4px_20px_-2px_rgb(0_0_0/0.05)]">
                <h2 class="mb-5 text-[16px] font-bold text-stone-900">Barang Diretur</h2>
                <!-- Header Tabel -->
                <div class="grid grid-cols-[1fr_130px_220px] items-center gap-4 text-[11px] font-semibold uppercase tracking-wider text-stone-600 bg-stone-100 p-3 rounded-[10px] mb-2">
                    <div>Pakaian</div>
                    <div class="text-right">Nominal Refund</div>
                    <div>Alasan Retur</div>
                </div>
                <!-- Daftar Pakaian -->
                <div id="barangs-retur">
                    @foreach ($retur->detailRetur as $detail)
                        <div class="grid grid-cols-[1fr_130px_220px] items-center gap-4 rounded-[12px] border border-stone-300 px-3 py-4 mb-3 bg-white transition-colors">
                            <div class="flex flex-col gap-0.5 min-w-0">
                                <span class="text-[14px] font-semibold text-stone-900 truncate">{{ $detail->detailPenjualan->pakaian->nama }}</span>
                                <span class="text-[12px] font-normal text-stone-600 tabular-nums">{{ $detail->detailPenjualan->pakaian->kode }}</span>
                            </div>
                            <div class="text-[14px] font-semibold text-stone-900 tabular-nums whitespace-nowrap text-right">
                                {{ format_rupiah($detail->nominal_refund) }}
                            </div>
                            <div class="text-[14px] text-stone-900">
                                {{ $detail->alasan }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <div class="lg:col-span-4">
            <!-- Kartu 3: Ringkasan Refund -->
            <section class="sticky top-5 rounded-2xl border border-stone-300 bg-white p-6 shadow-[0_4px_20px_-2px_rgb(0_0_0/0.05)]">
                <h2 class="mb-5 text-[16px] font-bold text-stone-900">Ringkasan Refund</h2>

                <!-- Metode Refund -->
                <div>
                    <label class="mb-2 block text-[12px] font-semibold text-stone-900">Metode Refund</label>
                    <div class="flex items-center gap-2">
                        <x-metode-pembayaran-badge :metode="$retur->metode_refund" />
                    </div>
                </div>

                <div class="border-t border-stone-300 my-4"></div>

                <!-- Ringkasan Items -->
                <div class="flex flex-col gap-2">
                    <div class="flex justify-between">
                        <span class="text-[13px] text-stone-600">Jumlah Item</span>
                        <span class="text-[13px] font-semibold text-stone-900 tabular-nums">{{ $retur->detailRetur->count() }} pakaian</span>
                    </div>
                    @foreach ($retur->detailRetur as $detail)
                        <div class="flex justify-between items-center">
                            <span class="text-[13px] text-stone-600 truncate min-w-0">{{ $detail->detailPenjualan->pakaian->nama }}</span>
                            <span class="text-[13px] font-semibold text-stone-900 tabular-nums whitespace-nowrap shrink-0">{{ format_rupiah($detail->nominal_refund) }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-stone-300 my-4"></div>

                <!-- Total Refund -->
                <div class="flex items-baseline justify-between gap-3">
                    <span class="text-[14px] font-semibold text-stone-900">Total Refund</span>
                    <span class="text-[24px] font-extrabold text-stone-900 tabular-nums whitespace-nowrap min-w-0">{{ format_rupiah($retur->total_refund) }}</span>
                </div>

                <div class="border-t border-stone-300 my-4"></div>

                <!-- Info Pengguna -->
                <div>
                    <label class="mb-2 block text-[12px] font-semibold text-stone-900">Dibuat Oleh</label>
                    <div class="flex items-center gap-2 rounded-[10px] border border-stone-300 bg-stone-100 px-3 h-[42px]">
                        <span class="text-[14px] font-semibold text-stone-900">{{ $retur->user->inisial }}</span>
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="grid grid-cols-2 gap-3 mt-5">
                    <a href="{{ route('retur.index') }}" class="flex items-center justify-center rounded-[10px] border border-stone-500 h-[42px] text-[14px] font-semibold text-stone-900 hover:bg-stone-50 hover:border-stone-400 transition">Kembali</a>
                    
                    @if (! $retur->hasResoldItems())
                        <a href="{{ route('retur.edit', $retur) }}" class="flex items-center justify-center rounded-[10px] bg-brand h-[42px] text-[14px] font-semibold text-white hover:bg-brand-hover transition focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/25">Ubah Retur</a>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
