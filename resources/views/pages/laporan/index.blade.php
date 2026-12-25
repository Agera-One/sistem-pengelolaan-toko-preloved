@extends('layouts.app')

@section('title', 'Hub Laporan')

@section('content')
<div>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-stone-900">Hub Laporan</h1>
            <p class="mt-1 text-stone-600">Pilih laporan untuk melihat rekapitulasi transaksi keuangan dan stok toko.</p>
        </div>
        <nav aria-label="Breadcrumb" class="order-first sm:order-last">
            <ol class="flex items-center gap-1.5 text-stone-500">
                <li><a href="{{ route('dashboard') }}" class="rounded hover:underline underline-offset-2 transition hover:text-link">Dashboard</a></li>
                <li aria-hidden="true"><svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg></li>
                <li class="font-medium text-stone-900" aria-current="page">Laporan</li>
            </ol>
        </nav>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
        <!-- Kartu Aktif: Penjualan -->
        <a href="{{ route('laporan.penjualan') }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-stone-900">Laporan Penjualan</h2>
                <p class="mt-1 text-stone-600">Ringkasan transaksi penjualan, status bayar, subtotal, ongkir, dan total penerimaan.</p>
            </div>
            <div class="mt-6 flex items-center gap-1 text-sm font-medium text-brand">
                <span>Buka laporan</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
            </div>
        </a>

        <!-- Kartu Aktif: Pembelian -->
        <a href="{{ route('laporan.pembelian') }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-stone-900">Laporan Pembelian</h2>
                <p class="mt-1 text-stone-600">Rekapitulasi pembelian pakaian dari supplier beserta status pembayaran dan tagihan.</p>
            </div>
            <div class="mt-6 flex items-center gap-1 text-sm font-medium text-brand">
                <span>Buka laporan</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
            </div>
        </a>

        @foreach ([
            'Laporan Buku Harian' => 'laporan.buku-harian',
            'Laporan Semua Transaksi' => 'laporan.semua-transaksi',
            'Laporan Laba dan Rugi' => 'laporan.laba-rugi',
        ] as $label => $route)
            <a href="{{ route($route) }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                <div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18M9 21V9"/></svg></div>
                    <h2 class="mt-4 text-lg font-semibold text-stone-900">{{ $label }}</h2>
                    <p class="mt-1 text-stone-600">Buka rincian laporan sesuai periode yang dipilih.</p>
                </div>
                <div class="mt-6 text-sm font-medium text-brand">Buka laporan →</div>
            </a>
        @endforeach

        @foreach (['Laporan Semua Pihak', 'Laporan Pihak', 'Laporan Stok Pakaian'] as $label)
            <div class="flex flex-col justify-between rounded-xl border border-stone-200 bg-stone-50 p-6 opacity-70">
                <div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-stone-200 text-stone-500">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
                    </div>
                    <h2 class="mt-4 text-lg font-semibold text-stone-800">{{ $label }}</h2>
                    <p class="mt-1 text-stone-500">Modul laporan lanjutan (Phase 2B & 2C).</p>
                </div>
                <div class="mt-6">
                    <span class="inline-flex items-center rounded-md bg-stone-200 px-2.5 py-1 text-xs font-medium text-stone-700">Segera hadir</span>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
