@extends('layouts.app')

@section('title', 'Ubah Retur')

@section('content')
<div class="">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('retur.index') }}" aria-label="Kembali ke daftar retur"
                class="flex h-11 w-11 items-center justify-center rounded-[10px] border border-stone-300 bg-white text-stone-900 shadow-sm transition hover:bg-stone-50 hover:border-stone-400 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/25">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <h1 class="text-[28px] font-extrabold text-stone-900">Ubah Retur</h1>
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

    <form method="POST" action="{{ route('retur.update', $retur) }}" class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-5" novalidate>
        @csrf
        @method('PUT')

        <div class="lg:col-span-8 flex flex-col gap-5">
            <!-- Kartu 1: Informasi Retur -->
            <section class="rounded-2xl border border-stone-300 bg-white p-6 shadow-[0_4px_20px_-2px_rgb(0_0_0/0.05)]">
                <h2 class="mb-5 text-[16px] font-bold text-stone-900">Informasi Retur</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Kode Retur -->
                    <div>
                        <label class="mb-2 block text-[12px] font-semibold text-stone-900">Kode Retur</label>
                        <div class="flex items-center rounded-[10px] border border-stone-300 bg-stone-100 px-3 h-[42px]">
                            <span class="flex-1 text-[14px] font-semibold text-stone-900 tabular-nums">{{ $kode }}</span>
                        </div>
                    </div>
                    <!-- Tanggal Retur -->
                    <div>
                        <label for="tanggal" class="mb-2 block text-[12px] font-semibold text-stone-900">Tanggal Retur <span class="text-red-700">*</span></label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>
                            <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', $tanggal) }}" required
                                class="w-full rounded-[10px] border border-stone-500 bg-white pl-9 pr-3 h-[42px] text-[14px] font-semibold text-stone-900 focus:border-brand focus:ring-4 focus:ring-brand/25 focus:outline-none">
                        </div>
                    </div>
                    <!-- Kode Penjualan (readonly di edit) -->
                    <div>
                        <label class="mb-2 block text-[12px] font-semibold text-stone-900">Kode Penjualan</label>
                        <input type="hidden" name="penjualan_id" value="{{ $retur->penjualan_id }}">
                        <div class="flex items-center rounded-[10px] border border-stone-300 bg-stone-100 px-3 h-[42px]">
                            <span class="flex-1 text-[14px] font-semibold text-stone-900 tabular-nums">{{ $retur->penjualan->kode }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Kartu 2: Daftar Pakaian -->
            <section class="rounded-2xl border border-stone-300 bg-white p-6 shadow-[0_4px_20px_-2px_rgb(0_0_0/0.05)]">
                <h2 class="mb-5 text-[16px] font-bold text-stone-900">Daftar Pakaian</h2>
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
                    @foreach ($retur->detailRetur as $detail)
                        <div class="flex items-center gap-x-4 md:gap-x-6 overflow-x-auto rounded-[12px] border border-stone-300 px-3 py-4 mb-3 bg-[#EDEEEA] transition-colors item-row" data-index="{{ $loop->index }}">
                            <div class="flex w-10 shrink-0 items-center justify-center">
                                <input type="checkbox" class="item-checkbox h-[18px] w-[18px] rounded-[6px] border-stone-500 accent-[#4A5A2A] focus:ring-brand/25" data-index="{{ $loop->index }}" checked>
                            </div>
                            <div class="flex w-[260px] shrink-0 flex-col gap-0.5 min-w-0">
                                <span class="text-[14px] font-semibold text-stone-900 truncate" title="{{ $detail->detailPenjualan->pakaian->nama }}">
                                    {{ $detail->detailPenjualan->pakaian->nama }}
                                </span>
                                <span class="text-[12px] font-normal text-stone-600 tabular-nums">{{ $detail->detailPenjualan->pakaian->kode }}</span>
                            </div>
                            <div class="flex w-[140px] shrink-0 flex-col justify-center pr-6 text-[14px] font-semibold text-stone-900 tabular-nums whitespace-nowrap text-right">
                                {{ format_rupiah($detail->nominal_refund) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <input type="text" name="detail_items[{{ $loop->index }}][alasan]" value="{{ old('detail_items.' . $loop->index . '.alasan', $detail->alasan) }}" placeholder="Masukkan alasan retur..." aria-label="Alasan retur untuk {{ $detail->detailPenjualan->pakaian->nama }}"
                                       class="alasan-input w-full min-w-0 rounded-[10px] border border-stone-500 bg-white px-3 h-[38px] text-[14px] text-stone-900 placeholder:text-stone-400 focus:border-brand focus:ring-4 focus:ring-brand/25 focus:outline-none" required>
                                <input type="hidden" name="detail_items[{{ $loop->index }}][detail_penjualan_id]" value="{{ $detail->detail_penjualan_id }}" class="detail-id-hidden">
                            </div>
                        </div>
                    @endforeach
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
                            <input type="radio" name="metode_refund" value="tunai" class="peer sr-only" @checked(old('metode_refund', optional($retur->metode_refund)->value) === 'tunai')>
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
                            <input type="radio" name="metode_refund" value="ewallet" class="peer sr-only" @checked(old('metode_refund', optional($retur->metode_refund)->value) === 'ewallet')>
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
                            <input type="radio" name="metode_refund" value="bank" class="peer sr-only" @checked(old('metode_refund', optional($retur->metode_refund)->value) === 'bank')>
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
                    @php
                        $selectedItems = $retur->detailRetur;
                        $totalRefund = $selectedItems->sum('nominal_refund');
                    @endphp
                    @foreach ($selectedItems as $detail)
                        <div class="flex justify-between items-center ringkasan-item" data-index="{{ $loop->index }}">
                            <span class="text-[13px] text-stone-600 truncate min-w-0">{{ $detail->detailPenjualan->pakaian->nama }}</span>
                            <span class="text-[13px] font-semibold text-stone-900 tabular-nums whitespace-nowrap shrink-0 nominal-item">{{ format_rupiah($detail->nominal_refund) }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-stone-300 my-4"></div>

                <!-- Total Refund -->
                <div class="flex items-baseline justify-between gap-3">
                    <span class="text-[14px] font-semibold text-stone-900">Total Refund</span>
                    <span id="total-refund" class="text-[24px] font-extrabold text-stone-900 tabular-nums whitespace-nowrap min-w-0">{{ format_rupiah($totalRefund) }}</span>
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
// Data untuk kalkulasi - nominal refund per item
const itemsData = @json($retur->detailRetur->pluck('nominal_refund')->values());

function formatRupiah(value) {
    const number = Math.trunc(Number(value) || 0);
    const digits = Math.abs(number).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return 'Rp' + (number < 0 ? '-' : '') + digits;
}

function updateTotal() {
    const checkboxes = document.querySelectorAll('.item-checkbox');
    let total = 0;
    let selectedCount = 0;
    
    checkboxes.forEach((checkbox, index) => {
        if (checkbox.checked) {
            const nominal = Number(itemsData[index] || 0);
            total += Number.isFinite(nominal) ? nominal : 0;
            selectedCount++;
        }
    });
    
    // Update total display
    document.getElementById('total-refund').textContent = formatRupiah(total);
    
    // Update ringkasan items visibility
    const ringkasanItems = document.querySelectorAll('.ringkasan-item');
    ringkasanItems.forEach((item, index) => {
        const checkbox = document.querySelector(`.item-checkbox[data-index="${index}"]`);
        if (checkbox && checkbox.checked) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
}

// Sinkronkan gaya baris dan header "pilih semua" berdasarkan state checkbox
function syncRows() {
    document.querySelectorAll('.item-checkbox').forEach(checkbox => {
        const row = checkbox.closest('.item-row');
        if (checkbox.checked) {
            row.classList.add('bg-[#EDEEEA]');
            row.classList.remove('bg-white');
        } else {
            row.classList.remove('bg-[#EDEEEA]');
            row.classList.add('bg-white');
        }
    });

    const all = document.querySelectorAll('.item-checkbox');
    const header = document.getElementById('select-all');
    if (header) {
        const total = all.length;
        const checked = Array.from(all).filter(cb => cb.checked).length;
        header.checked = total > 0 && checked === total;
        header.indeterminate = checked > 0 && checked < total;
    }
}

// Setup checkbox event listeners
document.querySelectorAll('.item-checkbox').forEach((checkbox) => {
    checkbox.addEventListener('change', function() {
        updateTotal();
        syncRows();
    });
});

// Setup select all checkbox
const selectAll = document.getElementById('select-all');
if (selectAll) {
    selectAll.addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.item-checkbox');
        if (this.checked) {
            checkboxes.forEach(cb => cb.checked = true);
        } else {
            checkboxes.forEach(cb => cb.checked = false);
        }
        updateTotal();
        syncRows();
    });
}

// Ketik alasan -> otomatis centang baris tersebut
document.querySelectorAll('.alasan-input').forEach(input => {
    input.addEventListener('input', function() {
        if (this.value.length > 0) {
            const checkbox = this.closest('.item-row').querySelector('.item-checkbox');
            if (checkbox && !checkbox.checked) {
                checkbox.checked = true;
            }
        }
        updateTotal();
        syncRows();
    });
});

// Saat submit, matikan input baris yang belum dicentang supaya tidak ikut terkirim.
const returForm = document.querySelector('form[action*="retur"]');
if (returForm) {
    returForm.addEventListener('submit', function () {
        document.querySelectorAll('.item-checkbox').forEach(checkbox => {
            if (!checkbox.checked) {
                const row = checkbox.closest('.item-row');
                if (!row) return;
                const alasanInput = row.querySelector('.alasan-input');
                const hiddenInput = row.querySelector('.detail-id-hidden');
                if (alasanInput) alasanInput.disabled = true;
                if (hiddenInput) hiddenInput.disabled = true;
            }
        });
    });
}

// Inisialisasi setelah semua elemen ada di DOM.
updateTotal();
syncRows();
</script>
@endsection
