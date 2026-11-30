# Hak akses (RBAC) ERP ARAMU

Sumber kebenaran: `config/aramu_permissions.php`. Tabel di bawah dibuat dari file itu, jadi kalau ada perbedaan, yang benar adalah file config.

Status: rancangan awal dari Blueprint Teknis. Nama jabatan dan siapa menyetujui apa masih menunggu validasi dari mitra.

## Kode izin

- L = `{dokumen}.view`, untuk melihat daftar dan detail
- B = `{dokumen}.create`, untuk membuat dan mengubah draf, termasuk Amend dan membuat dokumen turunan
- F = `{dokumen}.submit`, untuk memfinalkan dokumen. Dokumen jadi terkunci dan menulis ke ledger
- C = `{dokumen}.cancel`, untuk membatalkan dokumen final dengan baris pembalik

## Matriks

| Dokumen / halaman | Manajer | Pengadaan | Gudang | Produksi | QC | Penjualan | Keuangan | Admin |
|---|---|---|---|---|---|---|---|---|
| Purchase Order (`purchase_order`) | L F C | L B | L | — | — | — | L | — |
| Penerimaan Barang (`goods_receipt`) | L C | L | L B F | — | L | — | L | — |
| Tagihan Pemasok (`purchase_invoice`) | L C | L | — | — | — | — | L B F | — |
| Pembayaran Pemasok (`supplier_payment`) | L C | — | — | — | — | — | L B F | — |
| BoM (Resep Produksi) (`bom`) | L F C | — | — | L B | L | — | — | — |
| Perintah Produksi (`work_order`) | L C | — | L | L B F | L | — | — | — |
| Hasil Produksi (`production_entry`) | L C | — | L | L B F | L | — | — | — |
| Pemeriksaan QC (`quality_check`) | L C | — | L | L | L B F | — | — | — |
| Sales Order (`sales_order`) | L C | — | L | — | — | L B F | L | — |
| Surat Jalan (`delivery_note`) | L C | — | L B F | — | — | L | L | — |
| Faktur Penjualan (`sales_invoice`) | L C | — | — | — | — | L | L B F | — |
| Penerimaan Kas (`customer_payment`) | L C | — | — | — | — | — | L B F | — |
| Penyesuaian Stok (`stock_adjustment`) | L F C | — | L B | — | — | — | L | — |
| Stok & Bets (`stock_report`) | L | L | L | L | L | L | — | — |
| Buku Besar & Laporan (`ledger_report`) | L | — | — | — | — | — | L | — |
| Item & Produk (`master_data`) | L | L | L | L | L | L | L | L |
| Pengguna & Hak Akses (`users`) | L | — | — | — | — | — | — | L |

Tambahan: `master_data.manage` dan `users.manage` hanya untuk Admin.

## Aturan pemisahan tugas

1. Pembuat dan penyetuju dipisah untuk PO (Pengadaan dan Manajer), BoM (Produksi dan Manajer), dan Penyesuaian Stok (Gudang dan Manajer).
2. Hanya Manajer yang boleh membatalkan dokumen final.
3. Admin mengelola pengguna, peran, dan data master, tetapi tidak membuat transaksi.
4. Izin diperiksa di tiga lapis:
   - Menu disaring berdasarkan izin view.
   - Tombol yang tidak diizinkan tetap tampil tapi terkunci, dengan keterangan peran yang berwenang.
   - Policy di server menolak dengan HTTP 403, walaupun request dikirim langsung.
5. Izin saja tidak cukup. Aksi juga harus sesuai status dokumen. Lihat `docs/business-rules.md`.

## Akun demo

Email `demo.<peran>@aramu.test` dengan kata sandi `password`. Contohnya `demo.manajer@aramu.test`. Akun ini hanya untuk localhost.
