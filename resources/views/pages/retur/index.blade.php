@extends('layouts.app')

@section('title', 'Daftar Retur')

@section('content')
    <div>
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-stone-900">Daftar Retur</h1>
            </div>

            <nav aria-label="Breadcrumb" class="order-first sm:order-last">
                <ol class="flex items-center gap-1.5 text-stone-500">
                    <li>
                        <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}"
                           class="rounded hover:underline underline-offset-2 transition hover:text-link focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                            Dashboard
                        </a>
                    </li>
                    <li aria-hidden="true">
                        <svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m9 18 6-6-6-6" />
                        </svg>
                    </li>
                    <li>
                        <a class="rounded hover:underline underline-offset-2 transition hover:text-link focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                            Retur
                        </a>
                    </li>
                    <li aria-hidden="true">
                        <svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m9 18 6-6-6-6" />
                        </svg>
                    </li>
                    <li class="font-medium text-stone-900" aria-current="page">Daftar Retur</li>
                </ol>
            </nav>
        </div>

        @if (session('success'))
            <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800" role="alert">
                {{ session('success') }}
            </div>
        @endif

        <div class="mt-6 overflow-hidden rounded-xl border border-stone-300 bg-white">
            <div class="flex flex-col gap-3 border-b border-stone-300 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                    <form method="GET" action="{{ route('retur.index') }}" class="relative w-full sm:max-w-sm">
                        <input type="hidden" name="penjualan_id" value="{{ request('penjualan_id') }}">
                        <input type="hidden" name="metode_refund" value="{{ request('metode_refund') }}">
                        <input type="hidden" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}">
                        <input type="hidden" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}">

                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                        <label for="q" class="sr-only">Cari retur</label>
                        <input type="search" id="q" name="q" value="{{ request('q') }}"
                            placeholder="Cari kode retur atau nomor nota"
                            class="w-full rounded-lg border border-stone-300 bg-white py-2 pl-9 pr-3 text-stone-900 placeholder:text-stone-400 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand">
                    </form>

                    <form method="GET" action="{{ route('retur.index') }}" class="w-full sm:w-48">
                        <input type="hidden" name="q" value="{{ request('q') }}">
                        <input type="hidden" name="penjualan_id" value="{{ request('penjualan_id') }}">
                        <input type="hidden" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}">
                        <input type="hidden" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}">

                        <select name="metode_refund" onchange="this.form.submit()"
                            class="w-full rounded-lg border border-stone-300 bg-white py-2 px-3 text-stone-900 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand">
                            <option value="">Semua Metode</option>
                            @foreach ($metodeRefunds as $metode)
                                <option value="{{ $metode->value }}" {{ request('metode_refund') === $metode->value ? 'selected' : '' }}>
                                    {{ $metode->label() }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    <form method="GET" action="{{ route('retur.index') }}">
                        <input type="hidden" name="q" value="{{ request('q') }}">
                        <input type="hidden" name="penjualan_id" value="{{ request('penjualan_id') }}">
                        <input type="hidden" name="metode_refund" value="{{ request('metode_refund') }}">

                        <x-daterange
                            name-start="tanggal_mulai"
                            name-end="tanggal_selesai"
                            :start="request('tanggal_mulai')"
                            :end="request('tanggal_selesai')"
                        />
                    </form>

                    <a href="{{ route('retur.index') }}"
                    class="rounded-lg border border-stone-300 bg-white px-4 py-2 text-center font-medium text-stone-700 transition hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                        Reset
                    </a>
                </div>

                <a href="{{ route('retur.create') }}">
                    <button type="button"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand px-4 py-2 font-medium text-white transition hover:bg-brand-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        Tambah Retur
                    </button>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <thead class="bg-brand/5 text-stone-600 border-b border-stone-300">
                        <tr>
                            <th scope="col" class="w-16 px-4 py-3 font-medium">No</th>
                            <th scope="col" class="px-4 py-3 font-medium">Kode Retur</th>
                            <th scope="col" class="px-4 py-3 font-medium">Penjualan</th>
                            <th scope="col" class="px-4 py-3 font-medium">Pelanggan</th>
                            <th scope="col" class="px-4 py-3 font-medium">Tanggal Retur</th>
                            <th scope="col" class="px-4 py-3 font-medium">Total Refund</th>
                            <th scope="col" class="px-4 py-3 font-medium">Metode Refund</th>
                            <th scope="col" class="px-4 py-3 text-center font-medium">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-stone-300">
                        @forelse ($retur as $r)
                            <tr class="transition hover:bg-stone-50/70">
                                <td class="px-4 py-3.5 text-stone-500">
                                    {{ $retur->firstItem() + $loop->index }}
                                </td>

                                <td class="px-4 py-3.5 font-medium text-stone-700">
                                    {{ $r->kode }}
                                </td>

                                <td class="px-4 py-3.5 font-medium text-stone-700">
                                    {{ $r->penjualan->kode }}
                                </td>

                                <td class="px-4 py-3.5 font-medium text-stone-900">
                                    {{ $r->penjualan->pelanggan->nama }}
                                </td>

                                <td class="px-4 py-3.5 text-stone-700">
                                    {{ $r->tanggal->translatedFormat('d F Y') }}
                                </td>

                                <td class="px-4 py-3.5 text-stone-700">
                                    {{ format_rupiah($r->total_refund) }}
                                </td>

                                <td class="px-4 py-3.5">
                                    @if ($r->metode_refund)
                                        <x-metode-pembayaran-badge :metode="$r->metode_refund" />
                                    @else
                                        <span class="text-stone-500">-</span>
                                    @endif
                                </td>

                                <td class="px-4 py-3.5 text-center">
                                    <button type="button"
                                            data-menu-toggle="menu-retur-{{ $r->getKey() }}"
                                            aria-haspopup="menu"
                                            aria-expanded="false"
                                            aria-label="Aksi untuk {{ $r->kode }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-md text-stone-500 transition hover:bg-stone-100 hover:text-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <circle cx="12" cy="5" r="1.75" />
                                            <circle cx="12" cy="12" r="1.75" />
                                            <circle cx="12" cy="19" r="1.75" />
                                        </svg>
                                    </button>

                                    <div id="menu-retur-{{ $r->getKey() }}" role="menu" hidden class="fixed z-50 w-44 rounded-lg border border-stone-300 bg-white p-1 text-left shadow-lg">
                                        <a href="{{ route('retur.show', $r) }}" role="menuitem" class="flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-stone-700 transition hover:bg-brand/10 hover:text-brand focus:bg-brand/10 focus:outline-none">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                            Detail
                                        </a>

                                        @if (! $r->hasResoldItems())
                                            <a href="{{ route('retur.edit', $r) }}" role="menuitem" class="flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-stone-700 transition hover:bg-brand/10 hover:text-brand focus:bg-brand/10 focus:outline-none">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M12 20h9" />
                                                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z" />
                                                </svg>
                                                Ubah
                                            </a>

                                            <form action="{{ route('retur.destroy', $r) }}" method="POST"
                                                data-confirm="Hapus retur {{ $r->kode }}? Data yang dihapus tidak bisa dikembalikan.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        role="menuitem"
                                                        class="flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-red-600 transition hover:bg-red-50 focus:bg-red-50 focus:outline-none">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M3 6h18" />
                                                        <path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2" />
                                                        <path d="M19 6l-1 14a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1L5 6" />
                                                        <path d="M10 11v6M14 11v6" />
                                                    </svg>
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="px-4 py-16 text-center" colspan="8">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-brand/10 text-brand">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-cart preview-icon">
                                                <path d="m2.05 2.05 1.099-.028a1 1 0 0 1 1.008.815l2.69 14.347A1 1 0 0 0 7.83 18H18"/>
                                                <path d="M4.563 5h16.435a1 1 0 0 1 .981 1.204l-1.026 6.226A2 2 0 0 1 18.962 14H6.25"/>
                                                <circle cx="18" cy="20" r="2"/>
                                                <circle cx="8" cy="20" r="2"/>
                                            </svg>
                                        </span>

                                        @if (request()->filled('q') || request()->filled('tanggal_mulai'))
                                            <p class="mt-4 font-medium text-stone-900">Retur tidak ditemukan</p>
                                            <p class="mt-1 text-stone-500">
                                                Tidak ada hasil untuk filter yang dipilih. Coba ubah kata kunci atau rentang tanggal.
                                            </p>
                                        @else
                                            <p class="mt-4 font-medium text-stone-900">Belum ada retur</p>
                                            <p class="mt-1 text-stone-500">
                                                Tambahkan retur pertama Anda untuk mulai mencatat pengembalian pakaian.
                                            </p>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$retur" />
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/daterange.js')
@endpush
