# ERP ARAMU

ERP web kustom untuk **PT Kebaikan Alam Indonesia** (merek ARAMU, minuman botanikal). Proyek ini adalah tugas besar mata kuliah **Enterprise Software Development**, TI USU. Seluruh data di aplikasi adalah **data simulasi** untuk keperluan demo dan pengujian lokal.

## Pembagian Kerja

**Aldrik Noel Sianipar**
- Sales Order, Surat Jalan, Faktur Penjualan, dan Penerimaan Kas
- Purchase Order dengan persetujuan Manajer
- Buku stok, buku besar, siklus dokumen, dan aturan akses dokumen
- Login dan tabel data master

**Leondo Admiral Purba**
- Penerimaan Barang, Tagihan Pemasok, dan Pembayaran Pemasok
- Produksi, QC, dan Penyesuaian Stok
- Laporan, beranda, retur, dan perencanaan kebutuhan bahan
- Pengelolaan pengguna dan item, serta log audit

## Stack Teknologi

- **Backend:** Laravel (modular monolith), PHP >= 8.4, Laravel Fortify, `spatie/laravel-permission`
- **Frontend:** Inertia.js, React 19, TypeScript, Tailwind CSS, shadcn/ui, `lucide-react`, `sonner`
- **Database:** MySQL 8 (`aramu_erp` & `aramu_erp_testing`)
- **Pengujian & Kualitas:** Pest, Laravel Pint, PHPStan (Larastan), ESLint, TypeScript (`tsc`)

## Fitur Utama

- **13 Jenis Dokumen Transaksi Real** (dengan siklus Draf → Final → Dibatalkan, Amend, dan penomoran seri atomik):
  - **Pembelian:** Purchase Order, Penerimaan Barang (parsial, bets & kedaluwarsa, moving average), Tagihan Pemasok (PPN Masukan), Pembayaran Pemasok
  - **Produksi & QC:** BoM (pakai ulang), Perintah Produksi, Hasil Produksi (FEFO bahan, bets baru Karantina), Pemeriksaan QC (Lolos/Gagal/Batal)
  - **Penjualan:** Sales Order, Surat Jalan (FEFO, tolak karantina/ditolak), Faktur Penjualan (PPN Keluaran), Penerimaan Kas
  - **Gudang:** Penyesuaian Stok (kurang & lebih)
- **Ledger Append-Only:** `stock_ledger_entries` (moving average & FEFO) dan `gl_entries` (jurnal seimbang otomatis, baris pembalik saat batal).
- **RBAC 8 Peran:** bersumber tunggal dari `config/aramu_permissions.php`. Pembuat dan penyetuju dipisah untuk PO, BoM, dan Penyesuaian Stok.
- **Laporan & Sistem Real:**
  - Beranda per peran dengan `FlowMap` 3 jalur, KPI strip, tugas menunggu, dan draf menunggu persetujuan.
  - **Stok & Bets** (`/stock`) dengan ranking FEFO dan **kartu stok per item**.
  - **Buku Besar & Laporan** (`/ledger`) dengan filter periode, neraca saldo, laba rugi, neraca ringkas, buku besar per akun, **umur piutang**, dan **umur utang**.
  - **Data Master** (`/items`) dengan tab Item, Pemasok, Pelanggan, Gudang, dan Akun (CRUD khusus Admin).
  - **Pengguna & Hak Akses** (`/access`) dengan matriks izin L/B/F/C dan CRUD akun (khusus Admin).
  - **Pencarian dokumen cepat** di header (`/search`) disaring sesuai izin `.view`.

## Cara Menjalankan di Lokal

1. Pastikan **PHP >= 8.4** aktif (di Laragon pilih `php-8.5.x`) dan **MySQL** berjalan di `127.0.0.1:3306`.
2. Pastikan database `aramu_erp` dan `aramu_erp_testing` sudah tersedia di MySQL.
3. Siapkan dependensi & file `.env`:
   ```powershell
   composer install
   npm install
   copy .env.example .env
   php artisan key:generate
   ```
4. Migrasi & isi data demo:
   ```powershell
   php artisan migrate:fresh --seed
   ```
5. Jalankan server pengembangan:
   ```powershell
   composer run dev
   ```
   *(Atau jalankan `php artisan serve` dan `npm run build` / `npm run dev` secara terpisah.)*

## Akun Demo (khusus `APP_ENV=local`)

Kata sandi semua akun demo: **`password`**

| Peran | Email |
|---|---|
| Manajer / Pimpinan | `demo.manajer@aramu.test` |
| Staf Pengadaan | `demo.pengadaan@aramu.test` |
| Staf Gudang | `demo.gudang@aramu.test` |
| Staf Produksi | `demo.produksi@aramu.test` |
| Quality Control | `demo.qc@aramu.test` |
| Staf Penjualan | `demo.penjualan@aramu.test` |
| Staf Keuangan | `demo.keuangan@aramu.test` |
| Admin Sistem | `demo.admin@aramu.test` |

## Perintah Pengujian & Pemeriksaan

```powershell
php artisan test
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --no-progress
npx tsc --noEmit
npm run lint
npm run build
```

## Dokumentasi

- `docs/business-rules.md` — aturan bisnis, siklus dokumen, stok/FEFO/karantina, jurnal, dan PPN
- `docs/rbac.md` — matriks hak akses 8 peran
