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
        <!-- Kartu: Laporan Penjualan -->
        <a href="{{ route('laporan.penjualan') }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-stone-900">Laporan Penjualan</h2>
                <p class="mt-1 text-stone-600">Ringkasan transaksi penjualan, status bayar, subtotal, ongkir, dan total penerimaan.</p>
            </div>
            <div class="mt-6 flex items-center gap-1 text-sm font-medium text-brand">
                <span>Buka laporan</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </div>
        </a>

        <!-- Kartu: Laporan Pembelian -->
        <a href="{{ route('laporan.pembelian') }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-stone-900">Laporan Pembelian</h2>
                <p class="mt-1 text-stone-600">Rekapitulasi pembelian pakaian dari supplier beserta status pembayaran dan tagihan.</p>
            </div>
            <div class="mt-6 flex items-center gap-1 text-sm font-medium text-brand">
                <span>Buka laporan</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </div>
        </a>

        <!-- Kartu: Laporan Buku Harian -->
        <a href="{{ route('laporan.buku-harian') }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-stone-900">Laporan Buku Harian</h2>
                <p class="mt-1 text-stone-600">Ringkasan arus kas harian.</p>
            </div>
            <div class="mt-6 flex items-center gap-1 text-sm font-medium text-brand">
                <span>Buka laporan</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </div>
        </a>

        <!-- Kartu: Laporan Semua Transaksi -->
        <a href="{{ route('laporan.semua-transaksi') }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-stone-900">Laporan Semua Transaksi</h2>
                <p class="mt-1 text-stone-600">Ringkasan semua jenis transaksi (pembelian, penjualan, pembayaran).</p>
            </div>
            <div class="mt-6 flex items-center gap-1 text-sm font-medium text-brand">
                <span>Buka laporan</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </div>
        </a>

        <!-- Kartu: Laporan Laba dan Rugi -->
        <a href="{{ route('laporan.laba-rugi') }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-stone-900">Laporan Laba dan Rugi</h2>
                <p class="mt-1 text-stone-600">Ringkasan laba, rugi, dan pendapatan bersih.</p>
            </div>
            <div class="mt-6 flex items-center gap-1 text-sm font-medium text-brand">
                <span>Buka laporan</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </div>
        </a>

        <!-- Kartu: Laporan Semua Pihak -->
        <a href="{{ route('laporan.semua-pihak') }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-stone-900">Laporan Semua Pihak</h2>
                <p class="mt-1 text-stone-600">Ringkasan tagihan terbuka pelanggan dan supplier berstatus belum bayar saat ini.</p>
            </div>
            <div class="mt-6 flex items-center gap-1 text-sm font-medium text-brand">
                <span>Buka laporan</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </div>
        </a>

        <!-- Kartu: Laporan Supplier -->
        <a href="{{ route('laporan.supplier') }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-stone-900">Laporan Supplier</h2>
                <p class="mt-1 text-stone-600">Ringkasan pembelian per supplier: jumlah transaksi, total modal, tagihan sudah dan belum dibayar.</p>
            </div>
            <div class="mt-6 flex items-center gap-1 text-sm font-medium text-brand">
                <span>Buka laporan</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </div>
        </a>

        <!-- Kartu: Laporan Pelanggan -->
        <a href="{{ route('laporan.pelanggan') }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M15 19.128a6.25 6.25 0 0 1-4.5-2.372m0 0a6.003 6.003 0 0 0 3.75-5.506 6 6 0 0 0-3.75-5.505m6.75.75a6 6 0 0 1 0 11.01M3 9.75h6m-3 3h3m.75-9.75h.008v.008H9.75V3Zm.375 0a.375.375 0 0 1 .375.375.375.375 0 0 1-.375.375.375.375 0 0 1-.375-.375.375.375 0 0 1 .375-.375Zm0 4.5a.375.375 0 0 1 .375.375.375.375 0 0 1-.375.375.375.375 0 0 1-.375-.375.375.375 0 0 1 .375-.375Zm-.375 3.75a.375.375 0 0 1 .375-.375.375.375 0 0 1 .375.375.375.375 0 0 1-.375.375.375.375 0 0 1-.375-.375Z"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-stone-900">Laporan Pelanggan</h2>
                <p class="mt-1 text-stone-600">Ringkasan penjualan per pelanggan: jumlah transaksi, total nilai, pembayaran sudah dan belum diterima.</p>
            </div>
            <div class="mt-6 flex items-center gap-1 text-sm font-medium text-brand">
                <span>Buka laporan</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </div>
        </a>

        <!-- Kartu: Laporan Stok Pakaian -->
        <a href="{{ route('laporan.stok-pakaian') }}" class="group flex flex-col justify-between rounded-xl border border-stone-300 bg-white p-6 shadow-sm transition hover:border-brand hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
            <div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand transition group-hover:bg-brand group-hover:text-white">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m20.25 7.5-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/>
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-stone-900">Laporan Stok Pakaian</h2>
                <p class="mt-1 text-stone-600">Metrik stok saat ini dan pergerakan transaksi per periode.</p>
            </div>
            <div class="mt-6 flex items-center gap-1 text-sm font-medium text-brand">
                <span>Buka laporan</span>
                <svg class="h-4 w-4 transition group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </div>
        </a>
    </div>
</div>
@endsection