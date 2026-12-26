@props(['label', 'nilai', 'keterangan', 'url'])

<a href="{{ $url }}"
   @class([
       'group flex flex-col rounded-xl border border-stone-300 bg-white p-5 shadow-sm transition duration-200 ease-in-out hover:border-brand hover:bg-brand/5 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand/40',
   ])>
    <span class="text-base font-medium text-stone-600">{{ $label }}</span>
    <span class="mt-2 text-3xl font-bold leading-tight tabular-nums text-stone-900">{{ $nilai }}</span>
    <span class="mt-2 text-base text-stone-600">{{ $keterangan }}</span>
    <span class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-brand">
        Buka laporan terkait
        <svg class="h-4 w-4 transition group-hover:translate-x-0.5 motion-reduce:transition-none"
             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
    </span>
</a>
