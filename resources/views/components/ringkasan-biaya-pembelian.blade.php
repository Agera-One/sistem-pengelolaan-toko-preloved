@props([
    'subtotal' => 0,
])

<div class="flex justify-end">
    <section aria-labelledby="judul-ringkasan-biaya" class="w-full rounded-xl border border-stone-300 bg-white p-4 sm:max-w-sm">
        <h2 id="judul-ringkasan-biaya" class="font-semibold text-stone-900">Ringkasan Penjualan</h2>

        <dl class="mt-4 text-base">
            <div class="flex items-baseline justify-between gap-4">
                <dt class="text-stone-600">Subtotal</dt>
                <dd id="ringkasan-subtotal" class="font-semibold text-stone-900 tabular-nums">{{ format_rupiah((int) $subtotal) }}</dd>
            </div>

            <div class="mt-3 flex items-baseline justify-between gap-4 border-t border-stone-200 pt-3">
                <dt class="font-semibold text-stone-900">Total</dt>
                <dd id="ringkasan-total" class="text-2xl font-bold leading-tight tracking-tight text-brand tabular-nums sm:text-3xl">{{ format_rupiah((int) $subtotal) }}</dd>
            </div>
        </dl>
    </section>
</div>
