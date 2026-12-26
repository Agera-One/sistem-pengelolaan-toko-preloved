@extends('layouts.app')

@section('title', 'Tambah Retur')

@section('content')
<div>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('retur.index') }}" aria-label="Kembali ke daftar retur"
                class="flex h-10 w-10 items-center justify-center rounded-xl border border-stone-300 bg-white text-stone-700 shadow-sm transition hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <h1 class="text-2xl font-semibold text-stone-900">Tambah Retur</h1>
        </div>
        <nav aria-label="Breadcrumb" class="order-first sm:order-last">
            <ol class="flex items-center gap-1.5 text-stone-500">
                <li><a href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}" class="rounded hover:underline underline-offset-2 transition hover:text-link">Dashboard</a></li>
                <li aria-hidden="true"><svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg></li>
                <li><a href="{{ route('retur.index') }}" class="rounded hover:underline underline-offset-2 transition hover:text-link">Daftar Retur</a></li>
                <li aria-hidden="true"><svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg></li>
                <li class="font-medium text-stone-900" aria-current="page">Tambah Retur</li>
            </ol>
        </nav>
    </div>

    @if ($errors->any())
        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800" role="alert">
            <p class="font-medium">Retur belum bisa disimpan:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->unique() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('retur.store') }}" class="mt-6 space-y-6" novalidate>
        @csrf
        <section class="rounded-xl border border-stone-300 bg-white">
            <div class="flex items-center gap-3 border-b border-stone-300 px-4 py-4">
                <h2 class="font-semibold text-stone-900">Informasi Retur</h2>
            </div>
            <div class="grid grid-cols-1 gap-5 p-4 md:grid-cols-3">
                <div>
                    <label class="mb-2 block text-stone-700">Kode Retur</label>
                    <input type="text" value="{{ $kode }}" readonly tabindex="-1"
                        class="w-full cursor-default rounded-lg border border-stone-200 bg-stone-100 px-3 py-2.5 text-stone-500 focus:outline-none">
                    <p class="mt-1.5 text-xs text-stone-500">Dibuat otomatis oleh sistem.</p>
                </div>
                <div>
                    <label for="tanggal" class="mb-2 block text-stone-700">Tanggal Retur <span class="text-red-600">*</span></label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', $tanggal) }}" required
                        class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 placeholder:text-stone-400 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand @error('tanggal') border-red-400 @enderror">
                </div>
                <div>
                    <label for="penjualan_id" class="mb-2 block text-stone-700">Nota Penjualan <span class="text-red-600">*</span></label>
                    <select id="penjualan_id" name="penjualan_id" required
                        class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand @error('penjualan_id') border-red-400 @enderror">
                        <option value="">Pilih nota penjualan</option>
                        @foreach ($penjualanOptions as $p)
                            <option value="{{ $p['id'] }}" @selected(old('penjualan_id', $penjualanId) == $p['id'])>{{ $p['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-5 p-4 md:grid-cols-3">
                <div>
                    <label for="metode_refund" class="mb-2 block text-stone-700">Metode Refund</label>
                    <select id="metode_refund" name="metode_refund"
                        class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand @error('metode_refund') border-red-400 @enderror">
                        <option value="">-</option>
                        @foreach (\App\Enums\MetodePembayaran::cases() as $metode)
                            <option value="{{ $metode->value }}" @selected(old('metode_refund') === $metode->value)>{{ $metode->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-stone-300 bg-white">
            <header class="flex items-center justify-between gap-3 border-b border-stone-300 px-4 py-3.5">
                <div class="flex items-center gap-3">
                    <h2 class="font-semibold text-stone-900">Pilih Barang yang Diretur</h2>
                </div>
            </header>
            <div class="overflow-x-auto">
                <table class="min-w-[700px] w-full text-left">
                    <thead class="border-b border-stone-300 bg-brand/5 text-stone-600">
                        <tr>
                            <th class="px-4 py-2 font-medium">Barang</th>
                            <th class="px-4 py-2 font-medium">Harga Jual</th>
                            <th class="px-4 py-2 font-medium">Alasan Retur</th>
                            <th class="px-4 py-2 font-medium">Pilih</th>
                        </tr>
                    </thead>
                    <tbody id="barangs-retur">
                        <!-- Diisi lewat JS setelah penjualan dipilih. -->
                    </tbody>
                </table>
            </div>
        </section>
        <div class="flex justify-end gap-2">
            <a href="{{ route('retur.index') }}"
                class="rounded-lg border border-stone-300 bg-white px-5 py-2 text-center font-medium text-stone-700 transition hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                Batal
            </a>
            <button type="submit" id="btn-simpan"
                class="rounded-lg bg-brand px-5 py-2 font-medium text-white transition hover:bg-brand-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2 disabled:opacity-60">
                Simpan
            </button>
        </div>
    </form>
</div>

<script>
    const penjualanOptions = @json($penjualanOptions);

    function formatRupiah(value) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value);
    }

    function renderItems(penjualanId) {
        const tbody = document.getElementById('barangs-retur');
        tbody.innerHTML = '';
        const penjualan = penjualanOptions.find(p => String(p.id) === String(penjualanId));
        if (!penjualan) {
            return;
        }
        penjualan.items.forEach((item, index) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td class="px-4 py-2">${item.kode} — ${item.nama}</td>
                <td class="px-4 py-2">${formatRupiah(item.harga)}</td>
                <td class="px-4 py-2">
                    <textarea name="detail_items[${index}][alasan]" rows="2" class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand" required></textarea>
                    <input type="hidden" name="detail_items[${index}][detail_penjualan_id]" value="${item.id}">
                </td>
                <td class="px-4 py-2 text-center">
                    <input type="checkbox" class="item-checkbox h-4 w-4" data-index="${index}" checked>
                </td>
            `;
            tbody.appendChild(row);
        });

        // Toggle enabled state based on checkbox
        tbody.querySelectorAll('.item-checkbox').forEach(cb => {
            cb.addEventListener('change', function() {
                const idx = this.dataset.index;
                const hidden = tbody.querySelector(`input[name="detail_items[${idx}][detail_penjualan_id]"]`);
                const alasan = tbody.querySelector(`textarea[name="detail_items[${idx}][alasan]"]`);
                if (this.checked) {
                    hidden.disabled = false;
                    alasan.required = true;
                } else {
                    hidden.disabled = true;
                    alasan.disabled = true;
                    alasan.required = false;
                }
            });
        });
    }

    document.getElementById('penjualan_id').addEventListener('change', function() {
        renderItems(this.value);
    });

    // Initial render if old value exists
    const initialPenjualanId = document.getElementById('penjualan_id').value;
    if (initialPenjualanId) {
        renderItems(initialPenjualanId);
    }
</script>
@endsection

@push('scripts')
    @vite('resources/js/daterange.js')
@endpush
