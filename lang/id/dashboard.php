<?php

return [
    'kartu' => [
        'penjualan' => [
            'label' => 'Penjualan Bulan Ini',
            'keterangan' => 'Total nilai nota penjualan bulan ini, termasuk ongkir.',
        ],
        'pemasukan' => [
            'label' => 'Pemasukan Bulan Ini',
            'keterangan' => 'Total pembayaran penjualan yang diterima bulan ini.',
        ],
        'pengeluaran' => [
            'label' => 'Pengeluaran Bulan Ini',
            'keterangan' => 'Bayar supplier, refund retur, dan ongkir bulan ini.',
        ],
        'laba' => [
            'label' => 'Laba Bulan Ini',
            'keterangan' => 'Belum termasuk biaya operasional.',
        ],
        'pakaian_tersedia' => [
            'label' => 'Pakaian Tersedia',
            'nilai' => ':jumlah pakaian',
            'keterangan' => 'Jumlah pakaian berstatus Tersedia saat ini.',
        ],
        'tagihan' => [
            'label' => 'Tagihan Belum Dibayar',
            'keterangan' => 'Piutang pelanggan :piutang, utang supplier :utang.',
        ],
    ],
];
