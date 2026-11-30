<?php

namespace App\Prototype;

/**
 * Data simulasi prototipe, dipindah dari docs/prototype/Main.v2.dc.html.
 * Semua nama pihak, harga, resep, dan hasil uji adalah contoh, bukan data mitra.
 * Kelas ini dibuang setelah master data dan dokumen tersimpan di database (M1 sampai M3).
 */
class SimulationData
{
    /** Tanggal "hari ini" di dunia simulasi, supaya sisa umur bets tidak berubah setiap hari. */
    public const TODAY = '2026-11-23';

    public const ROLES = [
        'manajer' => ['short' => 'Manajer', 'initials' => 'MJ', 'description' => 'Menyetujui dan membatalkan dokumen, melihat semua modul, dashboard, dan laporan.', 'intro' => 'Anda menyetujui dokumen penting dan membatalkan dokumen final bila perlu. Semua modul terbuka untuk dilihat.'],
        'pengadaan' => ['short' => 'Pengadaan', 'initials' => 'PG', 'description' => 'Membuat Purchase Order bahan baku dan kemasan ke pemasok.', 'intro' => 'Anda menyiapkan Purchase Order. PO baru berlaku setelah disetujui Manajer.'],
        'gudang' => ['short' => 'Gudang', 'initials' => 'GD', 'description' => 'Mencatat penerimaan barang, surat jalan, stok per bets, dan opname.', 'intro' => 'Anda mencatat barang masuk dan keluar per bets. Surat Jalan memilih bets dengan FEFO.'],
        'produksi' => ['short' => 'Produksi', 'initials' => 'PR', 'description' => 'Mengelola BoM, perintah produksi, dan hasil produksi per bets.', 'intro' => 'Anda membuat perintah dan hasil produksi. Bets baru berstatus karantina sampai lulus QC.'],
        'qc' => ['short' => 'QC', 'initials' => 'QC', 'description' => 'Memeriksa bets hasil produksi dan melepasnya dari karantina.', 'intro' => 'Anda memeriksa bets hasil produksi. Bets yang lulus baru boleh dikirim ke pelanggan.'],
        'penjualan' => ['short' => 'Penjualan', 'initials' => 'PJ', 'description' => 'Membuat Sales Order untuk distributor, toko, dan pelanggan.', 'intro' => 'Anda membuat Sales Order. Pengiriman diurus Gudang, faktur diurus Keuangan.'],
        'keuangan' => ['short' => 'Keuangan', 'initials' => 'KU', 'description' => 'Tagihan pemasok, pembayaran, faktur, penerimaan kas, dan laporan.', 'intro' => 'Anda mengurus tagihan, pembayaran, faktur, dan laporan. Jurnal terbentuk otomatis dari dokumen.'],
        'admin' => ['short' => 'Admin', 'initials' => 'AD', 'description' => 'Mengelola pengguna, peran, dan data master. Tidak membuat transaksi.', 'intro' => 'Anda mengelola pengguna, peran, dan data master. Admin tidak membuat transaksi.'],
    ];

    public const ACCOUNTS = [
        '1101' => 'Kas',
        '1102' => 'Bank',
        '1201' => 'Piutang Usaha',
        '1301' => 'Persediaan Bahan Baku dan Kemasan',
        '1302' => 'Persediaan Barang Jadi',
        '1401' => 'PPN Masukan',
        '2101' => 'Hutang Usaha',
        '2102' => 'Barang Diterima Belum Ditagih',
        '2201' => 'PPN Keluaran',
        '3101' => 'Modal',
        '4101' => 'Penjualan',
        '5101' => 'Harga Pokok Penjualan',
        '5201' => 'Selisih Persediaan',
    ];

    /** cost = biaya rata-rata per satuan, price = harga jual, life = masa simpan (bulan). */
    public const ITEMS = [
        'RM-JAHE' => ['name' => 'Jahe merah', 'unit' => 'kg', 'warehouse' => 'Gudang Bahan', 'cost' => 28000],
        'RM-SERAI' => ['name' => 'Serai', 'unit' => 'kg', 'warehouse' => 'Gudang Bahan', 'cost' => 12000],
        'RM-KUNYIT' => ['name' => 'Kunyit', 'unit' => 'kg', 'warehouse' => 'Gudang Bahan', 'cost' => 15000],
        'RM-LEMON' => ['name' => 'Lemon', 'unit' => 'kg', 'warehouse' => 'Gudang Bahan', 'cost' => 25000],
        'RM-GULA' => ['name' => 'Gula kelapa', 'unit' => 'kg', 'warehouse' => 'Gudang Bahan', 'cost' => 32000],
        'PK-SACH' => ['name' => 'Sachet 100 ml', 'unit' => 'pcs', 'warehouse' => 'Gudang Bahan', 'cost' => 350],
        'PK-BOX5' => ['name' => 'Kotak isi 5 sachet', 'unit' => 'pcs', 'warehouse' => 'Gudang Bahan', 'cost' => 1200],
        'FG-RTD-WJ' => ['name' => 'Wedang Jahe RTD 5x100 ml', 'unit' => 'box', 'warehouse' => 'Gudang Barang Jadi', 'cost' => 7090, 'price' => 25000, 'finished' => true, 'life' => 12],
        'FG-BRW-SL' => ['name' => 'Sereh Lemon Brew 250 ml', 'unit' => 'botol', 'warehouse' => 'Gudang Barang Jadi', 'cost' => 21400, 'price' => 55000, 'finished' => true, 'life' => 24],
        'FG-PST-EE' => ['name' => 'Empon-Empon Pasta 150 g', 'unit' => 'jar', 'warehouse' => 'Gudang Barang Jadi', 'cost' => 24500, 'price' => 60000, 'finished' => true, 'life' => 36],
        'FG-TSN-RS' => ['name' => 'Rosella Sereh Tisane 20 bags', 'unit' => 'box', 'warehouse' => 'Gudang Barang Jadi', 'cost' => 17000, 'price' => 40000, 'finished' => true, 'life' => 36],
    ];

    /** Saldo awal per bets: [item, bets, kedaluwarsa, qty]. */
    public const OPENING_STOCK = [
        ['RM-JAHE', 'RM-JM-2610-01', '2027-04-10', 20],
        ['RM-SERAI', 'RM-SR-2610-01', '2027-01-08', 15],
        ['RM-LEMON', 'RM-LM-2611-01', '2026-12-20', 12],
        ['RM-GULA', 'RM-GK-2609-01', '2027-09-01', 10],
        ['PK-SACH', 'PK-SC-2609-01', null, 6000],
        ['PK-BOX5', 'PK-BX-2609-01', null, 1200],
        ['FG-RTD-WJ', 'WJR-260910-A', '2027-09-10', 40],
        ['FG-RTD-WJ', 'WJR-261015-B', '2027-10-15', 300],
        ['FG-BRW-SL', 'SLB-260912-A', '2028-09-12', 150],
        ['FG-PST-EE', 'EEP-260805-A', '2029-08-05', 80],
        ['FG-TSN-RS', 'RST-260801-A', '2029-08-01', 250],
    ];

    public const OPENING_CASH = ['1101' => 2000000, '1102' => 50000000];

    public const QC_TEMPLATE = [
        ['parameter' => 'pH', 'standard' => '3,8 sampai 4,4', 'result' => '4,1'],
        ['parameter' => 'Total padatan terlarut', 'standard' => '12 sampai 14 °Brix', 'result' => '13,2'],
        ['parameter' => 'Organoleptik (warna, aroma, rasa)', 'standard' => 'Sesuai sampel standar', 'result' => 'Sesuai'],
        ['parameter' => 'Angka lempeng total', 'standard' => 'Sesuai batas BPOM', 'result' => 'Memenuhi'],
        ['parameter' => 'Segel dan kode bets di kemasan', 'standard' => 'Utuh dan terbaca', 'result' => 'Sesuai'],
    ];

    /** Lini katalog publik ARAMU: 35 varian. */
    public const PRODUCT_LINES = [
        'RTD' => ['name' => 'Ready to Drink', 'pack' => '5 sachet @100 ml', 'life' => '1 tahun', 'variants' => ['Kunyit Asam', 'Empon-Empon', 'Temulawak', 'Bandrek', 'Rosella Sereh', 'Sereh Lemon', 'Wedang Jahe']],
        'BRW' => ['name' => 'Brew', 'pack' => 'Botol 250 ml, 10 saji', 'life' => '2 tahun', 'variants' => ['Sereh Lemon', 'Wedang Jahe', 'Empon-Empon', 'Temulawak', 'Rosella Sereh', 'Kunyit Asam', 'Bandrek']],
        'TSN' => ['name' => 'Tisane', 'pack' => '20 tea bags', 'life' => '3 tahun', 'variants' => ['Teh', 'Kunyit Asam', 'Bandrek', 'Rosella Sereh', 'Wedang Jahe', 'Empon-Empon']],
        'TRV' => ['name' => 'Travel Size', 'pack' => '10 sachet @20 ml', 'life' => '2 tahun', 'variants' => ['Kunyit Asam', 'Rosella Sereh', 'Empon-Empon', 'Bandrek', 'Sereh Lemon', 'Temulawak', 'Jus Bawang', 'Wedang Jahe']],
        'PST' => ['name' => 'Pasta', 'pack' => 'Jar 150 g, 10 saji', 'life' => '3 tahun', 'variants' => ['Empon-Empon', 'Bandrek', 'Rosella Sereh', 'Wedang Jahe', 'Temulawak', 'Kunyit Asam', 'Sereh Lemon']],
    ];

    /**
     * Baris dokumen. direction: 1 masuk, -1 keluar, 0 tidak menyentuh stok.
     * rate null berarti biaya rata-rata item.
     */
    private static function line(string $item, int $qty, ?int $rate = null, ?string $batch = null, ?string $expiry = null, int $direction = 0): array
    {
        return [
            'item' => $item,
            'qty' => $qty,
            'rate' => $rate ?? self::ITEMS[$item]['cost'],
            'batch' => $batch,
            'expiry' => $expiry,
            'direction' => $direction,
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function documents(): array
    {
        $bom = [
            self::line('RM-JAHE', 6), self::line('RM-SERAI', 3), self::line('RM-LEMON', 2),
            self::line('RM-GULA', 5), self::line('PK-SACH', 500), self::line('PK-BOX5', 100),
        ];
        $scale = fn (array $lines, int $k) => array_map(fn ($l) => ['qty' => $l['qty'] * $k] + $l, $lines);

        return [
            ['type' => 'purchase_order', 'no' => 'PO-2026-00012', 'date' => '2026-11-05', 'party' => 'CV Tani Rempah Sumut', 'status' => 'submitted', 'lines' => [self::line('RM-KUNYIT', 80, 15000), self::line('RM-LEMON', 40, 25000)]],
            ['type' => 'purchase_order', 'no' => 'PO-2026-00013', 'date' => '2026-11-08', 'party' => 'UD Gula Aren Nusantara', 'status' => 'cancelled', 'note' => 'Dibatalkan karena pemasok merevisi harga.', 'lines' => [self::line('RM-GULA', 30, 33500)]],
            ['type' => 'purchase_order', 'no' => 'PO-2026-00014', 'date' => '2026-11-14', 'party' => 'CV Tani Rempah Sumut', 'status' => 'submitted', 'lines' => [self::line('RM-JAHE', 50, 28000), self::line('RM-SERAI', 30, 12000), self::line('RM-GULA', 40, 32000)]],
            ['type' => 'purchase_order', 'no' => 'PO-2026-00015', 'date' => '2026-11-21', 'party' => 'PT Kemasan Sumatra', 'status' => 'draft', 'lines' => [self::line('PK-SACH', 5000, 350), self::line('PK-BOX5', 1000, 1200)]],
            ['type' => 'goods_receipt', 'no' => 'GRN-2026-00008', 'date' => '2026-11-10', 'party' => 'CV Tani Rempah Sumut', 'status' => 'submitted', 'source' => 'PO-2026-00012', 'lines' => [self::line('RM-KUNYIT', 80, 15000, 'RM-KN-2611-01', '2027-05-10', 1), self::line('RM-LEMON', 40, 25000, 'RM-LM-2611-02', '2027-01-10', 1)]],
            ['type' => 'goods_receipt', 'no' => 'GRN-2026-00009', 'date' => '2026-11-18', 'party' => 'CV Tani Rempah Sumut', 'status' => 'submitted', 'source' => 'PO-2026-00014', 'lines' => [self::line('RM-JAHE', 50, 28000, 'RM-JM-2611-02', '2027-05-18', 1), self::line('RM-SERAI', 30, 12000, 'RM-SR-2611-01', '2027-02-18', 1), self::line('RM-GULA', 40, 32000, 'RM-GK-2611-01', '2027-11-18', 1)]],
            ['type' => 'purchase_invoice', 'no' => 'PINV-2026-00005', 'date' => '2026-11-12', 'party' => 'CV Tani Rempah Sumut', 'status' => 'submitted', 'source' => 'GRN-2026-00008', 'lines' => [self::line('RM-KUNYIT', 80, 15000), self::line('RM-LEMON', 40, 25000)]],
            ['type' => 'purchase_invoice', 'no' => 'PINV-2026-00006', 'date' => '2026-11-19', 'party' => 'CV Tani Rempah Sumut', 'status' => 'draft', 'source' => 'GRN-2026-00009', 'lines' => [self::line('RM-JAHE', 50, 28000), self::line('RM-SERAI', 30, 12000), self::line('RM-GULA', 40, 32000)]],
            ['type' => 'supplier_payment', 'no' => 'PAY-2026-00004', 'date' => '2026-11-15', 'party' => 'CV Tani Rempah Sumut', 'status' => 'submitted', 'source' => 'PINV-2026-00005', 'amount' => 2442000],
            ['type' => 'bom', 'no' => 'BOM-WJR-001', 'date' => '2026-10-01', 'status' => 'submitted', 'item' => 'FG-RTD-WJ', 'per' => 100, 'lines' => $bom],
            ['type' => 'bom', 'no' => 'BOM-EEP-002', 'date' => '2026-11-20', 'status' => 'draft', 'item' => 'FG-PST-EE', 'per' => 100, 'note' => 'Revisi komposisi, menunggu persetujuan Manajer.', 'lines' => [self::line('RM-JAHE', 10), self::line('RM-KUNYIT', 9), self::line('RM-GULA', 20), self::line('RM-LEMON', 2)]],
            ['type' => 'work_order', 'no' => 'WO-2026-00021', 'date' => '2026-11-19', 'status' => 'submitted', 'source' => 'BOM-WJR-001', 'item' => 'FG-RTD-WJ', 'target' => 400, 'lines' => $scale($bom, 4)],
            ['type' => 'work_order', 'no' => 'WO-2026-00022', 'date' => '2026-11-22', 'status' => 'draft', 'source' => 'BOM-WJR-001', 'item' => 'FG-RTD-WJ', 'target' => 200, 'lines' => $scale($bom, 2)],
            ['type' => 'production_entry', 'no' => 'PE-2026-00021', 'date' => '2026-11-20', 'status' => 'submitted', 'source' => 'WO-2026-00021', 'item' => 'FG-RTD-WJ', 'target' => 400, 'lines' => [
                self::line('RM-JAHE', 20, null, 'RM-JM-2610-01', '2027-04-10', -1), self::line('RM-JAHE', 4, null, 'RM-JM-2611-02', '2027-05-18', -1),
                self::line('RM-SERAI', 12, null, 'RM-SR-2610-01', '2027-01-08', -1), self::line('RM-LEMON', 8, null, 'RM-LM-2611-01', '2026-12-20', -1),
                self::line('RM-GULA', 10, null, 'RM-GK-2609-01', '2027-09-01', -1), self::line('RM-GULA', 10, null, 'RM-GK-2611-01', '2027-11-18', -1),
                self::line('PK-SACH', 2000, null, 'PK-SC-2609-01', null, -1), self::line('PK-BOX5', 400, null, 'PK-BX-2609-01', null, -1),
                self::line('FG-RTD-WJ', 400, 7090, 'WJR-261120-A', '2027-11-20', 1),
            ]],
            ['type' => 'quality_check', 'no' => 'QC-2026-00018', 'date' => '2026-11-21', 'status' => 'draft', 'source' => 'PE-2026-00021', 'item' => 'FG-RTD-WJ', 'batch' => 'WJR-261120-A', 'checks' => self::QC_TEMPLATE],
            ['type' => 'sales_order', 'no' => 'SO-2026-00030', 'date' => '2026-11-10', 'party' => 'Toko Herbal Sehat Medan', 'status' => 'submitted', 'lines' => [self::line('FG-TSN-RS', 100, 40000)]],
            ['type' => 'sales_order', 'no' => 'SO-2026-00031', 'date' => '2026-11-19', 'party' => 'Distributor Sumut Jaya', 'status' => 'submitted', 'lines' => [self::line('FG-RTD-WJ', 120, 25000), self::line('FG-BRW-SL', 60, 55000)]],
            ['type' => 'sales_order', 'no' => 'SO-2026-00032', 'date' => '2026-11-22', 'party' => 'Koperasi Karyawan Mandiri', 'status' => 'draft', 'lines' => [self::line('FG-PST-EE', 40, 60000)]],
            ['type' => 'delivery_note', 'no' => 'DN-2026-00026', 'date' => '2026-11-11', 'party' => 'Toko Herbal Sehat Medan', 'status' => 'submitted', 'source' => 'SO-2026-00030', 'lines' => [self::line('FG-TSN-RS', 100, null, 'RST-260801-A', '2029-08-01', -1)]],
            ['type' => 'delivery_note', 'no' => 'DN-2026-00027', 'date' => '2026-11-20', 'party' => 'Distributor Sumut Jaya', 'status' => 'submitted', 'source' => 'SO-2026-00031', 'lines' => [self::line('FG-RTD-WJ', 40, null, 'WJR-260910-A', '2027-09-10', -1), self::line('FG-RTD-WJ', 80, null, 'WJR-261015-B', '2027-10-15', -1), self::line('FG-BRW-SL', 60, null, 'SLB-260912-A', '2028-09-12', -1)]],
            ['type' => 'sales_invoice', 'no' => 'INV-2026-00024', 'date' => '2026-11-12', 'party' => 'Toko Herbal Sehat Medan', 'status' => 'submitted', 'source' => 'DN-2026-00026', 'lines' => [self::line('FG-TSN-RS', 100, 40000)]],
            ['type' => 'sales_invoice', 'no' => 'INV-2026-00025', 'date' => '2026-11-21', 'party' => 'Distributor Sumut Jaya', 'status' => 'draft', 'source' => 'DN-2026-00027', 'lines' => [self::line('FG-RTD-WJ', 120, 25000), self::line('FG-BRW-SL', 60, 55000)]],
            ['type' => 'customer_payment', 'no' => 'RCV-2026-00019', 'date' => '2026-11-23', 'party' => 'Toko Herbal Sehat Medan', 'status' => 'draft', 'source' => 'INV-2026-00024', 'amount' => 4440000],
            ['type' => 'stock_adjustment', 'no' => 'ADJ-2026-00003', 'date' => '2026-11-22', 'party' => 'Gudang Barang Jadi', 'status' => 'draft', 'note' => 'Hasil stock opname 22 November: 2 botol pecah.', 'lines' => [self::line('FG-BRW-SL', 2, null, 'SLB-260912-A', '2028-09-12', -1)]],
        ];
    }
}
