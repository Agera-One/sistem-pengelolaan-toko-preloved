@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-stone-900">Halo, {{ auth()->user()->name }}!</h1>
            <p class="mt-1 text-stone-600">Ringkasan Bulan Ini — periode {{ \Carbon\Carbon::parse($rentang['tanggal_mulai'])->translatedFormat('d M Y') }} s.d. {{ \Carbon\Carbon::parse($rentang['tanggal_selesai'])->translatedFormat('d M Y') }}.</p>
        </div>
        <nav aria-label="Breadcrumb" class="order-first sm:order-last">
            <ol class="flex items-center gap-1.5 text-stone-500">
                <li class="font-medium text-stone-900" aria-current="page">Dashboard</li>
            </ol>
        </nav>
    </div>

    <h2 class="mt-6 text-lg font-semibold text-stone-900">Ringkasan Bulan Ini</h2>
    <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($kartu as $metrik)
            <x-dashboard.kartu-metrik
                :label="$metrik['label']"
                :nilai="$metrik['nilai']"
                :keterangan="$metrik['keterangan']"
                :url="$metrik['url']" />
        @endforeach
    </div>

    <div class="mt-8 grid grid-cols-1 gap-5 lg:grid-cols-2">
        {{-- Blok: Tagihan Pelanggan --}}
        <div class="rounded-xl border border-stone-300 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-2 border-b border-stone-200 px-5 py-4">
                <div>
                    <h2 class="text-lg font-semibold text-stone-900">Tagihan Pelanggan</h2>
                    <p class="mt-0.5 text-stone-600">{{ $tagihan['pelanggan']['jumlah'] }} nota belum bayar — total {{ format_rupiah($tagihan['pelanggan']['total']) }}</p>
                </div>
            </div>

            @if ($tagihan['pelanggan']['nota']->isEmpty())
                <div class="px-5 py-10 text-center">
                    <h3 class="text-lg font-semibold text-stone-900">Tidak ada tagihan pelanggan</h3>
                    <p class="mt-2 text-stone-600">Semua nota penjualan sudah dibayar.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="border-b border-stone-200 bg-brand/5 text-stone-600">
                            <tr>
                                <th scope="col" class="px-5 py-3">Kode</th>
                                <th scope="col" class="px-5 py-3">Nama</th>
                                <th scope="col" class="px-5 py-3">Tanggal</th>
                                <th scope="col" class="px-5 py-3 text-right">Total Tagihan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach ($tagihan['pelanggan']['nota'] as $nota)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-brand">
                                        <a href="{{ $nota['url'] }}" class="hover:underline underline-offset-2">{{ $nota['kode'] }}</a>
                                    </td>
                                    <td class="px-5 py-3">{{ $nota['nama'] }}</td>
                                    <td class="px-5 py-3">{{ $nota['tanggal']->format('d M Y') }}</td>
                                    <td class="px-5 py-3 text-right font-semibold tabular-nums">{{ format_rupiah($nota['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-stone-200 px-5 py-3">
                    <a href="{{ $tagihan['pelanggan']['url_semua'] }}" class="inline-flex items-center gap-1 text-sm font-medium text-brand hover:underline underline-offset-2">
                        Lihat semua tagihan pelanggan
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                </div>
            @endif
        </div>

        {{-- Blok: Tagihan ke Supplier --}}
        <div class="rounded-xl border border-stone-300 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-2 border-b border-stone-200 px-5 py-4">
                <div>
                    <h2 class="text-lg font-semibold text-stone-900">Tagihan ke Supplier</h2>
                    <p class="mt-0.5 text-stone-600">{{ $tagihan['supplier']['jumlah'] }} nota belum bayar — total {{ format_rupiah($tagihan['supplier']['total']) }}</p>
                </div>
            </div>

            @if ($tagihan['supplier']['nota']->isEmpty())
                <div class="px-5 py-10 text-center">
                    <h3 class="text-lg font-semibold text-stone-900">Tidak ada tagihan supplier</h3>
                    <p class="mt-2 text-stone-600">Semua nota pembelian sudah dibayar.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="border-b border-stone-200 bg-brand/5 text-stone-600">
                            <tr>
                                <th scope="col" class="px-5 py-3">Kode</th>
                                <th scope="col" class="px-5 py-3">Nama</th>
                                <th scope="col" class="px-5 py-3">Tanggal</th>
                                <th scope="col" class="px-5 py-3 text-right">Total Tagihan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-200">
                            @foreach ($tagihan['supplier']['nota'] as $nota)
                                <tr>
                                    <td class="px-5 py-3 font-medium text-brand">
                                        <a href="{{ $nota['url'] }}" class="hover:underline underline-offset-2">{{ $nota['kode'] }}</a>
                                    </td>
                                    <td class="px-5 py-3">{{ $nota['nama'] }}</td>
                                    <td class="px-5 py-3">{{ $nota['tanggal']->format('d M Y') }}</td>
                                    <td class="px-5 py-3 text-right font-semibold tabular-nums">{{ format_rupiah($nota['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-stone-200 px-5 py-3">
                    <a href="{{ $tagihan['supplier']['url_semua'] }}" class="inline-flex items-center gap-1 text-sm font-medium text-brand hover:underline underline-offset-2">
                        Lihat semua tagihan supplier
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
