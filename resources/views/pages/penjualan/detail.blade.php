@extends('layouts.app')

@section('title', 'Detail Penjualan')

@section('content')
    <div>
        <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('penjualan.index') }}"
                aria-label="Kembali ke daftar penjualan"
                class="flex h-10 w-10 items-center justify-center rounded-xl border border-stone-300 bg-white text-stone-700 shadow-sm transition hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                </a>
                <h1 class="text-2xl font-semibold text-stone-900">Detail Penjualan</h1>
            </div>

            <nav aria-label="Breadcrumb" class="order-first sm:order-last">
                <ol class="flex items-center gap-1.5 text-stone-500">
                    <li>
                        <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}"
                           class="rounded transition hover:text-link focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">Dashboard</a>
                    </li>
                    <li aria-hidden="true">
                        <svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m9 18 6-6-6-6" />
                        </svg>
                    </li>
                    <li>
                        <a class="rounded transition hover:text-link focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                            Penjualan
                        </a>
                    </li>
                    <li aria-hidden="true">
                        <svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg>
                    </li>
                    <li>
                        <a href="{{ route('penjualan.index') }}"
                           class="rounded transition hover:text-link focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">Daftar Penjualan</a>
                    </li>
                    <li aria-hidden="true">
                        <svg class="h-4 w-4 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg>
                    </li>
                    <li class="font-medium text-stone-900" aria-current="page">Detail Penjualan</li>
                </ol>
            </nav>
        </div>

        @if (session('error'))
            <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if (session('success'))
            <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800" role="status">
                {{ session('success') }}
            </div>
        @endif

        <div class="mt-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-semibold text-stone-900">{{ $penjualan->kode }}</h1>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium {{ $penjualan->status->badgeColor() }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ $penjualan->status->dotColor() }}"></span>
                        {{ $penjualan->status->label() }}
                    </span>
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-x-5 gap-y-1 text-stone-500">
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" /><path d="M16 2v4M8 2v4M3 10h18" />
                        </svg>
                        {{ $penjualan->tanggal->translatedFormat('d F Y') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users preview-icon">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                            <path d="M16 3.128a4 4 0 0 1 0 7.744"/>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                            <circle cx="9" cy="7" r="4"/>
                        </svg>
                        {{ $penjualan->pelanggan->nama }}
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap gap-2.5 print:hidden">
                <button type="button" onclick="window.print()"
                        class="inline-flex h-11 items-center gap-2 rounded-lg border border-stone-300 bg-white px-4 font-medium text-stone-900 transition hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 9V3h12v6" /><rect x="3" y="9" width="18" height="9" rx="2" /><path d="M7 14h10v7H7z" />
                    </svg>
                    Cetak Nota
                </button>

                <a href="" class="inline-flex h-11 items-center gap-2 rounded-lg border border-stone-300 bg-white px-4 font-medium text-stone-900 transition hover:bg-stone-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3v12" /><path d="m7 10 5 5 5-5" /><path d="M4 20h16" />
                    </svg>
                    Download
                </a>

                @if ($penjualan->status->value === 'belum bayar')
                    <a href="{{ route('penjualan.edit', $penjualan) }}"
                       class="inline-flex h-11 items-center gap-2 rounded-lg bg-brand px-4 font-medium text-white transition hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z" />
                        </svg>
                        Edit
                    </a>
                @endif
            </div>
        </div>

        <div class="mt-6 grid items-start gap-5 lg:grid-cols-3">
            <div class="space-y-5 lg:col-span-2">
                <section class="rounded-xl border border-stone-300 bg-white p-4" aria-labelledby="judul-pakaian">
                    <div class="flex items-center justify-between">
                        <h2 id="judul-pakaian" class="text-lg font-semibold text-stone-900">Daftar Pakaian</h2>
                        <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-700 ring-1 ring-inset ring-stone-300">
                            {{ $penjualan->pakaian->count() }} barang
                        </span>
                    </div>

                    <ul class="mt-3 divide-y divide-dashed divide-stone-300">
                        @foreach ($penjualan->pakaian as $pakaian)
                            <li class="flex flex-wrap items-center gap-4 py-3.5">
                                <span aria-hidden="true"
                                        class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-brand/10 text-brand">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z" />
                                    </svg>
                                </span>

                                <div class="min-w-0 flex-1 basis-56">
                                    <p class="text-xs font-medium tracking-wide text-stone-500">{{ $pakaian->kode }}</p>
                                    <p class="break-words font-semibold text-stone-900">{{ $pakaian->nama }}</p>
                                    <div class="mt-1 flex flex-wrap gap-1.5">
                                        <span class="rounded-md bg-stone-100 px-2 py-0.5 text-xs text-stone-700">Lingkar {{ $pakaian->lingkar }} cm</span>
                                        <span class="rounded-md bg-stone-100 px-2 py-0.5 text-xs text-stone-700">Panjang {{ $pakaian->panjang }} cm</span>
                                    </div>
                                </div>

                                <p class="ml-auto font-bold text-stone-900">{{ format_rupiah($pakaian->pivot->harga_jual) }}</p>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            <div class="space-y-5">
                {{-- Informasi Pelanggan --}}
                <section class="rounded-xl border border-stone-300 bg-white p-4" aria-labelledby="judul-pelanggan">
                    <h2 id="judul-pelanggan" class="font-semibold text-stone-900">Informasi Pelanggan</h2>

                    <div class="mt-4 flex items-center gap-3.5">
                        <span aria-hidden="true"
                              class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand/10 font-bold text-brand">
                            {{ $penjualan->pelanggan->inisial }}
                        </span>
                        <div class="min-w-0 space-y-1">
                            <p class="break-words font-semibold text-stone-900">{{ $penjualan->pelanggan->nama }}</p>
                            <span class="inline-block rounded-md border border-stone-200 bg-stone-100 px-2 py-0.5 font-mono text-xs text-stone-600">
                                {{ $penjualan->pelanggan->kode }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3 border-t border-stone-200 pt-4">
                        <div class="flex items-center gap-3">
                            <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-stone-200 bg-stone-50 text-stone-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs text-stone-500">Nomor Telepon</p>
                                <p class="text-sm font-semibold text-stone-900">{{ $penjualan->pelanggan->nomor_telepon }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-stone-200 bg-stone-50 text-stone-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs text-stone-500">Kabupaten/Kota</p>
                                <p class="text-sm font-semibold text-stone-900">{{ $penjualan->pelanggan->kabupaten_kota }}</p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Alamat Pengiriman --}}
                <section class="rounded-xl border border-stone-300 bg-white p-4" aria-labelledby="judul-alamat">
                    <h2 id="judul-alamat" class="font-semibold text-stone-900">Alamat Pengiriman</h2>

                    <dl class="mt-4 space-y-3 border-t border-stone-200 pt-4 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="shrink-0 text-stone-500">Alamat</dt>
                            <dd class="text-right font-semibold text-stone-900">{{ $penjualan->pelanggan->alamat }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 border-t border-stone-200 pt-3">
                            <dt class="shrink-0 text-stone-500">Kelurahan</dt>
                            <dd class="text-right font-semibold text-stone-900">{{ $penjualan->pelanggan->kelurahan }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 border-t border-stone-200 pt-3">
                            <dt class="shrink-0 text-stone-500">Kecamatan</dt>
                            <dd class="text-right font-semibold text-stone-900">{{ $penjualan->pelanggan->kecamatan }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 border-t border-stone-200 pt-3">
                            <dt class="shrink-0 text-stone-500">Kota/Kabupaten</dt>
                            <dd class="text-right font-semibold text-stone-900">{{ $penjualan->pelanggan->kabupaten_kota }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 border-t border-stone-200 pt-3">
                            <dt class="shrink-0 text-stone-500">Provinsi</dt>
                            <dd class="text-right font-semibold text-stone-900">{{ $penjualan->pelanggan->provinsi }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4 border-t border-stone-200 pt-3">
                            <dt class="shrink-0 text-stone-500">Kode Pos</dt>
                            <dd class="text-right font-semibold text-stone-900">{{ $penjualan->pelanggan->kode_pos }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- Ringkasan Penjualan --}}
                <section class="rounded-xl border border-stone-300 bg-white p-4" aria-labelledby="judul-ringkasan">
                    <div class="flex items-center gap-2.5">
                        <h2 id="judul-ringkasan" class="font-semibold text-stone-900">Ringkasan Penjualan</h2>
                    </div>

                    <div class="mt-4 flex items-center justify-between text-sm">
                        <span class="inline-flex items-center gap-2 text-stone-500">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 5v14" /><path d="M8 5v14" /><path d="M12 5v14" /><path d="M17 5v14" /><path d="M21 5v14" />
                            </svg>
                            Kode Penjualan
                        </span>
                        <span class="font-mono font-semibold text-stone-900">{{ $penjualan->kode }}</span>
                    </div>

                    <div class="mt-3 flex items-center justify-between border-t border-stone-200 pt-3 text-sm">
                        <span class="inline-flex items-center gap-2 text-stone-500">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="18" rx="2" /><path d="M16 2v4M8 2v4M3 10h18" />
                            </svg>
                            Tanggal Penjualan
                        </span>
                        <span class="font-semibold text-stone-900">{{ $penjualan->tanggal->translatedFormat('d F Y') }}</span>
                    </div>

                    <div class="mt-3 flex items-center justify-between border-t border-stone-200 pt-3 text-sm">
                        <span class="text-stone-500">Subtotal</span>
                        <span class="font-semibold text-stone-900">{{ format_rupiah($penjualan->subtotal) }}</span>
                    </div>

                    <div class="mt-3 flex items-center justify-between border-t border-stone-200 pt-3 text-sm">
                        <span class="text-stone-500">Ongkos Kirim</span>
                        <span class="font-semibold text-stone-900">{{ format_rupiah($penjualan->ongkir) }}</span>
                    </div>

                    <div class="mt-3 flex items-center justify-between rounded-lg border border-stone-200 border-l-4 border-l-brand bg-stone-50 px-4 py-3">
                        <span class="text-sm text-stone-600">Total Tagihan</span>
                        <span class="text-xl font-bold text-stone-900">
                            {{ format_rupiah($penjualan->total) }}
                        </span>
                    </div>
                </section>

                {{-- Informasi Pembayaran --}}
                @if ($sudahBayar && $pembayaran)
                    <section class="rounded-2xl border border-stone-300 bg-white p-4" aria-labelledby="judul-pembayaran">
                        <div class="flex items-center justify-between">
                            <h2 id="judul-pembayaran" class="font-semibold text-stone-900">Informasi Pembayaran</h2>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium {{ $penjualan->status->badgeColor() }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $penjualan->status->dotColor() }}"></span>
                                {{ $penjualan->status->label() }}
                            </span>
                        </div>

                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="flex items-center justify-between">
                                <dt class="text-stone-500">Kode Pembayaran</dt>
                                <dd class="font-mono font-semibold text-stone-900">{{ $pembayaran->kode }}</dd>
                            </div>
                            <div class="flex items-center justify-between border-t border-stone-200 pt-3">
                                <dt class="text-stone-500">Tanggal Bayar</dt>
                                <dd class="font-semibold text-stone-900">{{ ($pembayaran->tanggal)->translatedFormat('d F Y') }}</dd>
                            </div>
                            <div class="flex items-center justify-between border-t border-stone-200 pt-3">
                                <dt class="text-stone-500">Metode Pembayaran</dt>
                                <dd>
                                    <span class="inline-flex items-center gap-1.5 rounded-md border border-stone-200 bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-800">
                                        {{ $pembayaran->metode_pembayaran->logo() }}
                                        {{ $pembayaran->metode_pembayaran->label() }}
                                    </span>
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-4 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3">
                            <span class="inline-flex items-center gap-2 text-sm font-semibold text-emerald-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10" /><path d="m9 12 2 2 4-4" />
                                </svg>
                                Nominal Pembayaran
                            </span>
                            <span class="text-lg font-bold text-emerald-700">{{ format_rupiah($pembayaran->nominal) }}</span>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>
@endsection
