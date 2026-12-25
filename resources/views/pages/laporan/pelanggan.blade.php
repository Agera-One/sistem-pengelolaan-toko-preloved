@extends('layouts.app')

@section('title', 'Laporan Pelanggan')

@section('content')
<div>
    <header>
        <div>
            <h1 class="text-2xl font-semibold text-stone-900">Laporan Pelanggan</h1>
            <p class="mt-1 text-stone-600">Ringkasan transaksi penjualan ke pelanggan terdaftar dalam periode yang dipilih.</p>
        </div>
        <nav aria-label="Breadcrumb" class="order-first sm:order-last">
            <ol class="flex items-center gap-1.5 text-stone-500">
                <li><a href="{{ route('dashboard') }}" class="rounded hover:underline underline-offset-2 transition hover:text-link">Dashboard</a></li>
                <li aria-hidden="true"><svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></li>
                <li class="font-medium text-stone-900" aria-current="page">Laporan</li>
            </ol>
        </nav>
    </header>

    <form method="GET" class="mt-4 rounded-xl border border-stone-300 bg-white p-4 grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div>
            <label class="text-stone-600 text-sm block mb-1">Rentang Tanggal</label>
            <x-daterange :start="$filter['mulai']" :end="$filter['selesai']" />
        </div>
        <div>
            <label class="text-stone-600 text-sm block mb-1">Pelanggan</label>
            <select name="pelanggan_id" class="rounded border px-3 py-2 block w-full">
                <option value="">Semua Pelanggan</option>
                @foreach ($pelanggan as $p)
                    <option value="{{ $p->id }}" @if($pelangganId == $p->id) selected @endif>
                        {{ $p->kode . ' - ' . $p->nama }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="text-stone-600 text-sm block mb-1">Cari</label>
            <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Kode atau nama" class="rounded border px-3 py-2 block w-full">
        </div>
        <div>
            <button type="submit" class="rounded bg-brand sm:col-span-2 px-4 py-2 text-white">Terapkan</button>
        </div>
    </form>

    @if($rows->count() > 0)
        <div class="mt-4 p-4 bg-stone-50">
            <p class="text-stone-700 text-sm">Menampilkan <span class="font-medium">{{ $rows->firstItem() }}–{{ $rows->lastItem() }}</span> dari <span class="font-medium">{{ $rows->total() }}</span> pelanggan.</p>
        </div>
    @endif

    @if($rows->count() === 0)
        <div class="mt-6 text-center py-12">
            <svg class="mx-auto text-stone-400 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="9" cy="21" r="1" />
                <circle cx="20" cy="21" r="1" />
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.6l1.71-9.39L23 6l-1-18a2 2 0 0 0-2-2H3.5l-.76 5.39a2 2 0 0 0 2 1.6z" />
            </svg>
            <h2 class="text-lg font-semibold text-stone-900">Tidak ada data pelanggan</h2>
            <p class="mt-2 text-stone-600">Tidak ditemukan pelanggan dengan filter yang dipilih.</p>
        </div>
    @endif

    <table class="mt-4 w-full text-left">
        <thead class="border-b border-stone-300 bg-brand/5 text-stone-600">
            <tr>
                <th class="px-4 py-3 text-left">Pelanggan</th>
                <th class="px-4 py-3 text-left">Kode</th>
                <th class="px-4 py-3 text-right">Tagihan</th>
                <th class="px-4 py-3 text-right">Pembayaran</th>
                <th class="px-4 py-3 text-right">Sisa</th>
                <th class="px-4 py-3 text-left">Catatan</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-200">
            @forelse ($rows as $row)
                <tr>
                    <td class="px-4 py-3 font-medium text-stone-900">{{ $row['nama'] }}</td>
                    <td class="px-4 py-3 font-medium text-brand">{{ $row['kode'] }}</td>
                    <td class="px-4 py-3 text-right font-semibold">{{ format_rupiah($row['tagihan']) }}</td>
                    <td class="px-4 py-3 text-right">{{ format_rupiah($row['pembayaran']) }}</td>
                    <td class="px-4 py-3 text-right font-semibold">{{ format_rupiah($row['sisa']) }}</td>
                    <td class="px-4 py-3 text-stone-500 text-xs">{{ $row['catatan'] ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-stone-500">Tidak ada pelanggan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Pagination --}}
    {{ $rows->links('vendor.pagination.custom') }}

    {{-- Drill-down panel bila dipilih KPI --}}
    @if($drilldown)
        <div class="mt-8 rounded-xl border border-stone-300 bg-white p-6">
            <h2 class="text-xl font-semibold mb-4 text-stone-900">{{ $drilldown['judul'] }}</h2>

            {{-- Menampilkan transaksi terpilih berdasarkan KPI --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-stone-300 bg-stone-50 text-stone-600">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3 text-right">Nilai</th>
                            <th class="px-4 py-3">Pelanggan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @forelse ($drilldown['transaksi'] as $item)
                            @php
                                $nilai = $drilldown['kolom'] === 'total'
                                    ? ($item->total ?? 0)
                                    : ($item->nominal ?? 0);
                                $nama = $drilldown['kpi'] === 'pembayaran'
                                    ? ($item->penjualan?->pelanggan?->nama ?? '-')
                                    : (($item->pelanggan?->nama ?? '-'));
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $item['kode'] }}</td>
                                <td class="px-4 py-3">{{ $item['tanggal']->format('d M Y') }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ format_rupiah($nilai) }}</td>
                                <td class="px-4 py-3 font-medium text-stone-600">{{ $nama }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-stone-500">Tidak ada transaksi penyusun pada periode dan filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{-- Pagination drill-down --}}
            {{ $drilldown['transaksi']->links('vendor.pagination.custom') }}
        </div>
    @endif
</div>
@endsection