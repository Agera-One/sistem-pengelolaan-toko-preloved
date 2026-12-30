@extends('layouts.app')

@section('title', 'Tambah Retur')

@section('content')
<div class="">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('retur.index') }}" aria-label="Kembali ke daftar retur"
                class="flex h-11 w-11 items-center justify-center rounded-[10px] border border-stone-300 bg-white text-stone-900 shadow-sm transition hover:bg-stone-50 hover:border-stone-400 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/25">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <h1 class="text-[28px] font-extrabold text-stone-900">Tambah Retur</h1>
        </div>
    </div>

    @if ($errors->any())
        <div class="mt-6 rounded-[12px] border border-red-700 bg-red-50 px-4 py-3 text-red-700" role="alert">
            <p class="font-semibold">Retur belum bisa disimpan:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->unique() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('retur.store') }}" class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-5" novalidate>
        @csrf
        <input type="hidden" id="penjualan-options" value="{{ json_encode($penjualanOptions) }}">

        <div class="lg:col-span-8 flex flex-col gap-5">
            <!-- Kartu 1: Informasi Retur -->
            <section class="rounded-2xl border border-stone-300 bg-white p-6 shadow-[0_4px_20px_-2px_rgb(0_0_0/0.05)]">
                <h2 class="mb-5 text-[16px] font-bold text-stone-900">Informasi Retur</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Kode Retur -->
                    <div>
                        <label class="mb-2 block text-[12px] font-semibold text-stone-900">Kode Retur</label>
                        <div class="flex items-center justify-between gap-2 rounded-[10px] border border-stone-300 bg-stone-100 px-3 h-[42px]">
                            <span class="flex-1 text-[14px] font-semibold text-stone-900 tabular-nums">{{ $kode }}</span>
                            <button type="button" data-copy-kode="{{ $kode }}" class="text-stone-500 hover:text-stone-700 transition" aria-label="Salin kode retur">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
                            </button>
                        </div>
                    </div>
                    <!-- Tanggal Retur -->
                    <div>
                        <label for="tanggal" class="mb-2 block text-[12px] font-semibold text-stone-900">Tanggal Retur</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>
                            <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', $tanggal) }}" required
                                class="w-full rounded-[10px] border border-stone-500 bg-white pl-9 pr-3 h-[42px] text-[14px] font-semibold text-stone-900 focus:border-brand focus:ring-4 focus:ring-brand/25 focus:outline-none">
                        </div>
                    </div>
                    <!-- Kode Penjualan (searchable combobox) -->
                    <div class="relative">
                        <label for="penjualan-search" class="mb-2 block text-[12px] font-semibold text-stone-900">Kode Penjualan <span class="text-red-700">*</span></label>
                        <input type="hidden" id="penjualan_id" name="penjualan_id" value="{{ old('penjualan_id', $penjualanId) }}">
                        <div id="penjualan-combobox" class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 z-[1] h-4 w-4 -translate-y-1/2 text-stone-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            <input type="text" id="penjualan-search" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="penjualan-listbox"
                                placeholder="Pilih kode" autocomplete="off"
                                class="w-full rounded-[10px] border border-stone-500 bg-white pl-9 pr-3 h-[42px] text-[14px] font-semibold text-stone-900 placeholder:font-normal placeholder:text-stone-400 focus:border-brand focus:ring-4 focus:ring-brand/25 focus:outline-none">
                            <svg id="penjualan-chevron" class="pointer-events-none absolute right-3 top-1/2 z-[1] h-4 w-4 -translate-y-1/2 text-stone-500 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </div>
                        <div id="penjualan-listbox" role="listbox" aria-label="Pilih kode penjualan" class="absolute z-30 mt-1 hidden w-full overflow-hidden rounded-[10px] border border-stone-300 bg-white shadow-[0_12px_32px_-8px_rgb(0_0_0/0.18)]">
                            <div id="penjualan-list" class="max-h-60 overflow-y-auto py-1"></div>
                            <div id="penjualan-empty" class="flex items-center gap-2 px-3 py-3 text-[13px] text-red-700 hidden">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                                Kode penjualan tidak ditemukan.
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Kartu 2: Daftar Pakaian -->
            <section class="rounded-2xl border border-stone-300 bg-white p-6 shadow-[0_4px_20px_-2px_rgb(0_0_0/0.05)]">
                <h2 class="mb-5 text-[16px] font-bold text-stone-900">Daftar Pakaian</h2>
                <!-- Header Tabel -->
                <div class="flex items-center gap-x-4 md:gap-x-6 overflow-x-auto text-[11px] font-semibold uppercase tracking-wider text-stone-600 bg-stone-100 p-3 rounded-[10px] mb-2">
                    <div class="flex w-10 shrink-0 items-center justify-center">
                        <input type="checkbox" id="select-all" class="h-[18px] w-[18px] rounded-[6px] border-stone-500 accent-[#4A5A2A] focus:ring-brand/25">
                    </div>
                    <div class="w-[260px] shrink-0">Pakaian</div>
                    <div class="w-[140px] shrink-0 pr-6 text-right tabular-nums whitespace-nowrap">Nominal Refund</div>
                    <div class="flex flex-1 min-w-[220px] items-center">Alasan Retur</div>
                </div>
                <!-- Daftar Pakaian -->
                <div id="barangs-retur">
                    <!-- Empty State -->
                    <div class="flex flex-col items-center justify-center border-1.5 border-dashed border-stone-300 rounded-[12px] bg-white min-h-[260px] p-8">
                        <svg class="h-10 w-10 text-stone-300 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
                        <p class="text-[14px] font-bold text-stone-900">Belum ada penjualan dipilih</p>
                    </div>
                </div>
            </section>
        </div>

        <div class="lg:col-span-4 min-w-[380px] max-w-full">
            <!-- Kartu 3: Ringkasan Refund -->
            <section class="sticky top-5 rounded-2xl border border-stone-300 bg-white p-6 shadow-[0_4px_20px_-2px_rgb(0_0_0/0.05)]">
                <h2 class="mb-5 text-[16px] font-bold text-stone-900">Ringkasan Refund</h2>

                <!-- Metode Refund -->
                <div>
                    <div class="mb-2 flex items-center justify-between gap-3">
                        <span class="font-medium text-stone-700">Metode Refund <span class="text-red-600">*</span></span>
                    </div>
                    <div data-wrap-for="metode_refund" class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                        <label class="group cursor-pointer">
                            <input type="radio" name="metode_refund" value="tunai" class="peer sr-only" @checked(old('metode_refund') === 'tunai')>
                            <div class="flex items-center justify-start gap-2.5 rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-left text-stone-700 transition-all hover:border-stone-300 hover:bg-stone-50 peer-checked:border-brand peer-checked:bg-[#F2F5EB] peer-checked:text-stone-900 peer-checked:ring-2 peer-checked:ring-brand/15 peer-checked:hover:border-brand peer-checked:hover:bg-[#F2F5EB] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand/50">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#EFEFE9] text-stone-600 transition-colors group-has-[:checked]:bg-brand group-has-[:checked]:text-white [&>svg]:size-4">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/></svg>
                                </span>
                                <span class="whitespace-nowrap text-sm font-medium group-has-[:checked]:font-semibold">Tunai</span>
                                <span class="ml-auto hidden size-5 shrink-0 items-center justify-center rounded-full bg-brand text-white group-has-[:checked]:flex" aria-hidden="true">
                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m5 12 5 5L20 7" />
                                    </svg>
                                </span>
                            </div>
                        </label>
                        <label class="group cursor-pointer">
                            <input type="radio" name="metode_refund" value="ewallet" class="peer sr-only" @checked(old('metode_refund') === 'ewallet')>
                            <div class="flex items-center justify-start gap-2.5 rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-left text-stone-700 transition-all hover:border-stone-300 hover:bg-stone-50 peer-checked:border-brand peer-checked:bg-[#F2F5EB] peer-checked:text-stone-900 peer-checked:ring-2 peer-checked:ring-brand/15 peer-checked:hover:border-brand peer-checked:hover:bg-[#F2F5EB] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand/50">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#EFEFE9] text-stone-600 transition-colors group-has-[:checked]:bg-brand group-has-[:checked]:text-white [&>svg]:size-4">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
                                </span>
                                <span class="whitespace-nowrap text-sm font-medium group-has-[:checked]:font-semibold">E-Wallet</span>
                                <span class="ml-auto hidden size-5 shrink-0 items-center justify-center rounded-full bg-brand text-white group-has-[:checked]:flex" aria-hidden="true">
                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m5 12 5 5L20 7" />
                                    </svg>
                                </span>
                            </div>
                        </label>
                        <label class="group cursor-pointer">
                            <input type="radio" name="metode_refund" value="bank" class="peer sr-only" @checked(old('metode_refund') === 'bank')>
                            <div class="flex items-center justify-start gap-2.5 rounded-xl border border-stone-200 bg-white px-3 py-2.5 text-left text-stone-700 transition-all hover:border-stone-300 hover:bg-stone-50 peer-checked:border-brand peer-checked:bg-[#F2F5EB] peer-checked:text-stone-900 peer-checked:ring-2 peer-checked:ring-brand/15 peer-checked:hover:border-brand peer-checked:hover:bg-[#F2F5EB] peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand/50">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-[#EFEFE9] text-stone-600 transition-colors group-has-[:checked]:bg-brand group-has-[:checked]:text-white [&>svg]:size-4">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 18v-7"/><path d="M11.119 2.205a2 2 0 0 1 1.762 0l7.84 3.846A.5.5 0 0 1 20.5 7h-17a.5.5 0 0 1-.22-.949z"/><path d="M14 18v-7"/><path d="M18 18v-7"/><path d="M3 22h18"/><path d="M6 18v-7"/></svg>
                                </span>
                                <span class="whitespace-nowrap text-sm font-medium group-has-[:checked]:font-semibold">Bank</span>
                                <span class="ml-auto hidden size-5 shrink-0 items-center justify-center rounded-full bg-brand text-white group-has-[:checked]:flex" aria-hidden="true">
                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m5 12 5 5L20 7" />
                                    </svg>
                                </span>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="border-t border-stone-300 my-4"></div>

                <!-- Ringkasan Items -->
                <div id="ringkasan-items" class="flex flex-col gap-2">
                    <div class="flex justify-between">
                        <span class="text-[13px] text-stone-600">Pakaian dipilih</span>
                        <span id="count-selected" class="text-[13px] font-semibold text-stone-900 tabular-nums">0 pakaian</span>
                    </div>
                    <p id="ringkasan-placeholder" class="text-[12px] text-stone-500 italic">Pakaian yang dipilih beserta nominal refund-nya tampil di sini.</p>
                </div>

                <div class="border-t border-stone-300 my-4"></div>

                <!-- Total Refund -->
                <div class="flex items-baseline justify-between gap-3">
                    <span class="text-[14px] font-semibold text-stone-900">Total Refund</span>
                    <span id="total-refund" class="text-[24px] font-extrabold text-stone-900 tabular-nums whitespace-nowrap min-w-0">{{ format_rupiah(0) }}</span>
                </div>

                <!-- Tombol Aksi -->
                <div class="grid grid-cols-2 gap-3 mt-5">
                    <a href="{{ route('retur.index') }}" class="flex items-center justify-center rounded-[10px] border border-stone-500 h-[42px] text-[14px] font-semibold text-stone-900 hover:bg-stone-50 hover:border-stone-400 transition">Batal</a>
                    <button type="submit" id="btn-simpan" class="rounded-[10px] bg-brand h-[42px] text-[14px] font-semibold text-white hover:bg-brand-hover transition focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/25">Simpan</button>
                </div>
            </section>
        </div>
    </form>
</div>

@endsection

@push('scripts')
    @vite('resources/js/retur.js')
@endpush
