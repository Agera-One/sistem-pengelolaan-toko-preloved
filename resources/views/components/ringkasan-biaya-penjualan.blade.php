@props([
    'subtotal' => 0,
    'jumlahBarang' => 0,
    'ongkir' => '',
])

@php
    $ongkirNominal = (int) preg_replace('/\D+/', '', (string) old('ongkir', $ongkir));
    $nilaiTotal = (int) $subtotal + $ongkirNominal;
@endphp

<div class="flex justify-end">
    <section aria-labelledby="judul-ringkasan-biaya" class="w-full rounded-xl border border-stone-300 bg-white p-4 sm:max-w-sm">
        <h2 id="judul-ringkasan-biaya" class="font-semibold text-stone-900">Ringkasan Penjualan</h2>

        <dl class="mt-4 text-base">
            <div class="flex items-baseline justify-between gap-4">
                <dt class="shrink-0 text-stone-600">Subtotal (<span id="ringkasan-jumlah-barang">{{ $jumlahBarang }}</span> barang)</dt>
                <dd id="ringkasan-subtotal" class="min-w-0 flex-1 break-all text-right font-semibold text-stone-900 tabular-nums">{{ format_rupiah((int) $subtotal) }}</dd>
            </div>

            <div class="mt-3 flex items-center justify-between gap-3">
                <dt class="shrink-0">
                    <label for="ongkir" class="text-stone-600">Ongkir <span class="text-red-500" aria-hidden="true">*</span></label>
                </dt>
                <dd class="w-52 max-w-[65%] min-w-0">
                    <div data-wrap-for="ongkir"
                         class="flex items-center gap-2 rounded-lg border border-stone-300 bg-white px-3 focus-within:border-brand focus-within:ring-1 focus-within:ring-brand aria-invalid:border-red-400 aria-invalid:focus-within:border-red-500 aria-invalid:focus-within:ring-red-500 @error('ongkir') border-red-400 @enderror">
                        <span class="shrink-0 select-none text-stone-500">Rp</span>
                        <input type="text" inputmode="numeric" id="ongkir" name="ongkir" data-money data-max="999999999" maxlength="11" placeholder="0"
                               value="{{ old('ongkir', $ongkir) }}" required
                               class="min-w-0 flex-1 border-0 bg-transparent px-0 py-1.5 text-right text-stone-900 tabular-nums placeholder:text-stone-400 focus:outline-none focus:ring-0">
                    </div>
                </dd>
            </div>

            @error('ongkir')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
            <p class="mt-1.5 hidden text-xs text-red-600" data-error-for="ongkir"></p>

            <div class="mt-3 flex items-baseline justify-between gap-4 border-t border-stone-200 pt-3">
                <dt class="shrink-0 font-semibold text-stone-900">Total</dt>
                <dd id="ringkasan-total" class="min-w-0 flex-1 break-all text-right text-xl font-bold leading-tight tracking-tight text-brand tabular-nums sm:text-2xl">{{ format_rupiah($nilaiTotal) }}</dd>
            </div>
        </dl>
    </section>
</div>
