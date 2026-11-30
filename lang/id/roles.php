<?php

// Teks tampilan per peran. Nama peran resmi dan izinnya tetap di config/aramu_permissions.php.

return [
    'manajer' => [
        'short' => 'Manajer',
        'initials' => 'MJ',
        'description' => 'Menyetujui dan membatalkan dokumen, melihat semua modul, dashboard, dan laporan.',
        'intro' => 'Anda menyetujui dokumen penting, membatalkan dokumen final bila perlu, dan bisa melihat semua modul.',
    ],
    'pengadaan' => [
        'short' => 'Pengadaan',
        'initials' => 'PG',
        'description' => 'Membuat Purchase Order bahan baku dan kemasan ke pemasok.',
        'intro' => 'Anda menyiapkan Purchase Order yang baru berlaku setelah disetujui Manajer.',
    ],
    'gudang' => [
        'short' => 'Gudang',
        'initials' => 'GD',
        'description' => 'Mencatat penerimaan barang, surat jalan, stok per bets, dan opname.',
        'intro' => 'Anda mencatat barang masuk dan keluar per bets, dan Surat Jalan memilih bets dengan urutan FEFO.',
    ],
    'produksi' => [
        'short' => 'Produksi',
        'initials' => 'PR',
        'description' => 'Mengelola BoM, perintah produksi, dan hasil produksi per bets.',
        'intro' => 'Anda membuat perintah dan hasil produksi, dan bets baru berstatus karantina sampai lulus QC.',
    ],
    'qc' => [
        'short' => 'QC',
        'initials' => 'QC',
        'description' => 'Memeriksa bets hasil produksi dan melepasnya dari karantina.',
        'intro' => 'Anda memeriksa bets hasil produksi, dan hanya bets yang lulus yang boleh dikirim ke pelanggan.',
    ],
    'penjualan' => [
        'short' => 'Penjualan',
        'initials' => 'PJ',
        'description' => 'Membuat Sales Order untuk distributor, toko, dan pelanggan.',
        'intro' => 'Anda membuat Sales Order, sementara pengiriman diurus Gudang dan faktur diurus Keuangan.',
    ],
    'keuangan' => [
        'short' => 'Keuangan',
        'initials' => 'KU',
        'description' => 'Tagihan pemasok, pembayaran, faktur, penerimaan kas, dan laporan.',
        'intro' => 'Anda mengurus tagihan pemasok, pembayaran, faktur, penerimaan kas, dan laporan keuangan.',
    ],
    'admin' => [
        'short' => 'Admin',
        'initials' => 'AD',
        'description' => 'Mengelola pengguna, peran, dan data master, tanpa membuat transaksi.',
        'intro' => 'Anda mengelola pengguna, peran, dan data master, tanpa membuat transaksi.',
    ],
];
