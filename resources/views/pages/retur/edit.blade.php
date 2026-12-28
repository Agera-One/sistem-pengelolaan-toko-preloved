@extends('layouts.app')

@section('title', 'Ubah Retur')

@section('content')
<div>
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="{{ route('retur.index') }}" aria-label="Kembali ke daftar retur"
                class="flex h-10 w-10 items-center justify-center rounded-xl border border-stone-300 bg-white text-stone-700 shadow-sm transition hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <h1 class="text-2xl font-semibold text-stone-900">Ubah Retur</h1>
        </div>
        <nav aria-label="Breadcrumb" class="order-first sm:order-last">
            <ol class="flex items-center gap-1.5 text-stone-500">
                <li><a href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}" class="rounded hover:underline underline-offset-2 transition hover:text-link">Dashboard</a></li>
                <li aria-hidden="true"><svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg></li>
                <li><a href="{{ route('retur.index') }}" class="rounded hover:underline underline-offset-2 transition hover:text-link">Daftar Retur</a></li>
                <li aria-hidden="true"><svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg></li>
                <li class="font-medium text-stone-900" aria-current="page">Ubah Retur</li>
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

    <form method="POST" action="{{ route('retur.update', $retur) }}" class="mt-6 space-y-6" novalidate>
        @csrf
        @method('PUT')

        <section class="rounded-xl border border-stone-300 bg-white">
            <div class="flex items-center gap-3 border-b border-stone-300 px-4 py-4">
                <h2 class="font-semibold text-stone-900">Informasi Retur</h2>
            </div>
            <div class="grid grid-cols-1 gap-5 p-4 md:grid-cols-3">
                <div>
                    <label class="mb-2 block text-stone-700">Kode Retur</label>
                    <input type="text" value="{{ $kode }}" readonly tabindex="-1"
                        class="w-full cursor-default rounded-lg border border-stone-200 bg-stone-100 px-3 py-2.5 text-stone-500 focus:outline-none">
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
                            <option value="{{ $metode->value }}" @selected(old('metode_refund', optional($retur->metode_refund)->value) === $metode->value)>{{ $metode->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="rounded-xl border border-stone-300 bg-white">
            <header class="flex items-center gap-3 border-b border-stone-300 px-4 py-3.5">
                <h2 class="font-semibold text-stone-900">Barang yang Diretur</h2>
            </header>
            <div class="overflow-x-auto">
                <table id="tabel-barang-retur" class="min-w-[700px] w-full text-left">
                    <thead class="border-b border-stone-300 bg-brand/5 text-stone-600">
                        <tr>
                            <th class="px-4 py-2 font-medium">Barang</th>
                            <th class="px-4 py-2 font-medium">Harga Jual</th>
                            <th class="px-4 py-2 font-medium">Alasan Retur</th>
                            <th class="px-4 py-2 font-medium">Pilih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($retur->detailRetur as $detail)
                            <tr>
                                <td class="px-4 py-2">{{ $detail->detailPenjualan->pakaian->kode }} — {{ $detail->detailPenjualan->pakaian->nama }}</td>
                                <td class="px-4 py-2">{{ format_rupiah($detail->nominal_refund) }}</td>
                                <td class="px-4 py-2">
                                    <textarea name="detail_items[{{ $loop->index }}][alasan]" rows="2"
                                        class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-900 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand" required>{{ old('detail_items.'.$loop->index.'.alasan', $detail->alasan) }}</textarea>
                                    <input type="hidden" name="detail_items[{{ $loop->index }}][detail_penjualan_id]" value="{{ $detail->detail_penjualan_id }}">
                                </td>
                                <td class="px-4 py-2 text-center">
                                    <input type="checkbox" class="item-checkbox h-4 w-4" checked data-index="{{ $loop->index }}">
                                </td>
                            </tr>
                        @endforeach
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
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<script>
    document.querySelectorAll('#tabel-barang-retur .item-checkbox').forEach(cb => {
        cb.addEventListener('change', function() {
            const row = this.closest('tr');
            const hidden = row.querySelector('input[type="hidden"][name$="[detail_penjualan_id]"]');
            const alasan = row.querySelector('textarea[name$="[alasan]"]');
            if (!hidden || !alasan) return;
            hidden.disabled = !this.checked;
            alasan.disabled = !this.checked;
            alasan.required = this.checked;
        });
    });
</script>
@endsection

@push('scripts')
    @vite('resources/js/daterange.js')
@endpush
