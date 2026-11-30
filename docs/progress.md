# Progres ERP ARAMU

Target: prototipe yang bisa didemokan ke mitra dan dosen, dengan alur per peran dan RBAC yang berjalan. Urutan di bawah ini disusun supaya setiap tonggak sudah bisa didemokan begitu selesai.

## Tonggak

### M1. Fondasi
- [ ] Laravel Boost dan `CLAUDE.md` digabung (`@AGENTS.md` terbaca)
- [ ] RBAC: spatie, HasRoles, RolePermissionSeeder, DemoUserSeeder, RolePermissionTest hijau
- [ ] Layout ERP: sidebar per izin, akun dan peran di kanan atas, komponen `components/erp`
- [ ] Master data: item (35 produk + bahan), satuan, gudang, bets, akun, pemasok, pelanggan (seeder simulasi)

### M2. Kernel
- [ ] Kernel dokumen: status, submit, cancel, amend, penomoran seri, document flow
- [ ] GeneralLedger: posting seimbang dan pembalik
- [ ] StockLedger: moving average, stock_balances, tolak stok negatif, FEFO, karantina

### M3. Penjualan (alur demo utama)
- [ ] Sales Order
- [ ] Surat Jalan (FEFO)
- [ ] Faktur Penjualan (PPN) dan jurnal
- [ ] Penerimaan Kas

### M4. Pembelian
- [ ] Purchase Order (dibuat Pengadaan, difinalkan Manajer)
- [ ] Penerimaan Barang (bets dan kedaluwarsa)
- [ ] Tagihan Pemasok dan Pembayaran

### M5. Produksi
- [ ] BoM
- [ ] Perintah Produksi
- [ ] Hasil Produksi (bets karantina)
- [ ] Pemeriksaan QC (lepas karantina)

### M6. Laporan dan penyelesaian
- [ ] Stok dan Bets
- [ ] Neraca saldo, laba rugi, neraca ringkas
- [ ] Penyesuaian Stok
- [ ] Beranda per peran
- [ ] Skenario demo dan screenshot bukti per peran

### Tambahan (jika waktu tersisa)
- [ ] Penelusuran bets dan keluhan
- [ ] MRP
- [ ] SDM dan penggajian

## Berikutnya

Redesign v2 di branch `feat/ui-redesign-v2` mengikuti `docs/redesign-plan.md`. Fase 0 (audit) selesai, dan rencananya menunggu persetujuan beserta jawaban Q1 sampai Q7. Fase 1 dimulai setelah itu.

## Keputusan

- 2026-11-29: Pengembang tunggal (Aldrik, fullstack). Target prototipe demo, bukan produksi.
- 2026-11-29: Atribusi Claude di commit dan PR dimatikan lewat `.claude/settings.json`.
- 2026-11-30: Prototipe canvas dipindah ke Laravel + Inertia v3 + React 19. Data simulasi dan perhitungannya ada di `app/Prototype/` (PHP), React hanya menampilkan. Peran dipilih di `/login` dan disimpan di session; izin diturunkan dari config lewat `App\Kernel\PermissionMatrix`. Belum memakai database. `app/Prototype/` diganti bertahap oleh Kernel dan modul (M1 sampai M3); komponen `components/erp/` dipakai terus.
- 2026-11-30: Session dan cache memakai driver `file` supaya prototipe jalan tanpa database. Laravel Sail (`compose.yaml`, MySQL 8.4 + Redis) tersedia sebagai opsi.
- 2026-11-30: Redesign v2 dikerjakan per fase menurut `docs/redesign-plan.md`. Aturan di bagian 0 `docs/design-system.md` mengalahkan prototipe. antislop memakai mode during, dan audit after dijalankan di Fase 7.
- 2026-11-30: Autentikasi memakai laravel/fortify (headless), bukan starter kit. Pemilihan peran lama dihapus setelah tes login hijau.
- 2026-11-30: Config RBAC, `business-rules.md`, dan `rbac.md` tidak diubah tanpa persetujuan. Layar `app/Prototype` dihapus satu per satu setelah modul penggantinya hijau.

## Log

- 2026-11-29: Proyek Laravel dibuat, paket konteks dan skill disalin.
- 2026-11-30: Sail dipasang. Semua halaman prototipe (pilih peran, beranda, daftar dan detail 13 dokumen, stok, buku besar, item, hak akses) dibangun di React. Pest dipasang; tes prototipe 16/16 lulus, `RolePermissionTest` masih gagal karena tabel spatie dan `HasRoles` belum dipasang (tugas M1 RBAC).
- 2026-11-30: Redesign anti-slop (antislop, mode during): halaman galat Inertia untuk 403/404/409/419/500/503, menu lipat dan target sentuh 44px di mobile, label tanpa huruf kapital, tanpa em dash, utility `code` untuk nomor dokumen dan bets, keterangan mode simulasi di bar aksi. Click-through Edge 54/54 lulus.
- 2026-11-30: `RolePermissionTest` hijau setelah `RefreshDatabase` dan `HasRoles` dipasang (22/22 tes lulus). Pekerjaan RBAC, setup, dan prototipe di-commit di `feat/rbac-seed` (5 commit). Paket redesign v2 di-commit di `feat/ui-redesign-v2`.
- 2026-11-30: Fase 0 redesign v2 selesai. Lima aturan "tanpa penanda prototipe" masuk ke `docs/design-system.md`, dan audit halaman, menu, serta tombol ditulis di `docs/redesign-plan.md`. Belum ada kode yang diubah.
