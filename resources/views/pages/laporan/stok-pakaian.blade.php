@extends('layouts.app')

@section('title', 'Laporan Stok Pakaian')

@section('content')
<div>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-stone-900">Laporan Stok Pakaian</h1>
            <p class="mt-1 text-stone-600">Metrik stok saat ini dan pergerakan transaksi per periode.</p>
        </div>
        <nav aria-label="Breadcrumb" class="order-first sm:order-last">
            <ol class="flex items-center gap-1.5 text-stone-500">
                <li><a href="{{ route('dashboard') }}" class="rounded hover:underline underline-offset-2 transition hover:text-link">Dashboard</a></li>
                <li aria-hidden="true"><svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg></li>
                <li class="font-medium text-stone-900" aria-current="page">Laporan</li>
            </ol>
        </nav>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
        {{-- Snapshot Cards (mengabaikan filter tanggal) --}}
        <div class="rounded-xl border border-stone-300 bg-white p-6 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0 rounded-xl bg-emerald-50 p-3">
                    <svg class="h-5 w-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M5 12h14"/></svg>
                </div>
                <div>
                    <p class="text-stone-600 text-sm">Tersedia</p>
                    <p class="text-3xl font-bold text-stone-900 mt-1">{{ $snapshot['tersedia']['value'] }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-stone-300 bg-white p-6 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0 rounded-xl bg-blue-50 p-3">
                    <svg class="h-5 w-5 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M5 12h14"/></svg>
                </div>
                <div>
                    <p class="text-stone-600 text-sm">Terjual</p>
                    <p class="text-3xl font-bold text-stone-900 mt-1">{{ $snapshot['terjual']['value'] }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-stone-300 bg-white p-6 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0 rounded-xl bg-emerald-50 p-3">
                    <svg class="h-5 w-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M5 12h14"/></svg>
                </div>
                <div>
                    <p class="text-stone-600 text-sm">Total Modal</p>
                    <p class="text-3xl font-bold text-stone-900 mt-1">{{ format_rupiah($snapshot['modal_tersedia']['value']) }}</p>
                </div>
            </div>
        </div>

        {{-- Snapshot: Terjual (note: this should be different) --}}
        <!-- The 4th card will show "Diretur" but it's part of pergerakan, not snapshot -->
    </div>

    {{-- Pergerakan (mengikuti rentang tanggal filter) --}}
    <div class="mt-8 rounded-xl border border-stone-300 bg-white p-6 shadow-sm">
        <form method="GET" class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            <div>
                <label class="text-stone-600 text-sm block mb-1">Rentang Tanggal</label>
                <x-daterange :start="$filter['mulai']" :end="$filter['selesai']" />
            </div>
            <div>
                <button type="submit" class="rounded bg-brand sm:col-span-2 px-4 py-2 text-white">Terapkan</button>
            </div>
            <div>
                <a href="{{ route('laporan.stok-pakaian') }}" class="rounded border border-stone-300 bg-white px-4 py-2 text-sm font-medium">Reset</a>
            </div>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
            {{-- Masuk --}}
            <div class="rounded-xl border border-stone-300 bg-white p-4">
                <p class="text-stone-600 text-sm">Masuk</p>
                <p class="text-3xl font-bold text-stone-900 mt-1">{{ $pergerakan['masuk']['value'] }} item</p>
            </div>

            {{-- Terjual (periode) --}}
            <div class="rounded-xl border border-stone-300 bg-white p-4">
                <p class="text-stone-600 text-sm">Terjual (periode)</p>
                <p class="text-3xl font-bold text-stone-900 mt-1">{{ $pergerakan['terjual']['value'] }} item</p>
            </div>

            {{-- Diretur --}}
            <div class="rounded-xl border border-stone-300 bg-white p-4">
                <p class="text-stone-600 text-sm">Diretur</p>
                <p class="text-3xl font-bold text-stone-900 mt-1">{{ $pergerakan['diretur']['value'] }} kejadian</p>
                <p class="text-stone-500 text-xs mt-1">Catatan: setiap baris retur dihitung 1 kejadian, jadi 1 pakaian yang diretur 2 kali dihitung 2 kejadian.</p>
            </div>
        </div>
    </div>

    {{-- Catatan privasi: hanya tampilkan nama, kode, status --}}
    <div class="mt-8 text-stone-500 text-xs">
        <p>Privasi (L10): hanya ditampilkan identitas operasional minimum: <strong>nama</strong>, <strong>kode</strong>, dan <strong>status</strong>. Tidak ada nomor telepon, alamat, atau email.</p>
    </div>
</div>
@endsection
