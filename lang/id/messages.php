<?php

return [
    'flash' => [
        'pakaian' => [
            'diperbarui' => 'Data pakaian berhasil di perbarui',
            'dihapus' => 'Data pakaian berhasil di hapus',
        ],
        'pelanggan' => [
            'ditambahkan' => 'Data pelanggan berhasil di tambahkan',
            'diperbarui' => 'Data pelanggan berhasil di perbarui',
            'dihapus' => 'Data pelanggan berhasil di hapus',
        ],
        'supplier' => [
            'ditambahkan' => 'Data supplier berhasil di tambahkan',
            'diperbarui' => 'Data supplier berhasil di perbarui',
            'dihapus' => 'Data supplier berhasil di hapus',
        ],
        'pembelian' => [
            'ditambahkan' => 'Data pembelian berhasil di tambahkan',
            'diperbarui' => 'Data pembelian berhasil di perbarui',
        ],
        'penjualan' => [
            'ditambahkan' => 'Data penjualan berhasil di tambahkan',
            'diperbarui' => 'Data penjualan berhasil di perbarui',
            'dihapus' => 'Data penjualan berhasil di hapus',
        ],
        'retur' => [
            'ditambahkan' => 'Data retur berhasil ditambahkan',
            'diperbarui' => 'Data retur berhasil diperbarui',
            'dihapus' => 'Data retur berhasil dihapus',
        ],
    ],
    'layanan' => [
        'pakaian' => [
            'tidak_bisa_dihapus' => 'Pakaian tidak dapat dihapus karena sudah memiliki riwayat penjualan.',
            'tidak_valid' => 'Pakaian tidak valid.',
        ],
        'pelanggan' => [
            'tidak_bisa_dihapus' => 'Pelanggan tidak dapat dihapus karena memiliki riwayat penjualan.',
        ],
        'supplier' => [
            'tidak_bisa_dihapus' => 'Supplier tidak dapat dihapus karena memiliki riwayat pembelian.',
        ],
        'pembelian' => [
            'tidak_bisa_dihapus' => 'Pembelian tidak dapat dihapus karena masih memiliki pakaian atau pembayaran.',
        ],
        'penjualan' => [
            'tidak_bisa_dihapus' => 'Penjualan ini tidak dapat dihapus karena sudah ada retur yang terkait.',
        ],
        'pembayaran_penjualan' => [
            'tidak_bisa_dihapus' => 'Pembayaran tidak dapat dihapus karena penjualannya sudah memiliki retur.',
        ],
        'retur' => [
            'belum_bayar' => 'Retur hanya dapat dibuat untuk penjualan yang sudah dibayar.',
            'sudah_ada' => 'Penjualan ini sudah memiliki retur.',
            'sudah_dijual_kembali' => 'Retur tidak dapat diubah atau dihapus karena pakaian sudah dijual kembali.',
            'bukan_bagian_penjualan' => 'Ada pakaian yang bukan bagian dari penjualan tersebut.',
            'sudah_diretur' => 'Ada pakaian yang sudah diretur sebelumnya.',
            'sebelum_penjualan' => 'Tanggal retur tidak boleh sebelum tanggal penjualan.',
            'sebelum_pembayaran' => 'Tanggal retur tidak boleh sebelum tanggal pembayaran.',
            'maksimal_lima_hari' => 'Tanggal retur maksimal lima hari setelah tanggal penjualan dan tidak boleh melebihi hari ini.',
            'nominal_immutable' => 'Kolom nominal_refund bersifat immutable dan tidak dapat diubah setelah record dibuat.',
        ],
    ],
    'validasi' => [
        'pakaian' => [
            'nama.required' => 'Nama pakaian wajib diisi.',
            'nama.max' => 'Nama pakaian maksimal 255 karakter.',
            'lingkar.required' => 'Lingkar wajib diisi.',
            'lingkar.numeric' => 'Lingkar harus berbentuk angka.',
            'panjang.required' => 'Panjang wajib diisi.',
            'panjang.numeric' => 'Panjang harus berbentuk angka.',
            'kategori.required' => 'Kategori wajib diisi.',
            'kategori.enum' => 'Kategori pakaian tidak valid.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_jual.numeric' => 'Harga jual harus berbentuk angka.',
        ],
        'pelanggan' => [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 255 karakter.',
            'alamat.required' => 'Alamat lengkap wajib diisi.',
            'nomor_telepon.required' => 'Nomor telepon wajib diisi.',
            'nomor_telepon.max' => 'Nomor telepon maksimal 15 karakter.',
            'nomor_telepon.unique' => 'Nomor telepon tidak boleh sama.',
        ],
        'supplier' => [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 255 karakter.',
            'kabupaten_kota.required' => 'kabupaten atau kota wajib diisi.',
            'kabupaten_kota.max' => 'kabupaten atau kota maksimal 255 karakter.',
            'nomor_telepon.required' => 'Nomor telepon wajib diisi.',
            'nomor_telepon.max' => 'Nomor telepon maksimal 15 karakter.',
            'nomor_telepon.unique' => 'Nomor telepon tidak boleh sama.',
        ],
        'pembayaran' => [
            'required' => ':transaksi wajib dipilih',
            'exists' => 'Data :transaksi_lower tidak ditemukan.',
            'unique' => ':transaksi ini sudah memiliki data pembayaran.',
            'tanggal_required' => 'Tanggal bayar wajib diisi.',
            'tanggal_date' => 'Format tanggal tidak valid.',
            'metode_required' => 'Pilih metode pembayaran.',
            'metode_enum' => 'Metode pembayaran harus tunai, e-wallet, atau bank.',
        ],
        'penjualan' => [
            'tanggal.required' => 'Tanggal penjualan wajib diisi.',
            'pelanggan_id.required' => 'Pelanggan wajib dipilih.',
            'ongkir.max' => 'Ongkir maksimal Rp999.999.999.',
            'items.required' => 'Tambahkan minimal satu pakaian.',
            'items.min' => 'Tambahkan minimal satu pakaian.',
            'items.*.pakaian_id.required' => 'Pilih pakaian pada setiap baris.',
            'items.*.pakaian_id.distinct' => 'Ada pakaian yang dipilih lebih dari satu kali.',
            'items.*.harga_jual.required' => 'Harga jual wajib diisi.',
            'items.*.harga_jual.min' => 'Harga jual harus lebih dari 0.',
            'items.*.harga_jual.max' => 'Harga jual maksimal Rp999.999.999.',
        ],
        'retur' => [
            'penjualan_id.required' => 'Kode Penjualan wajib dipilih.',
            'penjualan_id.exists' => 'Penjualan tidak valid.',
            'tanggal.required' => 'Tanggal retur wajib diisi.',
            'detail_items.required' => 'Tambahkan minimal satu item retur.',
            'detail_items.min' => 'Tambahkan minimal satu item retur.',
            'detail_items.*.detail_penjualan_id.required' => 'Detail penjualan wajib dipilih.',
            'detail_items.*.detail_penjualan_id.distinct' => 'Ada item yang dipilih lebih dari satu kali.',
            'detail_items.*.alasan.required' => 'Alasan retur wajib diisi.',
            'detail_items.*.alasan.max' => 'Alasan retur maksimal 255 karakter.',
            'metode_refund.required' => 'Metode refund wajib dipilih.',
            'metode_refund.enum' => 'Metode refund tidak valid.',
        ],
    ],
];
