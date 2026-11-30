# Aturan bisnis ERP ARAMU

Diturunkan dari Blueprint Teknis ERP ARAMU dan sudah diperagakan di `docs/prototype/Main.v2.dc.html`. Fungsi JS yang disebut di bawah ada di bagian `<script>` file itu. Fungsi itu hanya contoh perilaku. Implementasi sebenarnya ditulis di Laravel, tepatnya di Action dan Kernel.

## 1. Alur dokumen

```
Pembelian : Purchase Order -> Penerimaan Barang -> Tagihan Pemasok -> Pembayaran Pemasok
Produksi  : BoM -> Perintah Produksi -> Hasil Produksi -> Pemeriksaan QC
Penjualan : Sales Order -> Surat Jalan -> Faktur Penjualan -> Penerimaan Kas
Gudang    : Penyesuaian Stok (berdiri sendiri)
```

- Setiap dokumen turunan menyimpan sumbernya di `source_type` dan `source_id`. Dokumen turunan dibuat dari sumber yang sudah final, bukan diketik dari nol. Baris disalin otomatis.
- Form menampilkan panel "Alur dokumen", seperti Connections di ERPNext. Dokumen yang tidak boleh dilihat peran aktif ditampilkan sebagai "Tidak ada akses".
- Faktur Penjualan hanya dibuat dari Surat Jalan, sesuai `source` di config.
- Satu Penerimaan Kas melunasi satu Faktur, dan satu Pembayaran Pemasok melunasi satu Tagihan. Pelunasan boleh sebagian, sehingga satu Faktur atau Tagihan bisa punya beberapa pembayaran. Nilai pembayaran tidak boleh melebihi sisa tagihan. Tidak ada tabel alokasi.

### Status pelunasan

Faktur Penjualan dan Tagihan Pemasok yang final punya status pelunasan, terpisah dari siklus status:

| Status | Syarat |
|---|---|
| Belum dibayar | Belum ada pembayaran final |
| Sebagian | Jumlah pembayaran final lebih kecil dari total |
| Lunas | Jumlah pembayaran final sama dengan total |

Status ini dihitung dari pembayaran final, bukan diketik. Pembayaran yang dibatalkan tidak dihitung.

## 2. Siklus status

| Aksi | Status wajib | Izin | Hasil |
|---|---|---|---|
| Simpan | Draf | create | Tidak menulis ledger |
| Finalkan (submit) | Draf | submit | Terkunci, menulis gl_entries dan stock_ledger_entries dalam 1 transaksi |
| Buat dokumen berikutnya | Final, belum ada turunan aktif. Untuk Penerimaan Kas dan Pembayaran Pemasok: Faktur atau Tagihan masih punya sisa | create pada dokumen berikutnya | Draf baru dengan baris tersalin |
| Batalkan (cancel) | Final | cancel | Baris pembalik ditulis. Data asli tetap ada |
| Amend | Dibatalkan | create | Draf baru bernomor `<nomor>-1` dengan `amended_from_id` |

Penolakan:
- Aksi yang tidak sesuai status ditolak. Di prototipe, ini fungsi `act()` dengan pemeriksaan `needStatus`.
- Cancel ditolak jika masih ada dokumen turunan yang final.
- Cancel juga ditolak jika stok dari dokumen itu sudah terpakai, karena pembatalan akan membuat stok negatif.

## 3. Stok dan bets

- Saldo dihitung dari `stock_ledger_entries`. `stock_balances` hanya cache yang diperbarui dalam transaksi yang sama dan memakai `lockForUpdate`.
- Stok negatif ditolak saat submit.
- **FEFO:** barang keluar dari bets dengan kedaluwarsa terdekat. Bets karantina dilewati. Lihat fungsi `fefo()`.
- **Karantina:** bets barang jadi dari Hasil Produksi berstatus karantina sampai Pemeriksaan QC bets itu difinalkan. Surat Jalan tidak boleh memakai bets karantina. Lihat fungsi `quarantine()`.
- **Hasil QC:** Pemeriksaan QC yang difinalkan dengan hasil lolos mengubah bets menjadi tersedia. Hasil gagal mengubah bets menjadi ditolak. Bets ditolak tetap tercatat di stok, dilewati FEFO, dan tidak bisa dikirim. Bets itu dikeluarkan lewat Penyesuaian Stok. Pembatalan Pemeriksaan QC mengembalikan bets ke karantina.
- Tanggal kedaluwarsa bets = tanggal produksi + masa simpan lini. RTD 1 tahun, Brew 2 tahun, Tisane 3 tahun, Travel Size 2 tahun, Pasta 3 tahun.
- Valuasi persediaan memakai moving average per item dan gudang.

## 4. Jurnal otomatis

| Dokumen | Debit | Kredit |
|---|---|---|
| Penerimaan Barang | 1301 Persediaan Bahan (qty x harga PO) | 2102 Barang Diterima Belum Ditagih |
| Tagihan Pemasok | 2102 senilai barang, 1401 PPN Masukan | 2101 Hutang Usaha (total) |
| Pembayaran Pemasok | 2101 Hutang Usaha | 1102 Bank / 1101 Kas |
| Hasil Produksi | 1302 Persediaan Barang Jadi (biaya bahan terpakai) | 1301 Persediaan Bahan |
| Surat Jalan | 5101 HPP (moving average) | 1302 Persediaan Barang Jadi |
| Faktur Penjualan | 1201 Piutang (total) | 4101 Penjualan (DPP), 2201 PPN Keluaran |
| Penerimaan Kas | 1102 Bank / 1101 Kas | 1201 Piutang |
| Penyesuaian Stok (kurang) | 5201 Selisih Persediaan | 1302 / 1301 |
| Penyesuaian Stok (lebih) | 1302 / 1301 | 5201 Selisih Persediaan |
| Cancel dokumen apa pun | Kebalikan jurnal asli | Kebalikan jurnal asli |

Dokumen yang tidak menulis ledger: Purchase Order, Sales Order, BoM, Perintah Produksi, dan Pemeriksaan QC.

Setiap voucher wajib seimbang, yaitu total debit = total kredit. Neraca saldo, laba rugi, dan neraca dihitung dari `gl_entries`. Tidak ada angka yang diketik langsung.

## 5. Angka dan pajak

- Uang memakai `DECIMAL(18,2)`. Kuantitas memakai `DECIMAL(18,4)`. Float dilarang.
- **PPN:** harga di sistem tidak termasuk PPN.
  - Rumusnya: PPN = 12% x DPP nilai lain, dengan DPP nilai lain = 11/12 x harga jual.
  - Hasilnya setara 11% dari DPP.
  - Fungsi `ppn()` di prototipe: `round(v * 12/100 * 11/12)`.
- Penomoran seri dibuat secara atomik. Formatnya `PO-2026-00001`, `GRN-`, `PINV-`, `PAY-`, `BOM-`, `WO-`, `PE-`, `QC-`, `SO-`, `DN-`, `INV-`, `RCV-`, dan `ADJ-`.
- Biaya tenaga kerja dan overhead produksi berada di luar lingkup awal.

## 6. Data

Semua pemasok, pelanggan, harga, komposisi BoM, dan standar QC adalah data simulasi. Yang diambil dari katalog publik ARAMU hanya 35 nama produk, 5 lini, kemasan, dan masa simpan. Jangan memasukkan data asli mitra.
