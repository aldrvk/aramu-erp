# Progres ERP ARAMU

Target: prototipe yang bisa didemokan ke mitra dan dosen, dengan alur per peran dan RBAC yang berjalan. Urutan di bawah ini disusun supaya setiap tonggak sudah bisa didemokan begitu selesai.

## Tonggak

### M1. Fondasi
- [x] ~~Laravel Boost dan `CLAUDE.md` digabung~~ Boost tidak dipakai (keputusan 2026-11-30). Instruksi pemasangannya dihapus dari AGENTS.md.
- [x] RBAC: spatie, HasRoles, RolePermissionSeeder, DemoUserSeeder, RolePermissionTest hijau. `DatabaseSeeder` memanggil kedua seeder (P1a).
- [x] Layout ERP: sidebar per izin, akun dan peran di kanan atas, komponen `components/erp` dalam gaya v2, dari user login (P1a).
- [x] Master data: item (35 produk + bahan), satuan, gudang, bets, akun, pemasok, pelanggan (seeder simulasi)

### M2. Kernel
- [x] Kernel dokumen: status, submit, cancel, amend, penomoran seri, document flow.
- [x] GeneralLedger: posting seimbang dan pembalik
- [x] StockLedger: moving average, stock_balances, tolak stok negatif, FEFO, karantina

### M3. Penjualan (alur demo utama)
- [x] Sales Order
- [x] Surat Jalan (FEFO)
- [x] Faktur Penjualan (PPN) dan jurnal
- [x] Penerimaan Kas

### M4. Pembelian
- [x] Purchase Order (dibuat Pengadaan, difinalkan Manajer)
- [x] Penerimaan Barang (bets dan kedaluwarsa)
- [x] Tagihan Pemasok dan Pembayaran

### M5. Produksi
- [x] BoM
- [x] Perintah Produksi
- [x] Hasil Produksi (bets karantina)
- [x] Pemeriksaan QC (lepas karantina)

### M6. Laporan dan penyelesaian
- [x] Stok dan Bets
- [x] Neraca saldo, laba rugi, neraca ringkas
- [x] Penyesuaian Stok
- [x] Beranda per peran
- [ ] Skenario demo dan screenshot bukti per peran (seeder selesai, screenshot `docs/bukti/` belum)

### Tambahan (jika waktu tersisa)
- [x] Penelusuran bets (`/batch-trace`)
- [x] MRP sederhana (`/mrp`)
- [ ] SDM dan penggajian (opsional, tidak dipakai)

## Audit P0 (2026-11-30)

Baseline: `php artisan test` 22/22 lulus, `npx tsc --noEmit` lulus, `npm run build` lulus. MySQL lokal di 127.0.0.1:3306 (database `aramu_erp`) bisa dicapai, migrasi yang ada hanya `users`, `cache`, `jobs`, dan tabel spatie. Tes berjalan di SQLite `:memory:` (`phpunit.xml:26-27`).

### Dokumen dan halaman

Ke-13 jenis dokumen memakai satu pasang halaman generik (`documents/Index.tsx`, `documents/Show.tsx`) lewat `Prototype\DocumentController`. Karena itu kondisinya sama untuk semua jenis.

| Dokumen / halaman | Migrasi / model | Sumber data | Buat / finalkan / batalkan | Stock ledger / GL | Tes |
|---|---|---|---|---|---|
| PO, Penerimaan Barang, Tagihan Pemasok, Pembayaran, BoM, Perintah Produksi, Hasil Produksi, Pemeriksaan QC, Sales Order, Surat Jalan, Faktur, Penerimaan Kas, Penyesuaian Stok | Tidak ada | Array `SimulationData::documents()`, dihitung `Simulation` | Tidak. Server memeriksa izin dan status, lalu hanya mengirim flash "Simulasi: ..." (`DocumentController.php:33-52`). Form buat/ubah draf tidak ada. | Tidak ditulis. Jurnal dan mutasi stok hanya dihitung untuk tampilan (`Simulation::journal()`, `stockMoves()`). | Hanya izin dan status di `PrototypeTest`, dan kalkulasi simulasi di `SimulationTest` |
| Beranda | Tidak ada | `Screens::home()` dari array | Tidak berlaku | Tidak | `PrototypeTest` (menu terbuka per peran) |
| Stok & Bets | Tidak ada | `Simulation::balances()` dari saldo awal + dokumen final di array | Tidak berlaku | Membaca hasil hitung, bukan ledger | `SimulationTest` (saldo tidak negatif, karantina) |
| Buku Besar & Laporan | Tidak ada | `Simulation::accountBalances()` | Tidak berlaku | Membaca hasil hitung, bukan `gl_entries` | `SimulationTest` (neraca saldo seimbang) |
| Item & Produk | Tidak ada | `SimulationData::ITEMS` dan `PRODUCT_LINES` | "Tambah item" hanya flash (`PageController.php:34-39`) | Tidak berlaku | Tidak ada |
| Pengguna & Hak Akses | Tabel `users` dan spatie ada | Matriks dari config (benar), daftar akun dari `SimulationData::ROLES`, bukan tabel `users` | Tidak ada tambah, ganti peran, nonaktifkan | Tidak berlaku | `RolePermissionTest` (matriks izin) |

### Controller prototipe

Semua controller di `app/Http/Controllers/Prototype` masih memakai data simulasi statis: `DocumentController`, `HomeController`, dan `PageController` membaca `app/Prototype/Screens` dan `Simulation`, sedangkan `DemoLoginController` menyimpan peran di session tanpa sandi (`DemoSession`). Rincian per berkas, mana yang dipakai ulang dan mana yang diganti, ada di `docs/redesign-plan.md` bagian 6.7 dan masih berlaku.

Cara migrasi bertahap tanpa merusak demo:
1. Login Fortify dulu (P1). `HandleInertiaRequests` mengambil profil dan izin dari `auth()->user()`. `Screens` sementara menerima daftar izin dari user login, sehingga layar prototipe tetap jalan di atas akun sungguhan.
2. Kernel dan ledger (P1) disertai seeder saldo awal dari `SimulationData::OPENING_STOCK` dan `OPENING_CASH`. Halaman Stok & Bets serta Buku Besar langsung membaca `stock_balances` dan `gl_entries`, supaya angkanya ikut berubah saat modul pertama memfinalkan dokumen.
3. Per jenis dokumen (P2 sampai P4): route modul baru didaftarkan, `whereIn('type', ...)` di `routes/web.php` dipersempit ke jenis yang belum pindah, dan `Screens::navigation()` mengarahkan menu jenis itu ke route baru. Dokumen contoh di `SimulationData` untuk jenis itu dipindah ke seeder modul.
4. `PrototypeTest` dan `SimulationTest` dipensiunkan per bagian setelah ekspektasinya diuji ulang pada modul.
5. Setelah jenis terakhir pindah (P4), `DocumentController`, `Screens::documentList/Show`, dan `Simulation` dihapus. `HomeController`, `PageController`, dan `SimulationData` dihapus di P5.

### Kecocokan dengan rencana lama

- `docs/prompts-claude-code.md`: langkah 1 (kenalan) dan 2 (RBAC) selesai. Langkah 3 (izin ke React, sidebar) selesai di atas session prototipe, belum di atas user login, dan tes "akun demo hanya menerima izinnya" belum ada. Langkah 4 sampai 6 (kernel, ledger, modul) belum.
- `docs/prompts-redesign.md` dan `docs/redesign-plan.md`: hanya Fase 0 (audit) yang selesai. Q1 sampai Q6 belum dijawab, Q7 sudah tidak relevan karena dokumennya sudah masuk commit `1f721c6`. Checklist Fase 1 sampai 7 seluruhnya belum dicentang. `aramu-theme.css` belum digabung, font masih Inter.
- Tooling yang dirujuk skill dan rencana tetapi belum terpasang: Laravel Boost, larastan (`phpstan`), ESLint (`npm run lint`), Vitest, sonner, laravel/fortify, barryvdh/laravel-dompdf. Belum ada CI (`.github` tidak ada).

### Skill yang bertentangan dengan aturan umum

Sudah diperbaiki 2026-11-30: langkah git di `mulai-sesi` dan `selesai-sesi` diganti laporan file dan usulan pesan commit, cek branch memakai `git status -sb`, dan rujukan `Main.dc.html` diganti `Main.v2.dc.html`. Tabel di bawah disimpan sebagai catatan audit.

| Skill | Baris | Masalah | Usulan |
|---|---|---|---|
| `selesai-sesi` | 3 | Deskripsi "lalu membuat commit yang bersih" | "lalu menyiapkan usulan pesan commit" |
| `selesai-sesi` | 17 | "jangan commit" | "jangan lanjut ke langkah berikutnya" |
| `selesai-sesi` | 24-28 | Langkah 4 "Buat commit", memecah commit, aturan push dan merge | Ganti menjadi: tulis daftar file yang diubah dan satu usulan pesan Conventional Commits, tanpa menjalankan git |
| `selesai-sesi` | 32 | Melaporkan "hash commit" | "usulan pesan commit" |
| `selesai-sesi` | 17 | Mewajibkan `phpstan analyse` dan `npm run lint` yang belum terpasang, sehingga langkah ini selalu gagal | Sesuaikan dengan keputusan tooling (pertanyaan 3) |
| `mulai-sesi` | 11 | `git branch --show-current` ditolak oleh deny `Bash(git branch:*)` di `.claude/settings.json` | Ganti dengan `git rev-parse --abbrev-ref HEAD` |
| `mulai-sesi` | 29 | "buat branch-nya dari `main` jika belum ada" | "usulkan nama branch, pemilik yang membuatnya" |
| `simplify` | 3, 19, 85-86 | Hanya menyebut commit sebagai konteks dan saran, tidak menyuruh menjalankan git. Baris 19 mewajibkan `phpstan` dan `npm run lint` yang belum terpasang. | Baris 19 disesuaikan dengan keputusan tooling |
| `aramu-doc-module` | 15-16, 18 | Mewajibkan PHPStan, dan merujuk `docs/prototype/Main.dc.html` yang tidak ada di repo (yang ada hanya `Main.v2.dc.html`, fungsi yang sama ada di sana) | Ganti rujukan ke `Main.v2.dc.html` |
| `aramu-ui` | 13 | Menyebut `Main.dc.html` (v1) sebagai acuan aturan bisnis, berkas tidak ada di repo | Sama seperti di atas |
| `antislop-pixel` | 26, 35 | Meminta memasang paket Python dan menulis folder debug `.antislop-pixel/` di folder target | Jalankan di scratchpad, bukan di repo, dan minta izin sebelum memasang paket |
| `antislop` | 47 | Mode global dibaca dari `~/.config/antislop/settings.json` di macOS. Berkas itu belum ada (mode `during` tersimpan di Windows), jadi setiap sesi UI akan bertanya | Pemilik menjalankan `npx antislop-ai --mode during` di Mac |

Rujukan git lain di luar skill: `CLAUDE.md` bagian Git (Definition of Done "CI hijau"), `docs/prompts-claude-code.md:20,44`, dan `docs/redesign-plan.md:39,244` masih menyuruh commit. `docs/business-rules.md:3` juga merujuk `Main.dc.html`.

### Pertentangan antara `docs/prompts-penyelesaian.md` dan dokumen lain

Semua butir di bawah sudah diputuskan pemilik (lihat Keputusan 2026-11-30) dan `prompts-penyelesaian.md` sudah diperbarui.

1. Pengelompokan menu P7 (Beranda, Penjualan, Pembelian, Produksi & QC, Gudang, Keuangan, Master Data, Pengaturan) berbeda dengan `design-system.md` bagian 5 (Pembelian, Produksi, Penjualan, Gudang, Keuangan, Data Master, Sistem).
2. P2 "Faktur dari Surat Jalan/SO", sedangkan config `sales_invoice.source` hanya `delivery_note`.
3. P2 "Penerimaan Kas melunasi satu atau beberapa faktur", sedangkan business-rules memakai satu `source_type`/`source_id` per dokumen.
4. P2 "diskon opsional" di SO dan status faktur "Lunas/Sebagian" tidak ada di business-rules.
5. P4 "QC Gagal, bets ditolak" dan P4 penyesuaian stok lebih (bukan hanya kurang) tidak ada di business-rules bagian 3 dan 4.
6. P1 menyebut Amend sebagai status, sedangkan business-rules dan `DocStatus` memperlakukan Amend sebagai aksi yang membuat draf baru.
7. Aturan umum P0 melarang Sail, sedangkan `progress.md` (keputusan 2026-11-30), `compose.yaml`, dan `laravel/sail` di `composer.json` masih ada. `.env` sudah memakai 127.0.0.1 (DBngin).
8. Login sungguhan (Fortify) tidak disebut di P1 sampai P8, padahal P6 (tes per 8 akun demo) dan P8 (screenshot dengan nama pengguna) membutuhkannya, dan `redesign-plan.md` memasukkannya ke Fase 1.

## Rencana P1 sampai P8

Disetujui pemilik 2026-11-30. P1 dipecah karena login dan tooling harus ada sebelum Kernel bisa mencatat `created_by` dan diuji per akun, dan bagian tampilan yang dipakai semua halaman (token, font, shell) dikerjakan di P1a supaya halaman modul P2 sampai P5 langsung dibangun dengan komponen v2. Rincian tiap prompt ada di `docs/prompts-penyelesaian.md`.

### P1a. Akun, tooling, shell (redesign Fase 1)
- [x] Paket: laravel/fortify, sonner, larastan, ESLint
- [x] Tes memakai MySQL database `aramu_erp_testing`
- [x] Profil tampilan peran ke `lang/id/roles.php`, deskripsi PO, BoM, dan Penyesuaian Stok di config jadi satu kalimat
- [x] `DatabaseSeeder` memanggil `RolePermissionSeeder` dan `DemoUserSeeder`, "Test User" dihapus
- [x] Login Fortify (email, sandi, throttle), logout, profil, ganti sandi, `users.is_active`
- [x] Shared props dari user login: profil, izin, navigasi. `Screens` menerima izin dari user.
- [x] Token v2 dan font lokal, `AppSidebar` dan `AppHeader` v2, sonner menggantikan `Notice`
- [x] Hapus `DemoLoginController`, `EnsureDemoRole`, `ChooseRoleRequest`, `DemoSession`, `ChooseRole.tsx` setelah tes login hijau
- Tes: login, gagal, throttle, logout, redirect tanpa login, akun nonaktif, daftar akun demo hanya di local, setiap akun demo hanya menerima izinnya. Selesai 2026-11-30 (`tests/Feature/AuthTest.php`, 15 tes).

### P1b. Kernel dan master (M1 master, M2)
- [x] Master: item (bahan, kemasan, 35 varian barang jadi), satuan, gudang, bets, akun, pemasok, pelanggan, beserta seeder simulasi
- [x] `NamingSeries` atomik, siklus dokumen (simpan, submit, cancel, amend), pencatatan pengguna dan waktu tiap transisi, document flow
- [x] `GeneralLedger` dan `StockLedger` sebagai satu-satunya pintu tulis, moving average, FEFO yang melewati bets karantina, PPN dengan bcmath di satu tempat
- [x] Policy dasar dari config + status, aksi terkunci dengan alasan dikirim ke React
- [x] Saldo awal di-seed lewat ledger. Stok & Bets dan Buku Besar membaca ledger sungguhan.
- Tes: penomoran tidak ganda, transisi ilegal ditolak, voucher tidak seimbang ditolak, stok negatif ditolak, cancel menulis pembalik, cancel ditolak jika ada turunan final, ekspektasi `SimulationTest` diuji ulang di Kernel

### P2. Penjualan (M3, redesign Fase 3)
- [x] SO, Surat Jalan (FEFO, sebagian), Faktur, Penerimaan Kas, sisa qty dan sisa piutang
- [x] Route prototipe keempat jenis dihapus, menu diarahkan ke route modul
- Tes sesuai P2 di `prompts-penyelesaian.md`

### P3. Pembelian (M4, redesign Fase 4)
- [x] PO (pembuat bukan penyetuju), Penerimaan Barang (bets, kedaluwarsa, sebagian), Tagihan, Pembayaran
- Tes sesuai P3 (`GoodsReceiptTest`, `PurchaseInvoiceTest`, `SupplierPaymentTest`)

### P4. Produksi, QC, Penyesuaian Stok (M5, redesign Fase 5)
- [x] BoM, Perintah Produksi, Hasil Produksi (bets karantina), QC, Penyesuaian Stok
- [x] `DocumentController` prototipe dan `Simulation` dihapus
- Tes sesuai P4 (`ManufacturingFlowTest`, `StockAdjustmentTest`)

### P5. Keuangan dan laporan (M6, sebagian redesign Fase 6)
- [x] Buku besar per akun, neraca saldo, laba rugi, neraca dengan filter periode, umur piutang dan utang, kartu stok
- [x] Data Beranda per peran dari ledger dan tabel dokumen
- [x] `HomeController`, `PageController`, `Screens`, dan `SimulationData` prototipe dihapus
- Tes: neraca saldo seimbang setelah skenario lengkap, saldo stok laporan = jumlah ledger (`RoleAccessEndToEndTest`)

### P6. Skenario demo dan tes end-to-end
- [x] `DemoScenarioSeeder` lewat Action, termasuk dokumen draf dan siklus produksi/QC/penyesuaian
- [x] Tes per peran untuk 8 akun demo (`RoleAccessEndToEndTest`)
- [x] Langkah demo untuk presentasi dicatat di berkas ini

### P7. Tampilan dashboard admin (redesign Fase 6 sisa dan Fase 7)
- [x] Pencarian dokumen di header (`GET /search`, disaring izin `.view`)
- [x] CRUD Item (`/items`) dan Pengguna/Hak Akses (`/access`) untuk Admin (tanpa PDF)
- [x] `FlowMap` 3 jalur di Beranda dan CRUD untuk Pemasok, Pelanggan, Gudang, Akun
- [ ] Screenshot Chrome headless untuk manajer, penjualan, gudang, keuangan

### P8. QA akhir dan bukti
- [x] Verifikasi otomatis penuh lulus (181/181 tes Pest, Pint, PHPStan, tsc, ESLint, build) dan laporan ditulis di `docs/qa-report.md`
- [x] `README.md` diperbarui dengan panduan lokal, akun demo, dan perintah uji
- [ ] Screenshot bukti per peran ke `docs/bukti/`

## Skenario Demo Presentasi

1. **Login & Beranda (`demo.manajer@aramu.test`):** tunjukkan `FlowMap` 3 jalur, KPI strip, daftar tugas menunggu, dan pencarian nomor dokumen di header.
2. **Pembelian (Pengadaan → Manajer → Gudang → Keuangan):**
   - `demo.pengadaan` membuat draf Purchase Order (tombol **Finalkan** terkunci).
   - `demo.manajer` menyetujui/memfinalkan PO.
   - `demo.gudang` membuka PO → **Buat Penerimaan Barang** → isi kode bets & kedaluwarsa → finalkan (stok masuk, jurnal `Dr 1301 / Cr 2102`).
   - `demo.keuangan` membuat **Tagihan Pemasok** (PPN Masukan) → finalkan → buat **Pembayaran Pemasok** sebagian/penuh.
3. **Produksi & QC (Produksi → Manajer → QC):**
   - `demo.produksi` membuka **BoM** draf (`BOM-2026-00002`), tunjukkan tombol Finalkan terkunci untuk Produksi.
   - `demo.manajer` memfinalkan BoM.
   - `demo.produksi` membuat **Perintah Produksi** → finalkan → **Buat Hasil Produksi** → finalkan (bahan keluar FEFO, bets baru **Karantina QC**).
   - `demo.qc` membuat **Pemeriksaan QC** → pilih **Lolos** → finalkan (bets dilepas menjadi **Tersedia**).
4. **Penjualan (Penjualan → Gudang → Keuangan):**
   - `demo.penjualan` membuat **Sales Order** → finalkan.
   - `demo.gudang` membuat **Surat Jalan** → finalkan (FEFO otomatis, jurnal HPP).
   - `demo.keuangan` membuat **Faktur Penjualan** (PPN Keluaran) → finalkan → **Penerimaan Kas**.
5. **Laporan & Admin:**
   - `demo.keuangan` membuka `/ledger` (neraca saldo seimbang, filter periode, buku besar per akun, umur piutang & utang).
   - `demo.gudang` membuka `/stock` (FEFO rank, status karantina/tersedia, kartu stok per item).
   - `demo.admin` membuka `/items` dan `/access` untuk demo CRUD Master Data & Pengguna.

## Menunggu keputusan

Tidak ada.

## Berikutnya

Push branch lokal (`feat/purchasing-receiving-invoicing-payment` → `feat/production-qc-stock-adjustment` → `feat/reports-and-live-pages` → `feat/demo-scenario-and-e2e-tests` → `feat/admin-crud-and-search`) setelah akses collaborator `origin` tersedia atau melalui fork + PR, ambil screenshot bukti ke `docs/bukti/`, lalu bersihkan sisa `app/Prototype/` jika sudah tidak diperlukan.

## Keputusan

- 2026-11-29: Pengembang tunggal (Aldrik, fullstack). Target prototipe demo, bukan produksi.
- 2026-11-29: Atribusi Claude di commit dan PR dimatikan lewat `.claude/settings.json`.
- 2026-11-30: Prototipe canvas dipindah ke Laravel + Inertia v3 + React 19. Data simulasi dan perhitungannya ada di `app/Prototype/` (PHP), React hanya menampilkan. Peran dipilih di `/login` dan disimpan di session; izin diturunkan dari config lewat `App\Kernel\PermissionMatrix`. Belum memakai database. `app/Prototype/` diganti bertahap oleh Kernel dan modul (M1 sampai M3); komponen `components/erp/` dipakai terus.
- 2026-11-30: Session dan cache memakai driver `file` supaya prototipe jalan tanpa database. Laravel Sail (`compose.yaml`, MySQL 8.4 + Redis) tersedia sebagai opsi.
- 2026-11-30: Redesign v2 dikerjakan per fase menurut `docs/redesign-plan.md`. Aturan di bagian 0 `docs/design-system.md` mengalahkan prototipe. antislop memakai mode during, dan audit after dijalankan di Fase 7.
- 2026-11-30: Autentikasi memakai laravel/fortify (headless), bukan starter kit. Pemilihan peran lama dihapus setelah tes login hijau.
- 2026-11-30: Config RBAC, `business-rules.md`, dan `rbac.md` tidak diubah tanpa persetujuan. Layar `app/Prototype` dihapus satu per satu setelah modul penggantinya hijau.
- 2026-11-30: Pekerjaan dilanjutkan di Mac dengan MySQL lokal (DBngin, 127.0.0.1:3306) dan `composer run dev`, tanpa Sail atau Docker. Git hanya dijalankan pemilik; agen tidak menjalankan perintah git yang mengubah repo.
- 2026-11-30: Jawaban P0. Fortify, token, font, dan shell v2 masuk P1a, sehingga P7 hanya menyeragamkan pola halaman. Paket yang boleh: laravel/fortify, sonner, larastan, ESLint. Vitest, dompdf (tanpa Cetak PDF), dan Laravel Boost tidak dipakai. Tes memakai MySQL `aramu_erp_testing`. Sail dihapus (`compose.yaml`, `laravel/sail`).
- 2026-11-30: Kelompok menu mengikuti `design-system.md` bagian 5 dengan Beranda paling atas. Faktur hanya dari Surat Jalan. Satu Penerimaan Kas untuk satu Faktur dan satu Pembayaran untuk satu Tagihan, boleh sebagian, tanpa tabel alokasi. SO tanpa diskon. Amend adalah aksi, bukan status.
- 2026-11-30: Aturan baru di `business-rules.md`: status pelunasan Belum dibayar/Sebagian/Lunas, QC gagal menolak bets, penyesuaian stok lebih (Dr Persediaan, Cr 5201). Alasannya untuk menutup celah yang muncul di P2 sampai P4.
- 2026-11-30: Q1, Q2, Q4, Q6 redesign mengikuti usulan di `redesign-plan.md` 6.8, dicatat di 6.9.
- 2026-11-30: Kirim, terima, dan bayar sebagian diizinkan untuk empat pasangan bersisa (SO → Surat Jalan, PO → Penerimaan Barang, Faktur → Penerimaan Kas, Tagihan → Pembayaran). Sisa = asal dikurangi turunan final dan draf, supaya tidak terjadi kelebihan. Sisa 0 menutup pembuatan turunan; asal ditandai Selesai atau Lunas. Pasangan lain tetap satu-satu, aturan batal tidak berubah. Dicatat di `business-rules.md` bagian 2 dan P2, P3.
- 2026-11-30: Status Selesai atau Lunas hanya dari turunan final; draf hanya menahan pembuatan turunan baru. Alasannya supaya Faktur tidak tampil Lunas sebelum uangnya tercatat.
- 2026-11-30: BoM → Perintah Produksi menjadi pasangan pakai ulang: BoM final dipakai tanpa batas, hanya BoM Final yang bisa dipilih, dan batal BoM ditolak jika ada Perintah Produksi final. Dicatat di `business-rules.md` bagian 2 dan P4.
- 2026-11-30: Resep diubah dengan BoM baru untuk produk yang sama, bukan amend, karena amend butuh pembatalan yang terkunci selama ada Perintah Produksi final. BoM lama tetap Final dan dirujuk Perintah Produksi lamanya, Perintah Produksi baru memakai BoM final terbaru per produk. Perintah Produksi draf dengan BoM dibatalkan ditolak saat difinalkan, dengan alasan di tombol. Aturan "Perintah Produksi lama merujuk versi lama setelah amend" dihapus.
- 2026-11-30 (P1a): TypeScript diturunkan dari 7.0 ke 6.0.3 karena typescript-eslint belum mendukung TypeScript 7 (TS 7 tidak punya API JavaScript). `tsc --noEmit` tetap lulus. (diputuskan Claude, perlu ditinjau)
- 2026-11-30 (P1a): Throttle login memakai `LoginRateLimiter` Fortify (5 percobaan per menit per email dan IP, `limiters.login` null), sehingga pesannya tampil di form login, bukan halaman galat 429. (diputuskan Claude, perlu ditinjau)
- 2026-11-30 (P1a): Akun nonaktif hanya ditolak saat masuk; sesi yang sudah berjalan tetap sampai keluar. Pemutusan sesi aktif dikerjakan bersama halaman pengguna Admin (P7). (diputuskan Claude, perlu ditinjau)
- 2026-11-30 (P1a): Tombol "Tambah item" dan aksi "Cetak PDF" dihapus karena belum punya fitur (aturan 0.2 dan keputusan tanpa PDF). Catatan "Mode simulasi" di bar aksi diganti toast info "Perubahan ini belum disimpan." sampai modulnya pindah. (diputuskan Claude, perlu ditinjau)
- 2026-11-30 (P1a): Panel login memakai tagline dan tiga angka dari config dan data (35 varian, 13 dokumen, 8 peran). Paragraf "setiap dokumen menulis ke stok dan buku besar" dan ilustrasi daun prototipe tidak dipakai karena belum benar dan termasuk aset hias. Header menampilkan nama dan peran; email tampil di halaman Profil. (diputuskan Claude, perlu ditinjau)
- 2026-11-30 (P1a): Locale aplikasi `id` (`APP_LOCALE=id` di `.env.example` dan `phpunit.xml`), dengan `lang/id/validation.php` hanya berisi aturan yang dipakai form. Kalimat intro per peran di `lang/id/roles.php` dijadikan satu kalimat (aturan 0.4). Penyaringan menu tetap di `Screens::navigation()` sampai `Simulation` dihapus. Pesan 403 dibentuk `PermissionMatrix::denial()`: aksi dalam bahasa bisnis dan peran yang berwenang. (diputuskan Claude, perlu ditinjau)
- 2026-11-30: Aturan kerja: pertanyaan aturan bisnis kecil diputuskan sendiri dengan opsi paling sederhana yang konsisten dengan `business-rules.md` dan ERPNext, dicatat di sini dengan tanda "(diputuskan Claude, perlu ditinjau)". Berhenti dan tanya hanya untuk perubahan skema besar, paket baru, atau pertentangan langsung dengan `business-rules.md`. Dicatat juga di aturan umum `prompts-penyelesaian.md`.

## Log

- 2026-11-29: Proyek Laravel dibuat, paket konteks dan skill disalin.
- 2026-11-30: Sail dipasang. Semua halaman prototipe (pilih peran, beranda, daftar dan detail 13 dokumen, stok, buku besar, item, hak akses) dibangun di React. Pest dipasang; tes prototipe 16/16 lulus, `RolePermissionTest` masih gagal karena tabel spatie dan `HasRoles` belum dipasang (tugas M1 RBAC).
- 2026-11-30: Redesign anti-slop (antislop, mode during): halaman galat Inertia untuk 403/404/409/419/500/503, menu lipat dan target sentuh 44px di mobile, label tanpa huruf kapital, tanpa em dash, utility `code` untuk nomor dokumen dan bets, keterangan mode simulasi di bar aksi. Click-through Edge 54/54 lulus.
- 2026-11-30: `RolePermissionTest` hijau setelah `RefreshDatabase` dan `HasRoles` dipasang (22/22 tes lulus). Pekerjaan RBAC, setup, dan prototipe di-commit di `feat/rbac-seed` (5 commit). Paket redesign v2 di-commit di `feat/ui-redesign-v2`.
- 2026-11-30: Fase 0 redesign v2 selesai. Lima aturan "tanpa penanda prototipe" masuk ke `docs/design-system.md`, dan audit halaman, menu, serta tombol ditulis di `docs/redesign-plan.md`. Belum ada kode yang diubah.
- 2026-11-30: P0 `prompts-penyelesaian.md` selesai: audit 13 dokumen dan 5 halaman, pemetaan rencana lama, skill yang bertentangan dengan aturan git, dan rencana P1a sampai P8. Tes 22/22, tsc, dan build lulus. Belum ada kode yang diubah.
- 2026-11-30: Keputusan P0 diterapkan ke dokumen dan skill: `prompts-penyelesaian.md` (P1a dan P1b), `business-rules.md`, `redesign-plan.md` 6.9, skill `mulai-sesi`, `selesai-sesi`, `aramu-ui`, `aramu-doc-module`, AGENTS.md tanpa Boost, Sail dihapus. Tertunda: P1a.
- 2026-11-30: Aturan pasangan bersisa dicatat di `business-rules.md`, P2, dan P3. Tertunda: keputusan BoM → Perintah Produksi (sebelum P4), lalu P1a.
- 2026-11-30: Pasangan pakai ulang BoM → Perintah Produksi dicatat di `business-rules.md` dan P4. Tertunda: keputusan amend BoM yang sudah dipakai (sebelum P4), lalu P1a.
- 2026-11-30: Keputusan perubahan resep lewat BoM baru dicatat di `business-rules.md` dan P4, aturan kerja keputusan kecil ditambahkan. Tidak ada keputusan yang tertunda. Tertunda: P1a.
- 2026-11-30: P1a selesai. Fortify (login, throttle, logout, profil `/profil`, ganti sandi, `users.is_active`), shared props dari user login, token v2 dan font lokal, `AppSidebar` (bisa diciutkan) dan `AppHeader`, login dua kolom, sonner, komponen `erp/*` v2. Alur pilih peran dan `aramu-theme.css` dihapus. Tes berjalan di MySQL `aramu_erp_testing`. Pint, PHPStan level 5, 33 tes, tsc, ESLint, dan build lulus. Click-through Chrome headless 25/25 (login, akun demo, sidebar, ciutkan menu, aksi terkunci, toast, profil, ganti sandi, keluar, 403, mobile 375px).
- 2026-12-12: P3 (`0542f52`), P4 (`d3b58f6`), P5 (`ad1f7f4`), P6 (`c65622b`), P7 (`22c97a5`), dan QA P8 selesai di branch lokal. 13/13 jenis dokumen berjalan di atas DB, Kernel, ledger, dan RBAC nyata. Verifikasi penuh lulus: 181/181 tes Pest (2.224 assertions), Pint, PHPStan (0 error), `tsc --noEmit`, ESLint, dan Vite build. Laporan QA ditulis di `docs/qa-report.md`.
