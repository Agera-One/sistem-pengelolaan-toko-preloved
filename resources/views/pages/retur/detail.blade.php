@extends('layouts.app')

@section('title', 'Detail Retur')

@section('content')
<div>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('retur.index') }}" aria-label="Kembali ke daftar retur"
                class="flex h-10 w-10 items-center justify-center rounded-xl border border-stone-300 bg-white text-stone-700 shadow-sm transition hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <h1 class="text-2xl font-semibold text-stone-900">Detail Retur</h1>
        </div>
        <nav aria-label="Breadcrumb" class="order-first sm:order-last">
            <ol class="flex items-center gap-1.5 text-stone-500">
                <li><a href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}" class="rounded hover:underline underline-offset-2 transition hover:text-link">Dashboard</a></li>
                <li aria-hidden="true"><svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg></li>
                <li><a href="{{ route('retur.index') }}" class="rounded hover:underline underline-offset-2 transition hover:text-link">Daftar Retur</a></li>
                <li aria-hidden="true"><svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg></li>
                <li class="font-medium text-stone-900" aria-current="page">Detail Retur</li>
            </ol>
        </nav>
    </div>

    <section class="mt-6 rounded-xl border border-stone-300 bg-white">
        <div class="flex items-center justify-between gap-3 border-b border-stone-300 px-4 py-4">
            <h2 class="font-semibold text-stone-900">Informasi Retur</h2>
        </div>
        <div class="grid grid-cols-1 gap-5 p-4 md:grid-cols-3">
            <div>
                <div class="mb-2 text-stone-700">Kode Retur</div>
                <div class="font-mono font-semibold text-stone-900">{{ $retur->kode }}</div>
            </div>
            <div>
                <div class="mb-2 text-stone-700">Tanggal Retur</div>
                <div class="text-stone-900">{{ $retur->tanggal->translatedFormat('d F Y') }}</div>
            </div>
            <div>
                <div class="mb-2 text-stone-700">Nota Penjualan</div>
                <div class="text-stone-900">
                    <a href="{{ route('penjualan.show', $retur->penjualan) }}" class="font-medium text-link hover:underline">
                        {{ $retur->penjualan->kode }}
                    </a>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 px-4 pb-4 md:grid-cols-3">
            <div>
                <div class="mb-2 text-stone-700">Total Refund</div>
                <div class="text-lg font-bold text-stone-900">{{ format_rupiah($retur->total_refund) }}</div>
            </div>
            <div>
                <div class="mb-2 text-stone-700">Metode Refund</div>
                <div>
                    <x-metode-pembayaran-badge :metode="$retur->metode_refund" />
                </div>
            </div>
            <div>
                <div class="mb-2 text-stone-700">Dibuat Oleh</div>
                <div class="text-stone-900">{{ $retur->user->inisial }}</div>
            </div>
        </div>
    </section>

    <section class="mt-6 rounded-xl border border-stone-300 bg-white">
        <header class="border-b border-stone-300 px-4 py-3.5">
            <h2 class="font-semibold text-stone-900">Barang Diretur</h2>
        </header>
        <div class="overflow-x-auto">
            <table class="min-w-[700px] w-full text-left">
                <thead class="border-b border-stone-300 bg-brand/5 text-stone-600">
                    <tr>
                        <th class="px-4 py-2 font-medium">Barang</th>
                        <th class="px-4 py-2 font-medium">Harga Jual</th>
                        <th class="px-4 py-2 font-medium">Alasan Retur</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($retur->detailRetur as $detail)
                        <tr>
                            <td class="px-4 py-2">{{ $detail->detailPenjualan->pakaian->kode }} — {{ $detail->detailPenjualan->pakaian->nama }}</td>
                            <td class="px-4 py-2">{{ format_rupiah($detail->nominal_refund) }}</td>
                            <td class="px-4 py-2">{{ $detail->alasan }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-6 flex gap-2">
        <a href="{{ route('retur.index') }}" class="rounded-lg border border-stone-300 bg-white px-5 py-2 text-center font-medium text-stone-700 transition hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            Kembali ke Daftar Retur
        </a>

        @if (! $retur->hasResoldItems())
            <a href="{{ route('retur.edit', $retur) }}" class="rounded-lg border border-stone-300 bg-white px-5 py-2 text-center font-medium text-stone-700 transition hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                Ubah Retur
            </a>
        @endif
    </div>
</div>
@endsection
