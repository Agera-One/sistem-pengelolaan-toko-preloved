@extends('layouts.app')

@section('title', 'Laporan Penjualan')

@section('content')
<div>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-stone-900">Laporan Penjualan</h1>
            <p class="mt-1 text-stone-600">{{ format_rupiah($kpi['total']['value']) }} total transaksi dalam periode terpilih.</p>
        </div>
        <a href="{{ route('laporan.index') }}" class="rounded-lg border border-stone-300 bg-white px-5 py-2 text-center font-medium text-stone-700 transition hover:bg-stone-50">Kembali</a>
    </div>

    <!-- Filter & KPI Cards -->
    <div class="mt-6 flex flex-col gap-6">
        <form method="GET" class="rounded-xl border border-stone-300 bg-white p-4">
            <div class="flex flex-wrap gap-4 items-end">
                <x-daterange :start="$filter['mulai']" :end="$filter['selesai']" />
                <input type="text" name="q" value="{{ $filter['q'] }}" placeholder="Cari kode/pelanggan" class="rounded-lg border border-stone-300 px-3 py-2">
                <select name="status" class="rounded-lg border border-stone-300 px-3 py-2">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}" @selected($filter['status'] == $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-brand px-5 py-2 text-white">Terapkan</button>
                <a href="{{ route('laporan.penjualan') }}" class="rounded-lg border border-stone-300 bg-white px-5 py-2">Reset</a>
            </div>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @foreach ($kpi as $key => $card)
                <a href="{{ request()->fullUrlWithQuery(['kpi' => $key]) }}"
                   @class([
                       'rounded-xl border p-4 shadow-sm transition',
                       'border-brand bg-brand/5' => request('kpi') == $key,
                       'border-stone-300 bg-white hover:border-brand' => request('kpi') != $key,
                       'opacity-50 cursor-not-allowed' => !$card['active']
                   ])>
                    <p class="text-sm text-stone-600">{{ $card['label'] }}</p>
                    <p class="text-3xl font-bold text-stone-900 mt-1">{{ format_rupiah($card['value']) }}</p>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Table -->
    <div class="mt-6 overflow-hidden rounded-xl border border-stone-300 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="border-b border-stone-300 bg-brand/5 text-stone-600">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Subtotal</th>
                        <th class="px-4 py-3 text-right">Ongkir</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-right">Diterima</th>
                        <th class="px-4 py-3 text-right">Belum</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse ($transactions as $t)
                        <tr>
                            <td class="px-4 py-3 font-medium text-brand"><a href="{{ route('penjualan.show', $t) }}" class="hover:underline">{{ $t->kode }}</a></td>
                            <td class="px-4 py-3">{{ $t->tanggal->format('d M Y') }}</td>
                            <td class="px-4 py-3">{{ $t->pelanggan->nama }}</td>
                            <td class="px-4 py-3"><span @class(['px-2 py-1 rounded-full text-xs font-medium', $t->status->badgeColor()])>{{ $t->status->label() }}</span></td>
                            <td class="px-4 py-3 text-right">{{ format_rupiah($t->subtotal) }}</td>
                            <td class="px-4 py-3 text-right">{{ format_rupiah($t->ongkir) }}</td>
                            <td class="px-4 py-3 text-right font-semibold">{{ format_rupiah($t->total) }}</td>
                            <td class="px-4 py-3 text-right">{{ $t->pembayaran ? format_rupiah($t->total) : 'Rp0' }}</td>
                            <td class="px-4 py-3 text-right">{{ !$t->pembayaran ? format_rupiah($t->total) : 'Rp0' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-8 text-center text-stone-500">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $transactions->links('vendor.pagination.custom') }}
    </div>

    <!-- Drill Down -->
    @if ($kpiDrillDown)
        <div class="mt-8 rounded-xl border border-stone-300 bg-white p-6">
            <h2 class="text-xl font-semibold mb-4 text-stone-900">Rincian {{ $kpi[$kpiDrillDown['kpi']]['label'] }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-stone-300 bg-stone-50 text-stone-600">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200">
                        @forelse ($kpiDrillDown['transaksi'] as $t)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $t->kode }}</td>
                                <td class="px-4 py-3">{{ $t->tanggal->format('d M Y') }}</td>
                                <td class="px-4 py-3 text-right">{{ format_rupiah($t->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-stone-500">Tidak ada transaksi penyusun pada periode dan filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $kpiDrillDown['transaksi']->links('vendor.pagination.custom') }}
        </div>
    @endif
</div>
@endsection
