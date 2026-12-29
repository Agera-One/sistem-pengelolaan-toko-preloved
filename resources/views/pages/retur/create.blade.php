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
                            <button type="button" onclick="copyToClipboard('{{ $kode }}', this)" class="text-stone-500 hover:text-stone-700 transition" aria-label="Salin kode retur">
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
                        <input type="checkbox" id="select-all" class="h-[18px] w-[18px] rounded-[6px] border-stone-500 text-brand focus:ring-brand/25">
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
                        <span class="text-xs text-stone-500">Pilih satu</span>
                    </div>
                    <div data-wrap-for="metode_refund" class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                        <label class="group cursor-pointer">
                            <input type="radio" name="metode_refund" value="tunai" class="peer sr-only">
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
                            <input type="radio" name="metode_refund" value="ewallet" class="peer sr-only">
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
                            <input type="radio" name="metode_refund" value="bank" class="peer sr-only">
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
                    <span id="total-refund" class="text-[24px] font-extrabold text-stone-900 tabular-nums whitespace-nowrap min-w-0">Rp 0</span>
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

<script>
const penjualanOptions = @json($penjualanOptions);
const itemsData = @json($detailItems ?? []);

// Nilai per baris yang dipakai total/ringkasan diambil dari snapshot nominal_refund
// bila tersedia, agar konsisten dengan Edit Retur dan tidak dihitung ulang dari harga.

function formatRupiah(value) {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
}

function copyToClipboard(text, btn) {
    navigator.clipboard.writeText(text).then(() => {
        const originalContent = btn.innerHTML;
        btn.innerHTML = `<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6 9 17l-5-5"/></svg>`;
        setTimeout(() => {
            btn.innerHTML = originalContent;
        }, 1500);
    });
}

// State management
let selectedItems = new Set();

// Nilai snapshot nominal refund per baris item penjualan.
// Karena properti ini tidak selalu ada pada payload penjualanOptions,
// fallback ke item.harga sesuai perilaku lama.
function nominalRefundOf(penjualan, index) {
    const item = penjualan?.items?.[index];
    if (!item) return 0;
    const value = item.nominal_refund ?? item.harga;
    const num = Number(value);
    return Number.isFinite(num) ? num : 0;
}

function renderItems(penjualanId) {
    const container = document.getElementById('barangs-retur');
    const ringkasanContainer = document.getElementById('ringkasan-items');
    const countEl = document.getElementById('count-selected');
    const totalEl = document.getElementById('total-refund');
    const placeholder = document.getElementById('ringkasan-placeholder');

    // Reset selected state
    selectedItems.clear();

    // Find selected penjualan data
    const penjualan = penjualanOptions.find(p => p.id == penjualanId);

    if (!penjualan || !penjualan.items || penjualan.items.length === 0) {
        container.innerHTML = `
            <div class="flex flex-col items-center justify-center border-1.5 border-dashed border-stone-300 rounded-[12px] bg-white min-h-[260px] p-8">
                <svg class="h-10 w-10 text-stone-300 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
                <p class="text-[14px] font-bold text-stone-900">Belum ada penjualan dipilih</p>
            </div>
        `;
        ringkasanContainer.innerHTML = `
            <div class="flex justify-between">
                <span class="text-[13px] text-stone-600">Pakaian dipilih</span>
                <span class="text-[13px] font-semibold text-stone-900 tabular-nums">0 pakaian</span>
            </div>
            <p class="text-[12px] text-stone-500 italic">Pakaian yang dipilih beserta nominal refund-nya tampil di sini.</p>
        `;
        countEl.textContent = '0 pakaian';
        totalEl.textContent = 'Rp 0';
        return;
    }

    // Render items list
    let html = '';
    penjualan.items.forEach((item, index) => {
        const isSelected = selectedItems.has(index);
        const alasan = item.alasan || '';
        const isCheckedClass = isSelected ? 'bg-[#EDEEEA]' : 'bg-white';
        html += `
            <div class="flex items-center gap-x-4 md:gap-x-6 overflow-x-auto rounded-[12px] border border-stone-300 px-3 py-4 mb-3 ${isCheckedClass} transition-colors item-row" data-index="${index}">
                <div class="flex w-10 shrink-0 items-center justify-center">
                    <input type="checkbox" class="item-checkbox accent-[#4A5A2A] h-[18px] w-[18px] rounded-[6px] cursor-pointer" data-index="${index}" ${isSelected ? 'checked' : ''}>
                </div>
                <div class="flex w-[260px] shrink-0 flex-col gap-0.5 min-w-0">
                    <span class="text-[14px] font-semibold text-stone-900 truncate" title="${item.nama}">${item.nama}</span>
                    <span class="text-[12px] font-normal text-stone-600 tabular-nums">${item.kode}</span>
                </div>
                <div class="flex w-[140px] shrink-0 flex-col justify-center pr-6 text-[14px] font-semibold text-stone-900 tabular-nums whitespace-nowrap text-right">
                    ${formatRupiah(item.nominal_refund ?? item.harga)}
                </div>
                <div class="min-w-0 flex-1">
                    <input type="text" name="detail_items[${index}][alasan]" data-index="${index}" value="${alasan}" placeholder="Masukkan alasan retur..." aria-label="Alasan retur untuk ${item.nama}"
                           class="w-full min-w-0 rounded-[10px] border border-stone-500 bg-white px-3 h-[38px] text-[14px] text-stone-900 placeholder:text-stone-400 focus:border-brand focus:ring-4 focus:ring-brand/25 focus:outline-none">
                    <input type="hidden" name="detail_items[${index}][detail_penjualan_id]" value="${item.id}">
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
    updateIndeterminateState();

    // Setup checkbox event listeners (dilepas terpasang ulang setiap render agar
    // tidak terjadi duplikasi handler saat pilihan penjualan diubah).
    container.querySelectorAll('.item-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const index = parseInt(this.dataset.index);
            if (this.checked) {
                selectedItems.add(index);
            } else {
                selectedItems.delete(index);
            }
            updateUI();
        });
    });

    // Setup select all checkbox
    const selectAll = document.getElementById('select-all');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const checkboxes = container.querySelectorAll('.item-checkbox');
            if (this.checked) {
                selectedItems = new Set(penjualan.items.map((_, i) => i));
                checkboxes.forEach(cb => cb.checked = true);
            } else {
                selectedItems.clear();
                checkboxes.forEach(cb => cb.checked = false);
            }
            updateUI();
        });
    }

    updateUI();
}

function updateUI() {
    const ringkasanContainer = document.getElementById('ringkasan-items');
    const countEl = document.getElementById('count-selected');
    const totalEl = document.getElementById('total-refund');
    const placeholder = document.getElementById('ringkasan-placeholder');
    const btnSimpan = document.getElementById('btn-simpan');
    const container = document.getElementById('barangs-retur');

    const penjualan = penjualanOptions.find(p => p.id == document.getElementById('penjualan_id').value);
    const totalRefund = Array.from(selectedItems).reduce((sum, index) => {
        return sum + nominalRefundOf(penjualan, index);
    }, 0);

    // Update ringkasan items
    if (selectedItems.size === 0) {
        ringkasanContainer.innerHTML = `
            <div class="flex justify-between">
                <span class="text-[13px] text-stone-600">Pakaian dipilih</span>
                <span class="text-[13px] font-semibold text-stone-900 tabular-nums">0 pakaian</span>
            </div>
            <p class="text-[12px] text-stone-500 italic">Pakaian yang dipilih beserta nominal refund-nya tampil di sini.</p>
        `;
        countEl.textContent = '0 pakaian';
        totalEl.textContent = 'Rp 0';
    } else {
        let itemsHtml = '';
        const penjualan = penjualanOptions.find(p => p.id == document.getElementById('penjualan_id').value);
        Array.from(selectedItems).forEach(index => {
            const item = penjualan.items[index];
            itemsHtml += `
                <div class="flex justify-between items-center">
                    <span class="text-[13px] text-stone-600 truncate min-w-0">${item.nama}</span>
                    <span class="text-[13px] font-semibold text-stone-900 tabular-nums whitespace-nowrap shrink-0">${formatRupiah(item.nominal_refund ?? item.harga)}</span>
                </div>
            `;
        });
        ringkasanContainer.innerHTML = itemsHtml;
        countEl.textContent = `${selectedItems.size} pakaian`;
        totalEl.textContent = formatRupiah(totalRefund);
    }

    // Update baris dan konsistensi header "pilih semua"
    document.querySelectorAll('.item-checkbox').forEach(checkbox => {
        const index = parseInt(checkbox.dataset.index);
        const row = checkbox.closest('.item-row');
        if (checkbox.checked) {
            row.classList.add('bg-[#EDEEEA]');
            row.classList.remove('bg-white');
        } else {
            row.classList.remove('bg-[#EDEEEA]');
            row.classList.add('bg-white');
        }
    });

    const allChecked = container.querySelectorAll('.item-checkbox');
    const all = document.getElementById('select-all');
    updateIndeterminateState();
}

function updateIndeterminateState() {
    const container = document.getElementById('barangs-retur');
    const all = document.getElementById('select-all');
    if (!container || !all) return;
    const allChecked = container.querySelectorAll('.item-checkbox');
    all.checked = allChecked.length > 0 && Array.from(allChecked).every(cb => cb.checked);
    all.indeterminate = allChecked.length > 0 && !Array.from(allChecked).every(cb => cb.checked);
}

// Saat submit, matikan input baris yang belum dicentang supaya tidak ikut terkirim.
const returForm = document.querySelector('form[action*="retur"]');
if (returForm) {
    returForm.addEventListener('submit', function () {
        document.querySelectorAll('.item-checkbox').forEach(checkbox => {
            if (!checkbox.checked) {
                const row = checkbox.closest('.item-row');
                if (!row) return;
                const alasanInput = row.querySelector('input[type="text"][name*="[alasan]"]');
                const hiddenInput = row.querySelector('input[type="hidden"][name*="[detail_penjualan_id]"]');
                if (alasanInput) alasanInput.disabled = true;
                if (hiddenInput) hiddenInput.disabled = true;
            }
        });
    });
}

// Searchable combobox untuk Kode Penjualan
const penjualanHidden = document.getElementById('penjualan_id');
const penjualanSearch = document.getElementById('penjualan-search');
const penjualanCombobox = document.getElementById('penjualan-combobox');
const penjualanListbox = document.getElementById('penjualan-listbox');
const penjualanList = document.getElementById('penjualan-list');
const penjualanEmpty = document.getElementById('penjualan-empty');
const penjualanClear = document.getElementById('penjualan-clear');
const penjualanChevron = document.getElementById('penjualan-chevron');

let cbOpen = false;
let cbActive = -1;

// Saat validasi gagal dan form di-redirect kembali, old() mengembalikan nilai
// penjualan yang tidak ada di pilihan (mis. sudah punya retur), maka tampilkan
// teksnya di combobox meski tidak ada di daftar opsi.
let initialSelectedId = penjualanHidden.value ? String(penjualanHidden.value) : '';
let selectedLabel = '';
penjualanOptions.forEach(function (p) {
    if (String(p.id) === initialSelectedId) selectedLabel = p.label;
});
if (!selectedLabel && initialSelectedId) selectedLabel = initialSelectedId;

function syncCombobox() {
    penjualanSearch.value = selectedLabel;
    // Tombol clear hanya ada jika pilihan valid dan ada di daftar.
    const hasValidSelection = penjualanOptions.some(function (p) { return p.label === selectedLabel; });
    penjualanClear.classList.toggle('hidden', !hasValidSelection);
}

function cbOpenDropdown() {
    if (cbOpen) return;
    cbOpen = true;
    // Reset teks pencarian agar daftar tampil penuh saat dibuka ulang,
    // bukan stuck di filter teks lama. Fokus ke opsi terpilih bila ada.
    penjualanSearch.value = '';
    cbRenderFilter('');
    penjualanListbox.classList.remove('hidden');
    penjualanSearch.setAttribute('aria-expanded', 'true');
    penjualanChevron.classList.add('rotate-180');
    cbActive = -1;
    if (selectedLabel && penjualanOptions.some(function (p) { return p.label === selectedLabel; })) {
        const idx = Array.from(penjualanList.querySelectorAll('li[role="option"]'))
            .findIndex(function (el) { return el.dataset.label === selectedLabel; });
        if (idx >= 0) cbActive = idx;
    }
    highlightActive();
}

function cbCloseDropdown() {
    if (!cbOpen) return;
    cbOpen = false;
    penjualanListbox.classList.add('hidden');
    penjualanSearch.setAttribute('aria-expanded', 'false');
    penjualanChevron.classList.remove('rotate-180');
    // Sinkronkan teks input dengan selectedId agar tidak ada teks liar.
    syncCombobox();
}

function cbSelectOption(option) {
    selectedLabel = option.label;
    penjualanHidden.value = option.id ? String(option.id) : '';
    penjualanSearch.value = selectedLabel;
    renderItems(penjualanHidden.value);
    syncCombobox();
    cbCloseDropdown();
}

function cbClearSelection() {
    selectedLabel = '';
    penjualanHidden.value = '';
    renderItems('');
    syncCombobox();
    // Buka dropdown kosong agar user bisa memilih lagi.
    cbOpenDropdown();
    penjualanSearch.focus();
}

function cbRenderFilter(query) {
    const q = query.trim().toLowerCase();
    const matches = q
        ? penjualanOptions.filter(function (p) { return p.label.toLowerCase().indexOf(q) !== -1; })
        : penjualanOptions;
    cbActive = -1;

    if (matches.length === 0) {
        penjualanList.innerHTML = '';
        penjualanList.classList.add('hidden');
        penjualanEmpty.classList.remove('hidden');
        return;
    }

    penjualanEmpty.classList.add('hidden');
    penjualanList.classList.remove('hidden');
    penjualanList.innerHTML = matches.map(function (p) {
        const selected = p.label === selectedLabel;
        const activeClass = selected
            ? 'flex items-center justify-between gap-2 px-3 py-2 text-[13px] cursor-pointer hover:bg-stone-100 bg-brand/10'
            : 'flex items-center justify-between gap-2 px-3 py-2 text-[13px] cursor-pointer hover:bg-stone-100';
        return '<li role="option" data-id="' + p.id + '" data-label="' + p.label.replace(/"/g, '&quot;') + '" ' +
            'aria-selected="' + (selected ? 'true' : 'false') + '" ' +
            'class="' + activeClass + '">' +
            '<span class="truncate font-semibold text-stone-900">' + p.label + '</span>' +
            (selected ? '<svg class="h-4 w-4 shrink-0 text-brand" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>' : '') +
            '</li>';
    }).join('');

    Array.from(penjualanList.querySelectorAll('li[role="option"]')).forEach(function (el, i) {
        el.addEventListener('click', function () {
            cbSelectOption({ id: el.dataset.id, label: el.dataset.label });
        });
        el.addEventListener('mouseenter', function () {
            cbActive = i;
            highlightActive();
        });
    });
}

function highlightActive() {
    const options = Array.from(penjualanList.querySelectorAll('li[role="option"]'));
    options.forEach(function (el, i) {
        if (i === cbActive) {
            el.classList.add('ring-2', 'ring-brand/40');
            el.scrollIntoView({ block: 'nearest' });
        } else {
            el.classList.remove('ring-2', 'ring-brand/40');
        }
    });
}

// Event: buka dropdown saat klik / ketik
penjualanSearch.addEventListener('click', function () {
    cbOpenDropdown();
});
penjualanSearch.addEventListener('input', function () {
    cbOpenDropdown();
    cbRenderFilter(this.value);
});

// Event: navigasi keyboard
penjualanSearch.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        cbOpenDropdown();
        const options = Array.from(penjualanList.querySelectorAll('li[role="option"]'));
        if (options.length === 0) return;
        if (e.key === 'ArrowDown') cbActive = (cbActive + 1) % options.length;
        else cbActive = (cbActive - 1 + options.length) % options.length;
        highlightActive();
    } else if (e.key === 'Enter') {
        e.preventDefault();
        const options = Array.from(penjualanList.querySelectorAll('li[role="option"]'));
        if (options.length > 0) {
            const target = cbActive >= 0 ? options[cbActive] : options[0];
            cbSelectOption({ id: target.dataset.id, label: target.dataset.label });
        }
    } else if (e.key === 'Escape') {
        cbCloseDropdown();
        this.focus();
    }
});

// Event: tutup dropdown saat klik di luar area combobox
document.addEventListener('click', function (e) {
    if (cbOpen && !penjualanCombobox.contains(e.target)) {
        cbCloseDropdown();
    }
});

// Event: hapus pilihan (tombol ×)
penjualanClear.addEventListener('click', function () {
    cbClearSelection();
});

// Event: klik opsi di dropdown
penjualanList.addEventListener('click', function (e) {
    const li = e.target.closest('li[role="option"]');
    if (li) cbSelectOption({ id: li.dataset.id, label: li.dataset.label });
});

// Inisialisasi: set teks awal, tampilkan daftar (jika ada pilihan lama / old()).
syncCombobox();
cbRenderFilter('');

// Initial render berdasarkan selectedId yang sudah ada (old() atau awal).
if (initialSelectedId) {
    renderItems(initialSelectedId);
}
</script>
@endsection
