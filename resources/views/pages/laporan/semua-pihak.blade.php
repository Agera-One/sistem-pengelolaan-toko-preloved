@extends('layouts.app')

@section('title', 'Laporan Semua Pihak')

@section('content')
<div>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-stone-900">Laporan Semua Pihak</h1>
            <p class="mt-1 text-stone-600">Ringkasan tagihan terbuka pelanggan dan supplier berdasarkan status belum bayar saat ini.</p>
        </div>
        <nav aria-label="Breadcrumb" class="order-first sm:order-last">
            <ol class="flex items-center gap-1.5 text-stone-500">
                <li><a href="{{ route('dashboard') }}" class="rounded hover:underline underline-offset-2 transition hover:text-link">Dashboard</a></li>
                <li aria-hidden="true"><svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg></li>
                <li class="font-medium text-stone-900" aria-current="page">Laporan</li>
            </ol>
        </nav>
    </div>

    <div class="mt-4 overflow-x-auto rounded-xl border border-stone-300 bg-white">
        <form method="GET" class="p-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="text-stone-600 text-sm mb-1">Jenis</label>
                <select name="jenis" class="rounded border px-3 py-2 block w-full">
                    <option value="semua" {{ request('jenis') == 'semua' ? 'selected' : '' }}>Semua</option>
                    <option value="pelanggan" {{ request('jenis') == 'pelanggan' ? 'selected' : '' }}>Pelanggan</option>
                    <option value="supplier" {{ request('jenis') == 'supplier' ? 'selected' : '' }}>Supplier</option>
                </select>
            </div>
            <div>
                <label class="text-stone-600 text-sm mb-1">Cari</label>
                <input type="text" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Kode atau nama" class="rounded border px-3 py-2 block w-full">
            </div>
            <div>
                <button type="submit" class="rounded bg-brand px-4 py-2 text-white sm:col-span-2">Terapkan</button>
            </div>
        </form>

        @if ($entries->count() > 0)
            <div class="mt-4 p-4 bg-stone-50">
                <p class="text-stone-700 text-sm">Menampilkan <span class="font-medium">{{ $entries->firstItem() }}–{{ $entries->lastItem() }}</span> dari <span class="font-medium">{{ $entries->total() }}</span> tagihan terbuka.</p>
            </div>
        @endif

        @if ($entries->count() === 0)
            <div class="mt-6 text-center py-12">
                <svg class="mx-auto text-stone-400 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="21" r="1" />
                    <circle cx="20" cy="21" r="1" />
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.6l1.71-9.39L23 6l-1-18a2 2 0 0 0-2-2H3.5l-.76 5.39a2 2 0 0 0 2 1.6z" />
                </svg>
                <h2 class="text-lg font-semibold text-stone-900">Tidak ada tagihan terbuka</h2>
                <p class="mt-2 text-stone-600">Tidak ditemukan tagihan pembelian atau penjualan berstatus belum bayar pada periode ini.</p>
            </div>
        @endif

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-stone-300 bg-brand/5 text-stone-600">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3 text-right">Tagihan</th>
                        <th class="px-4 py-3 text-right">Pembayaran</th>
                        <th class="px-4 py-3 text-right">Sisa</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($entries as $e)
                        <tr>
                            <td class="px-4 py-3 font-medium text-brand">{{ $e['kode'] }}</td>
                            <td class="px-4 py-3">{{ $e['nama'] }}</td>
                            <td class="px-4 py-3"><span @class(['px-2 py-1 rounded-full text-xs font-medium', $e['jenis'] === 'Pelanggan' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'])>{{$e['jenis']}}</span></td>
                            <td class="px-4 py-3">{{ $e['tanggal']->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ format_rupiah($e['tagihan']) }}</td>
                            <td class="px-4 py-3 text-right">{{ format_rupiah($e['pembayaran']) }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ format_rupiah($e['sisa']) }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ $e['url'] }}" class="text-sm text-brand hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-stone-500">Tidak ada tagihan terbuka.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        {{ $entries->links('vendor.pagination.custom') }}
    </div>
</div>
@endsection
