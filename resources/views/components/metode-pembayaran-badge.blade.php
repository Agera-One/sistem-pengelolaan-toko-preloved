@props(['metode' => null])

@php
    $metodeEnum = $metode instanceof \App\Enums\MetodePembayaran
        ? $metode
        : (filled($metode) ? \App\Enums\MetodePembayaran::tryFrom((string) $metode) : null);
@endphp

@if ($metodeEnum)
    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md border border-stone-200 bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-800 [&>svg]:h-3.5 [&>svg]:w-3.5 [&>svg]:shrink-0">
        <x-metode-pembayaran-icon :metode="$metodeEnum" />
        {{ $metodeEnum->label() }}
    </span>
@elseif (filled($metode))
    <span class="text-stone-700">{{ $metode }}</span>
@else
    <span class="text-stone-400">-</span>
@endif
